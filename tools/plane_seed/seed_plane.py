#!/usr/bin/env python3
"""Seed a Plane (Community) workspace with the SAME fictitious Planastre data as tools/oneuptime_seed.

Reuses seed.py (people, TMAs, rotation, leaves, overrides) and translates it to Plane work items:
  Conges                         -> 1 work item per leave, assigned to the person
  Astreinte N1 / N2 de la semaine -> work items assigned to the person really on duty (overrides applied, split at changes)
  Affectations (TMA, rang)       -> 1 work item per person/TMA
  Fermetures TMA                 -> 1 work item per closure day
  TMA                            -> label + module ; Responsables -> project admins

Usage (key from the environment only):
  $env:PLANE_API_KEY = "<cle API Plane>"
  python seed_plane.py plan      # offline : counts only
  python seed_plane.py seed      # create project + data (resumable : external_id deduplicates)

Prerequisite: the 38 demo accounts already exist as workspace members (invited from comptes_demo.csv).
"""
import datetime as dt
import importlib.util
import json
import os
import pathlib
import ssl
import sys
import time
import urllib.error
import urllib.request

HERE = pathlib.Path(__file__).resolve().parent
spec = importlib.util.spec_from_file_location("oneup_seed", HERE.parent / "oneuptime_seed" / "seed.py")
S = importlib.util.module_from_spec(spec)
spec.loader.exec_module(S)

BASE = os.environ.get("PLANE_URL", "https://plane-test.groupe-spc.local").rstrip("/")
SLUG = os.environ.get("PLANE_WORKSPACE", "isi")
KEY = os.environ.get("PLANE_API_KEY", "")
CTX = ssl._create_unverified_context()  # serveur .local a certificat interne
SRC = "planastre-demo"
API = f"{BASE}/api/v1/workspaces/{SLUG}"
calls = 0


def req(method, path, body=None):
    global calls
    data = None if body is None else json.dumps(body).encode()
    for _ in range(6):
        time.sleep(1.1)  # limite Plane : 60 req/min par cle
        r = urllib.request.Request(API + path, data=data, method=method,
                                   headers={"X-API-Key": KEY, "Content-Type": "application/json"})
        calls += 1
        try:
            with urllib.request.urlopen(r, context=CTX, timeout=30) as resp:
                raw = resp.read()
                return resp.status, (json.loads(raw) if raw else None)
        except urllib.error.HTTPError as e:
            raw = e.read()
            if e.code == 429:
                time.sleep(int(e.headers.get("Retry-After", "60")) + 1)
                continue
            try:
                return e.code, json.loads(raw)
            except Exception:
                return e.code, raw.decode("utf-8", "replace")
    raise RuntimeError("trop de 429")


# --------------------------------------------------------------------------- plan
def day_routing(tma, leaves):
    """{day: (effective N1 idx, effective N2 idx)} for each workday, overrides applied."""
    route = {}
    for o in S.plan_overrides(tma, leaves):
        for d in S.workdays(o["first"], o["last"]):
            route[(o["person"], d)] = o["target"]
    out = {}
    for d in S.workdays(S.START, S.END):
        n1, n2 = S.rotation_pair(tma, S.monday_of(d))
        out[d] = (route.get((n1, d), n1), route.get((n2, d), n2))
    return out


def build_items():
    leaves = S.gen_leaves()
    items = []  # dicts: ext, name, state, labels(list of names), who(list of pool idx|resp), start, end, tmas
    name = lambda i: " ".join(S.POOL[i])
    n = 0
    # conges
    for idx in range(len(S.POOL)):
        for a, b in leaves[idx]:
            n += 1
            items.append(dict(ext=f"conge-{n}", name=f"{name(idx)} - Congés", state="Validé",
                              labels=["Absence", "Type: Congés"] + [t["name"] for t in S.teams_of(idx)],
                              who=[idx], start=a, end=b, tmas=[t["name"] for t in S.teams_of(idx)]))
    # astreintes (segments of consecutive days with the same effective person, inside one week)
    n = 0
    for t in S.TMAS:
        routing = day_routing(t, leaves)
        for lvl in (0, 1):
            seg = None
            for d in sorted(routing):
                p = routing[d][lvl]
                new_week = seg and S.monday_of(d) != S.monday_of(seg["start"])
                if seg and seg["who"][0] == p and not new_week and (d - seg["end"]).days <= 3:
                    seg["end"] = d
                    continue
                if seg:
                    items.append(seg)
                n += 1
                seg = dict(ext=f"ast-{n}", name=f"Astreinte {t['name']} N{lvl + 1} : {name(p)}",
                           state="Astreinte attribuée", labels=["Astreinte", f"Astreinte N{lvl + 1}", t["name"]],
                           who=[p], start=d, end=d, tmas=[t["name"]])
            if seg:
                items.append(seg)
    # affectations
    n = 0
    for t in S.TMAS:
        for rank, idx in enumerate(t["members"], start=1):
            n += 1
            items.append(dict(ext=f"aff-{n}", name=f"Affectation : {name(idx)} -> {t['name']} (rang {rank})",
                              state="Validé", labels=["Affectation", t["name"]], who=[idx],
                              start=S.START, end=S.END, tmas=[t["name"]]))
        for r in t["resp"]:
            n += 1
            items.append(dict(ext=f"aff-{n}", name=f"Affectation : {' '.join(S.RESPONSABLES[r])} -> {t['name']} (responsable)",
                              state="Validé", labels=["Affectation", t["name"]], who=[("r", r)],
                              start=S.START, end=S.END, tmas=[t["name"]]))
    # fermetures : 2 jours par TMA, deterministe
    import random
    rng = random.Random(11)
    wd = [d for d in S.workdays(S.START, S.END) if d not in S.HOLIDAYS]
    n = 0
    for t in S.TMAS:
        for d in sorted(rng.sample(wd, 2)):
            n += 1
            items.append(dict(ext=f"fer-{n}", name=f"Fermeture {t['name']}", state="Fermeture",
                              labels=["Fermeture", t["name"]], who=[], start=d, end=d, tmas=[t["name"]]))
    return items


def cmd_plan():
    items = build_items()
    from collections import Counter
    c = Counter(i["ext"].split("-")[0] for i in items)
    print(dict(c), "total", len(items), "~", round(len(items) * 1.1 / 60 + 3), "min")
    bad, days = S.check_plan(S.gen_leaves())
    print(f"controle de coherence : {bad} anomalie(s) sur {days} jour-TMA")


# --------------------------------------------------------------------------- seed
def ensure(path_list, path_create, name_key, wanted, make):
    s, d = req("GET", path_list)
    have = {x[name_key]: x["id"] for x in d["results"]}
    out = {}
    for w in wanted:
        if w in have:
            out[w] = have[w]
            continue
        s, d = req("POST", path_create, make(w))
        assert s in (200, 201), (w, s, d)
        out[w] = d["id"]
    return out


def cmd_seed():
    assert KEY, "PLANE_API_KEY manquant"
    items = build_items()
    # projet
    s, d = req("GET", "/projects/")
    proj = next((p["id"] for p in d["results"] if p["identifier"] == "PLANASTRE"), None)
    if not proj:
        s, d = req("POST", "/projects/", {"name": "Planastre Demo", "identifier": "PLANASTRE", "network": 0,
                                          "timezone": "Europe/Paris", "module_view": True, "cycle_view": True,
                                          "description": "Jeu de donnees fictif Planastre (memes donnees que OneUptime)."})
        assert s in (200, 201), (s, d)
        proj = d["id"]
    print("projet", proj, flush=True)
    P = f"/projects/{proj}"
    # membres
    s, d = req("GET", "/members/")
    uid = {m["email"].lower(): m["id"] for m in d}
    people = {i: S.person_email(*S.POOL[i]) for i in range(len(S.POOL))}
    people.update({("r", r): S.person_email(*S.RESPONSABLES[r]) for r in range(len(S.RESPONSABLES))})
    miss = [e for e in people.values() if e not in uid]
    assert not miss, miss
    s, d = req("GET", f"{P}/members/")
    already = {m["id"] for m in d}
    for key, e in people.items():
        if uid[e] not in already:
            s, d = req("POST", f"{P}/members/", {"member": uid[e], "role": 20 if isinstance(key, tuple) else 15})
            assert s in (200, 201), (e, s, d)
    print("membres ok", flush=True)
    # etats + labels
    states = ensure(f"{P}/states/", f"{P}/states/", "name", ["Validé", "Astreinte attribuée", "Fermeture"],
                    lambda n: {"name": n, "group": {"Validé": "started", "Astreinte attribuée": "started", "Fermeture": "completed"}[n],
                               "color": {"Validé": "#16A34A", "Astreinte attribuée": "#2563EB", "Fermeture": "#6B7280"}[n]})
    tma_names = [t["name"] for t in S.TMAS]
    lnames = ["Absence", "Astreinte", "Astreinte N1", "Astreinte N2", "Affectation", "Fermeture", "Type: Congés"] + tma_names
    labels = ensure(f"{P}/labels/", f"{P}/labels/", "name", lnames,
                    lambda n: {"name": n, "color": "#%06x" % (0x404040 + (abs(hash(n)) % 0x808080))})
    print("etats + labels ok", flush=True)
    # work items
    made = 0
    for it in items:
        body = dict(name=it["name"], state=states[it["state"]], labels=[labels[l] for l in it["labels"]],
                    assignees=[uid[people[w]] for w in it["who"]],
                    start_date=it["start"].isoformat(), target_date=it["end"].isoformat(),
                    external_source=SRC, external_id=it["ext"])
        s, d = req("POST", f"{P}/work-items/", body)
        if s in (200, 201):
            made += 1
        elif s != 409:
            print("ERREUR", it["ext"], s, d, flush=True)
        if made and made % 50 == 0 and s in (200, 201):
            print(made, "/", len(items), flush=True)
    print("work items crees:", made, flush=True)
    # modules par TMA (relecture : rerun idempotent)
    tma_by_label = {labels[n]: n for n in tma_names}
    by_tma = {n: [] for n in tma_names}
    cursor = None
    while True:
        s, d = req("GET", f"{P}/work-items/?per_page=100" + (f"&cursor={cursor}" if cursor else ""))
        for w in d["results"]:
            if w.get("external_source") == SRC:
                for l in w["labels"]:
                    if l in tma_by_label:
                        by_tma[tma_by_label[l]].append(w["id"])
        if not d.get("next_page_results"):
            break
        cursor = d["next_cursor"]
    s, d = req("GET", f"{P}/modules/")
    mods = {m["name"]: m["id"] for m in d["results"]}
    for n in tma_names:
        if n not in mods:
            s, d = req("POST", f"{P}/modules/", {"name": n, "status": "in-progress",
                                                  "start_date": S.START.isoformat(), "target_date": S.END.isoformat()})
            assert s in (200, 201), (n, s, d)
            mods[n] = d["id"]
        ids = by_tma[n]
        for k in range(0, len(ids), 40):
            s, d = req("POST", f"{P}/modules/{mods[n]}/module-issues/", {"issues": ids[k:k + 40]})
            assert s in (200, 201), (n, s, d)
        print("module", n, len(ids), flush=True)
    print("FIN. appels:", calls, flush=True)


if __name__ == "__main__":
    {"plan": cmd_plan, "seed": cmd_seed}[sys.argv[1] if len(sys.argv) > 1 else "plan"]()
