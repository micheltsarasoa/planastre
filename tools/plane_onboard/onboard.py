"""Onboarding des comptes de demo Planastre dans Plane (plane-test.groupe-spc.local).

Pour chaque compte (dedoublonne par e-mail) : ouvre le lien d'invitation dans un contexte
navigateur vierge (equivalent navigation privee), cree le compte (ou se connecte s'il existe),
renseigne le profil, accepte l'invitation au workspace. Idempotent : relancer est sans risque.

Usage : python onboard.py list                      -> nombre de comptes
        python onboard.py run --batch 2 --of 6      -> traite le lot 2/6
        python onboard.py run --email a@b.c         -> un seul compte
Resultats : out/result_<email>.json (sans mot de passe). Le CSV source n'est jamais modifie.
"""
import argparse, csv, json, os, re, sys
from playwright.sync_api import sync_playwright, TimeoutError as PWTimeout

HERE = os.path.dirname(os.path.abspath(__file__))
CSV = os.path.join(HERE, "..", "oneuptime_seed", "out", "comptes_demo.csv")
OUT = os.path.join(HERE, "out")
BASE = "https://plane-test.groupe-spc.local"


def accounts():
    seen, res = set(), []
    for r in csv.DictReader(open(CSV, encoding="utf-8-sig"), delimiter=";"):
        if r["email"] not in seen:
            seen.add(r["email"]); res.append(r)
    return res


def settle(pg, ms=1500):
    try: pg.wait_for_load_state("networkidle", timeout=15000)
    except PWTimeout: pass
    pg.wait_for_timeout(ms)


def in_workspace(pg):
    path = pg.url.split("?")[0].replace(BASE, "")
    m = re.match(r"^/([^/]+)/", path)
    return m.group(1) if m and m.group(1) not in ("onboarding", "sign-up", "workspace-invitations") else None


def plane_password(pw):
    # Plane exige au moins un chiffre ; certains mots de passe du CSV n'en ont pas -> suffixe "1"
    return pw if re.search(r"\d", pw) else pw + "1"


def onboard(browser, r):
    r = dict(r, mot_de_passe=plane_password(r["mot_de_passe"]), pw_modifie=not re.search(r"\d", r["mot_de_passe"]))
    ctx = browser.new_context(ignore_https_errors=True, locale="fr-FR")
    pg = ctx.new_page(); pg.set_default_timeout(20000)
    try:
        pg.goto(r["Lien"], wait_until="networkidle"); settle(pg)
        acc = pg.get_by_text("Accept", exact=True)
        if acc.count(): acc.first.click(); settle(pg)
        else: pg.goto(BASE + "/", wait_until="networkidle"); settle(pg)  # lien deja consomme : connexion directe
        pg.fill("input[name=email]", r["email"])
        pg.get_by_role("button", name="Continue").click(); settle(pg)
        if pg.locator("input[name=confirm_password]").count():
            mode = "creation"
            pg.fill("input[type=password][name=password]", r["mot_de_passe"])
            pg.fill("input[name=confirm_password]", r["mot_de_passe"])
            pg.get_by_role("button", name="Create account").click()
        else:
            mode = "connexion"
            pg.fill("input[type=password]", r["mot_de_passe"])
            pg.get_by_role("button", name="Go to workspace").click()
        for _ in range(8):
            settle(pg)
            ws = in_workspace(pg)
            if ws:
                return dict(status="ok", mode=mode, workspace=ws)
            if pg.locator("input[name=first_name]").count():
                pg.fill("input[name=first_name]", r["nom"])
                pg.get_by_role("button", name="Continue").click(); continue
            body = pg.inner_text("body")
            if "Join invites" in body:
                cbs = pg.locator("input[type=checkbox]")
                if cbs.count() == 0:
                    return dict(status="echec", mode=mode, detail="aucune invitation proposee (workspace non cree volontairement)")
                for i in range(cbs.count()):
                    if not cbs.nth(i).is_checked(): cbs.nth(i).check(force=True)
                pg.get_by_role("button", name="Continue").click(); continue
            return dict(status="echec", mode=mode, detail="ecran inattendu: " + body[:200].replace("\n", " | "), url=pg.url.split("?")[0])
        return dict(status="echec", mode=mode, detail="onboarding non termine", url=pg.url.split("?")[0])
    except Exception as e:
        return dict(status="echec", detail=type(e).__name__ + ": " + str(e).splitlines()[0][:200], url=pg.url.split("?")[0])
    finally:
        ctx.close()


def main():
    ap = argparse.ArgumentParser(); ap.add_argument("cmd", choices=["list", "run"])
    ap.add_argument("--failed", action="store_true", help="ne traite que les comptes dont le dernier resultat n'est pas ok")
    ap.add_argument("--batch", type=int); ap.add_argument("--of", type=int, default=6); ap.add_argument("--email")
    a = ap.parse_args(); accs = accounts()
    if a.cmd == "list": print(len(accs)); return
    if a.email: accs = [r for r in accs if r["email"] == a.email]
    elif a.batch: accs = accs[a.batch - 1::a.of]
    os.makedirs(OUT, exist_ok=True)
    if a.failed:
        def ok(e):
            try: return json.load(open(os.path.join(OUT, "result_%s.json" % e), encoding="utf-8"))["status"] == "ok"
            except Exception: return False
        accs = [r for r in accs if not ok(r["email"])]
    with sync_playwright() as p:
        b = p.chromium.launch(channel="chrome", headless=True)
        for r in accs:
            for essai in (1, 2, 3):  # le serveur de test flanche parfois sous charge
                res = onboard(b, r)
                if res["status"] == "ok" or "Password is weak" in res.get("detail", ""): break
            res.update(email=r["email"], nom=r["nom"], essais=essai, pw_modifie=not re.search(r"\d", r["mot_de_passe"]))
            json.dump(res, open(os.path.join(OUT, "result_%s.json" % r["email"]), "w", encoding="utf-8"), ensure_ascii=False)
            print(r["email"], "->", res["status"], res.get("detail", res.get("workspace", "")), flush=True)
        b.close()

if __name__ == "__main__":
    sys.stdout.reconfigure(encoding="utf-8"); main()
