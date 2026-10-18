#!/usr/bin/env python3
"""Seed a OneUptime project with fictitious data that mimics Planastre.

Mapping Planastre -> OneUptime
  TMA (affectations)        -> Team + On-Call Policy + 2 On-Call Schedules (N1 principal / N2 backup)
  NIVEAU d'escalade         -> Escalation rules (1 = principal, 2 = backup, 3 = responsable)
  Responsables              -> Team "Responsables TMA" + last escalation level
  Absences (conges)         -> On-Call Policy "User Override" (absent user -> routed to a colleague)

Usage (key comes from the environment, never from a file):
  export ONEUPTIME_API_KEY=...            # PowerShell: $env:ONEUPTIME_API_KEY="..."
  python seed.py plan                     # offline: show people, rotations and leaves
  python seed.py seed --only Sanden       # seed one TMA end to end
  python seed.py seed                     # seed all TMAs (resumable)
  python seed.py reset-overrides          # delete + forget the leave overrides only (then re-run seed)
  python seed.py teardown                 # delete everything recorded in the manifest

Everything created is recorded in out/manifest.json (ids, passwords). Demo accounts only.
"""
import argparse
import csv
import datetime as dt
import json
import os
import pathlib
import random
import secrets
import string
import sys
import unicodedata
import urllib.error
import urllib.request
from zoneinfo import ZoneInfo

BASE = os.environ.get("ONEUPTIME_URL", "http://192.168.22.18:5678").rstrip("/")
API_KEY = os.environ.get("ONEUPTIME_API_KEY", "")
DOMAIN = "planastre-demo.example.com"
LABEL_NAME = "DEMO-PLANASTRE"
TZ = ZoneInfo("Europe/Paris")
OUT = pathlib.Path(__file__).resolve().parent / "out"
MANIFEST = OUT / "manifest.json"

START = dt.date(2026, 10, 1)
END = dt.date(2027, 1, 31)
ROTATION_ANCHOR = dt.date(2026, 9, 28)  # a Monday: first hand-off, before START so October is covered
HOLIDAYS = {dt.date(2026, 11, 11), dt.date(2026, 12, 25), dt.date(2027, 1, 1)}

# --------------------------------------------------------------------------- data
POOL = [
    ("Thomas", "Bernard"), ("Camille", "Dubois"), ("Julien", "Lefèvre"), ("Sophie", "Moreau"),
    ("Nicolas", "Fournier"), ("Aurélie", "Girard"), ("Mickaël", "Rousseau"), ("Élodie", "Blanc"),
    ("Antoine", "Garnier"), ("Marion", "Chevalier"), ("Hery", "Rasolofo"), ("Tiana", "Randrianarisoa"),
    ("Mathieu", "Perrin"), ("Laëtitia", "Faure"), ("Romain", "Mercier"), ("Céline", "Lambert"),
    ("Kevin", "Boyer"), ("Amandine", "Roux"), ("Yann", "Le Gall"), ("Sandrine", "Morel"),
    ("Benoît", "Clément"), ("Fanny", "Gauthier"), ("Maxime", "Renard"), ("Lucie", "Dupuis"),
    ("Olivier", "Barbier"), ("Stéphanie", "Colin"), ("Anthony", "Meunier"), ("Pauline", "Huet"),
    ("Fabrice", "Caron"), ("Mialy", "Andrianjafy"), ("Damien", "Carpentier"), ("Charlotte", "Leroy"),
    ("Sébastien", "Vidal"), ("Émilie", "Picard"), ("Guillaume", "Noël"),
]
RESPONSABLES = [("Isabelle", "Marchand"), ("Laurent", "Vasseur"), ("Nathalie", "Rakotoarisoa")]

# members = indexes in POOL (rotation order). Several people have 2 affectations, as in Planastre.
TMAS = [
    dict(name="TMA Sanden", members=[0, 1, 2, 3, 4, 5], resp=[0], handoff=(9, 0)),
    dict(name="TMA Sanofi", members=[6, 7, 8, 9, 10, 11, 12], resp=[0], handoff=(8, 30)),
    dict(name="TMA Lab CenterX", members=[13, 14, 15, 16, 17], resp=[1], handoff=(9, 0)),
    dict(name="LabX", members=[18, 19, 20, 21, 1], resp=[1], handoff=(9, 0)),
    dict(name="X Space Medicals", members=[22, 23, 24, 25, 8], resp=[1], handoff=(10, 0)),
    dict(name="TMA QMS Lyon", members=[26, 27, 28, 29, 30, 12], resp=[2], handoff=(9, 0)),
    dict(name="TMA Orano", members=[31, 32, 33, 34, 4, 16], resp=[0, 2], handoff=(8, 0)),
]


def fold(s):
    s = unicodedata.normalize("NFKD", s).encode("ascii", "ignore").decode()
    return "".join(c for c in s.lower() if c.isalnum())


def person_email(first, last):
    return f"{fold(first)}.{fold(last)}@{DOMAIN}"


def teams_of(idx):
    return [t for t in TMAS if idx in t["members"]]


# --------------------------------------------------------------------------- leaves
def workdays(a, b):
    d = a
    while d <= b:
        if d.weekday() < 5:
            yield d
        d += dt.timedelta(days=1)


def monday_of(d):
    return d - dt.timedelta(days=d.weekday())


def oncall_weeks(idx):
    """Mondays during which `idx` is the N1 of one of their TMAs."""
    out = set()
    d = monday_of(START)
    while d <= END:
        w = (d - ROTATION_ANCHOR).days // 7
        for t in teams_of(idx):
            if t["members"][w % len(t["members"])] == idx:
                out.add(d)
        d += dt.timedelta(days=7)
    return out


def gen_leaves(seed=2026):
    """Returns {pool_idx: [(first_day, last_day)]} keeping >= 2 colleagues present per TMA."""
    rng = random.Random(seed)
    absent = {i: set() for i in range(len(POOL))}
    leaves = {i: [] for i in range(len(POOL))}

    def try_add(p, a, b):
        days = list(workdays(a, b))
        if not days or any(d in absent[p] for d in days):
            return False
        for t in teams_of(p):
            for d in days:
                if sum(1 for m in t["members"] if m != p and d not in absent[m]) < 2:
                    return False
        absent[p].update(days)
        leaves[p].append((days[0], days[-1]))
        return True

    def pick(p, options, prefer_oncall):
        options = options[:]
        rng.shuffle(options)
        if prefer_oncall:
            mine = oncall_weeks(p)
            hit = [o for o in options if any(monday_of(o[0]) <= m <= o[1] for m in mine)]
            options = hit + [o for o in options if o not in hit]
        for a, b in options:
            if try_add(p, a, b):
                return

    D = dt.date
    toussaint = [(D(2026, 10, 19), D(2026, 10, 23)), (D(2026, 10, 26), D(2026, 10, 30)),
                 (D(2026, 10, 19), D(2026, 10, 30))]
    noel = [(D(2026, 12, 21), D(2026, 12, 25)), (D(2026, 12, 28), D(2027, 1, 1)),
            (D(2026, 12, 21), D(2027, 1, 1)), (D(2027, 1, 4), D(2027, 1, 8))]
    people = list(range(len(POOL)))
    rng.shuffle(people)
    for p in people:
        if rng.random() < 0.45:
            pick(p, toussaint[:2] if rng.random() < 0.85 else toussaint[2:], rng.random() < 0.6)
        if rng.random() < 0.65:
            pick(p, noel[:2] + noel[3:] if rng.random() < 0.9 else noel[2:3], rng.random() < 0.6)
    # mid-length leaves outside school holidays: past (October), November, January
    spans = [(D(2026, 10, 5), D(2026, 10, 9)), (D(2026, 11, 16), D(2026, 11, 20)), (D(2026, 11, 23), D(2026, 11, 27)),
             (D(2027, 1, 11), D(2027, 1, 15)), (D(2027, 1, 18), D(2027, 1, 22))]
    for span in spans:
        for p in rng.sample(people, 3):
            try_add(p, *span)
    # isolated days (Mon/Fri bridges, appointments)
    allwd = [d for d in workdays(START, END) if d not in HOLIDAYS]
    for p in people:
        for _ in range(rng.randint(1, 3)):
            d = rng.choice(allwd)
            try_add(p, d, d)
    for p in leaves:
        leaves[p].sort()
    return leaves


def segments(leave):
    """Split (first, last) at Monday boundaries so each piece lies inside one rotation week."""
    a, b = leave
    out, cur = [], a
    while cur <= b:
        end = min(b, monday_of(cur) + dt.timedelta(days=6))
        out.append((cur, end))
        cur = end + dt.timedelta(days=1)
    return out


def rotation_pair(team, monday):
    """(N1, N2) pool indexes for the rotation week starting on `monday`."""
    mem = team["members"]
    w = (monday - ROTATION_ANCHOR).days // 7
    return mem[w % len(mem)], mem[(w + 1) % len(mem)]


def plan_overrides(team, leaves):
    """One dict per override. The target is never that week's N1 or N2 (so levels 1 and 2 stay two
    different people), never absent during the segment, and not already used by another absent
    person of the same week. A Friday-ending leave runs through the weekend up to the Monday
    hand-off, because the rotation is 24/7."""
    mem = team["members"]
    used = {}
    out = []
    def on_duty(seg, person):
        return person in rotation_pair(team, monday_of(seg[0]))

    # people actually on duty that week are served first; off-rotation absences never use up a replacement
    todo = sorted(((seg, p) for p in mem for lv in leaves[p] for seg in segments(lv)),
                  key=lambda x: (monday_of(x[0][0]), not on_duty(*x), x[0][0], mem.index(x[1])))
    for (a, b), p in todo:
        wk = monday_of(a)
        n1, n2 = rotation_pair(team, wk)
        i = mem.index(p)
        cands = [mem[(i + k) % len(mem)] for k in range(1, len(mem))]
        cands = [c for c in cands if not any(x <= b and a <= y for x, y in leaves[c])]
        taken = used.setdefault(wk, set())
        pick = (next((c for c in cands if c not in (n1, n2) and c not in taken), None)
                or next((c for c in cands if c not in (n1, n2)), None) or (cands[0] if cands else None))
        if pick is None:
            continue
        if on_duty((a, b), p):
            taken.add(pick)
        nxt = b + dt.timedelta(days=3) if b.weekday() == 4 else None  # following Monday
        runs_on = nxt and any(x <= nxt <= y for x, y in leaves[p])
        ends = utc(nxt, *team["handoff"]) if nxt and not runs_on else utc(b + dt.timedelta(days=1))
        out.append(dict(person=p, target=pick, first=a, last=b, starts=utc(a), ends=ends, n1=n1, n2=n2))
    return out


def check_plan(leaves):
    """Day-level invariants: effective N1 != effective N2, and nobody on call is on leave."""
    bad = total = 0
    for t in TMAS:
        route = {}
        for o in plan_overrides(t, leaves):
            for d in workdays(o["first"], o["last"]):
                route[(o["person"], d)] = o["target"]
        for d in workdays(START, END):
            n1, n2 = rotation_pair(t, monday_of(d))
            e1, e2 = route.get((n1, d), n1), route.get((n2, d), n2)
            total += 1
            absent = lambda p: any(x <= d <= y for x, y in leaves[p])
            if e1 == e2 or absent(e1) or absent(e2):
                bad += 1
    return bad, total


# --------------------------------------------------------------------------- http
def http(method, path, body=None, token=None, project=None):
    headers = {"Content-Type": "application/json"}
    if token:
        headers["Authorization"] = f"Bearer {token}"
        if project:
            headers["projectid"] = project
    else:
        headers["ApiKey"] = API_KEY
    req = urllib.request.Request(BASE + path, method=method, headers=headers,
                                 data=None if body is None else json.dumps(body).encode())
    try:
        with urllib.request.urlopen(req, timeout=60) as r:
            raw = r.read().decode() or "{}"
            return json.loads(raw)
    except urllib.error.HTTPError as e:
        raise RuntimeError(f"{method} {path} -> {e.code}: {e.read().decode()[:400]}") from None


def D_(iso):
    return {"_type": "DateTime", "value": iso}


def utc(d, h=0, m=0):
    return dt.datetime(d.year, d.month, d.day, h, m, tzinfo=TZ).astimezone(dt.timezone.utc).strftime("%Y-%m-%dT%H:%M:%S.000Z")


WEEKLY = {"_type": "Recurring", "value": {"intervalType": "Week", "intervalCount": {"_type": "PositiveNumber", "value": 1}}}
NO_RESTRICTION = {"_type": "RestrictionTimes", "value": {"restictionType": "None", "dayRestrictionTimes": None, "weeklyRestrictionTimes": []}}


# --------------------------------------------------------------------------- manifest
class Manifest:
    def __init__(self):
        OUT.mkdir(exist_ok=True)
        self.d = json.loads(MANIFEST.read_text("utf8")) if MANIFEST.exists() else {
            "project": None, "keys": {}, "users": {}, "created": []}

    def save(self):
        MANIFEST.write_text(json.dumps(self.d, indent=1, ensure_ascii=False), "utf8")


M = None
PROJECT = None


def create(route, data, key=None, misc=None, record=True):
    if key and key in M.d["keys"]:
        return M.d["keys"][key]
    body = {"data": {"projectId": PROJECT, **data}}
    if misc:
        body["miscDataProps"] = misc
    r = http("POST", f"/api/{route}", body)
    _id = r["_id"]
    if key:
        M.d["keys"][key] = _id
    if record:
        M.d["created"].append([route, _id])
    M.save()
    return _id


def get_list(route, query, select):
    return http("POST", f"/api/{route}/get-list", {"query": query, "select": select, "limit": 100, "skip": 0})["data"]


def new_password():
    alphabet = string.ascii_letters + string.digits
    return "Pl@n-" + "".join(secrets.choice(alphabet) for _ in range(10)) + "!"


def ensure_user(first, last, members_team_id):
    email = person_email(first, last)
    u = M.d["users"].get(email)
    if u and u.get("accepted"):
        return u
    if not u:
        pw = new_password()
        r = http("POST", "/identity/signup", {"data": {"email": email, "name": f"{first} {last}", "password": pw,
                                                       "companyName": "SPC Demo", "timezone": "Europe/Paris"}})
        u = M.d["users"][email] = {"id": r["_id"], "name": f"{first} {last}", "password": pw, "accepted": False}
        M.save()
    # invite into the project via the default "Members" team, then accept as the user
    invite(u, "Members", members_team_id)
    login = http("POST", "/identity/login", {"data": {"email": email, "password": u["password"]}})
    token = login["_miscData"]["accessToken"]
    for tm in get_list("team-member", {"userId": u["id"], "hasAcceptedInvitation": False}, {"_id": True}):
        http("PUT", f"/api/team-member/{tm['_id']}", {"data": {"hasAcceptedInvitation": True}}, token=token, project=PROJECT)
    u["accepted"] = True
    M.save()
    return u


def invite(u, team_name, team_id):
    key = f"tm:{u['id']}:{team_id}"
    if key in M.d["keys"]:
        return
    email = next(e for e, v in M.d["users"].items() if v["id"] == u["id"])
    create("team-member", {"teamId": team_id}, key=key, misc={"email": email})


# --------------------------------------------------------------------------- seeding
def seed_tma(tma, leaves, label_id, members_team_id, resp_team_id):
    name = tma["name"]
    slug = fold(name)
    print(f"\n== {name}")
    team_id = create("team", {"name": name, "description": f"Equipe {name} (donnees fictives Planastre)"}, key=f"team:{slug}")

    uid = {}
    for idx in tma["members"]:
        first, last = POOL[idx]
        u = ensure_user(first, last, members_team_id)
        invite(u, name, team_id)
        uid[idx] = u["id"]
    resp_ids = []
    for r in tma["resp"]:
        first, last = RESPONSABLES[r]
        u = ensure_user(first, last, members_team_id)
        invite(u, "Responsables TMA", resp_team_id)
        resp_ids.append(u["id"])
    print(f"   {len(uid)} membres, {len(resp_ids)} responsable(s)")

    start = utc(ROTATION_ANCHOR, *tma["handoff"])
    mem = tma["members"]
    sched = {}
    for lvl, tag, order in ((1, "N1 principal", mem), (2, "N2 backup", mem[1:] + mem[:1])):
        sid = create("on-call-duty-policy-schedule", {
            "name": f"Astreinte {name} - {tag}", "description": f"Rotation hebdomadaire, relais le lundi {tma['handoff'][0]:02d}h{tma['handoff'][1]:02d}",
            "timezone": "Europe/Paris", "labels": [{"_id": label_id}]}, key=f"sched:{slug}:{lvl}")
        lid = create("on-call-duty-schedule-layer", {
            "onCallDutyPolicyScheduleId": sid, "name": f"Rotation hebdo {tag}", "description": "",
            "order": 1, "startsAt": D_(start), "handOffTime": D_(start), "rotation": WEEKLY,
            "restrictionTimes": NO_RESTRICTION}, key=f"layer:{slug}:{lvl}")
        for pos, idx in enumerate(order, start=1):
            create("on-call-duty-schedule-layer-user", {
                "onCallDutyPolicyScheduleId": sid, "onCallDutyPolicyScheduleLayerId": lid,
                "userId": uid[idx], "order": pos}, key=f"layeruser:{slug}:{lvl}:{idx}")
        sched[lvl] = sid

    pol = create("on-call-duty-policy", {"name": f"Astreinte {name}", "description": f"Escalade {name} : N1 -> N2 -> responsable",
                                         "labels": [{"_id": label_id}]}, key=f"policy:{slug}")
    rules = {}
    for order, (rname, after) in enumerate((("Niveau 1 - principal", 10), ("Niveau 2 - backup", 15), ("Niveau 3 - responsable", 30)), start=1):
        rules[order] = create("on-call-duty-policy-escalation-rule", {
            "onCallDutyPolicyId": pol, "name": rname, "escalateAfterInMinutes": after, "order": order}, key=f"rule:{slug}:{order}")
    for lvl in (1, 2):
        create("on-call-duty-policy-escalation-rule-schedule", {
            "onCallDutyPolicyId": pol, "onCallDutyPolicyEscalationRuleId": rules[lvl],
            "onCallDutyPolicyScheduleId": sched[lvl]}, key=f"rulesched:{slug}:{lvl}")
    for rid in resp_ids:
        create("on-call-duty-policy-escalation-rule-user", {
            "onCallDutyPolicyId": pol, "onCallDutyPolicyEscalationRuleId": rules[3], "userId": rid}, key=f"ruleuser:{slug}:{rid}")

    n = 0
    for o in plan_overrides(tma, leaves):
        create("on-call-duty-policy-user-override", {
            "onCallDutyPolicyId": pol, "overrideUserId": uid[o["person"]], "routeAlertsToUserId": uid[o["target"]],
            "startsAt": D_(o["starts"]), "endsAt": D_(o["ends"])}, key=f"ovr:{slug}:{o['person']}:{o['first']}")
        n += 1
    print(f"   {n} overrides (conges avec backup)")


def write_csv():
    rows = []
    for t in TMAS:
        for idx in t["members"]:
            e = person_email(*POOL[idx])
            if e in M.d["users"]:
                rows.append([M.d["users"][e]["name"], e, M.d["users"][e]["password"], t["name"], "membre"])
        for r in t["resp"]:
            e = person_email(*RESPONSABLES[r])
            if e in M.d["users"]:
                rows.append([M.d["users"][e]["name"], e, M.d["users"][e]["password"], t["name"], "responsable"])
    with open(OUT / "comptes_demo.csv", "w", newline="", encoding="utf-8-sig") as f:
        w = csv.writer(f, delimiter=";")
        w.writerow(["nom", "email", "mot_de_passe", "tma", "role"])
        w.writerows(rows)


def cmd_seed(only):
    global M, PROJECT
    if not API_KEY:
        sys.exit("ONEUPTIME_API_KEY manquant")
    M = Manifest()
    projects = get_list("project", {}, {"_id": True, "name": True})
    if len(projects) != 1:
        sys.exit(f"{len(projects)} projets visibles, attendu 1")
    PROJECT = M.d["project"] = projects[0]["_id"]
    print(f"Projet cible : {projects[0]['name']} ({PROJECT})")
    label_id = create("label", {"name": LABEL_NAME, "description": "Donnees fictives Planastre - supprimables",
                                "color": {"_type": "Color", "value": "#7C3AED"}}, key="label")
    teams = {t["name"]: t["_id"] for t in get_list("team", {}, {"_id": True, "name": True})}
    members_team_id = teams["Members"]
    resp_team_id = create("team", {"name": "Responsables TMA", "description": "Responsables TMA (donnees fictives Planastre)"}, key="team:responsables")
    leaves = gen_leaves()
    for tma in TMAS:
        if only and only.lower() not in tma["name"].lower():
            continue
        seed_tma(tma, leaves, label_id, members_team_id, resp_team_id)
    write_csv()
    print(f"\nOK. Manifest : {MANIFEST}\nComptes : {OUT / 'comptes_demo.csv'}")


def cmd_teardown():
    global M
    M = Manifest()
    for route, _id in reversed(M.d["created"][:]):
        try:
            http("DELETE", f"/api/{route}/{_id}")
        except RuntimeError as e:
            print("  !", e)
            continue
        M.d["created"].remove([route, _id])
        M.save()
    print(f"Supprime. {len(M.d['created'])} objets restants. Les comptes utilisateurs ne sont pas supprimables via l'API (voir README.md).")


def cmd_reset_overrides():
    global M
    M = Manifest()
    n = 0
    for route, _id in reversed(M.d["created"][:]):
        if route != "on-call-duty-policy-user-override":
            continue
        http("DELETE", f"/api/{route}/{_id}")
        M.d["created"].remove([route, _id])
        n += 1
    M.d["keys"] = {k: v for k, v in M.d["keys"].items() if not k.startswith("ovr:")}
    M.save()
    print(f"{n} overrides supprimes ; relancer `seed` pour les recreer.")


def cmd_plan():
    leaves = gen_leaves()
    total = 0
    for t in TMAS:
        print(f"\n{t['name']}  ({len(t['members'])} membres, relais lundi {t['handoff'][0]:02d}h{t['handoff'][1]:02d})")
        for idx in t["members"]:
            ls = ", ".join(f"{a:%d/%m}" + (f"-{b:%d/%m}" if a != b else "") for a, b in leaves[idx])
            shared = " [2 TMA]" if len(teams_of(idx)) > 1 else ""
            print(f"  {' '.join(POOL[idx]):28s}{shared:9s} {ls}")
            total += sum(len(segments(l)) for l in leaves[idx])
    n_ovr = sum(len(plan_overrides(t, leaves)) for t in TMAS)
    bad, days = check_plan(leaves)
    print(f"\n{n_ovr} overrides au total ; controle jour par jour : {bad} anomalie(s) sur {days} jour-TMA (N1==N2 ou personne d'astreinte en conge)")


if __name__ == "__main__":
    ap = argparse.ArgumentParser()
    ap.add_argument("cmd", choices=["plan", "seed", "teardown", "reset-overrides"])
    ap.add_argument("--only", help="sous-chaine du nom de TMA")
    a = ap.parse_args()
    {"plan": cmd_plan, "seed": lambda: cmd_seed(a.only), "teardown": cmd_teardown, "reset-overrides": cmd_reset_overrides}[a.cmd]()
