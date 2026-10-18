import type { Kysely } from "kysely";
import { afterEach, beforeEach, describe, expect, it } from "vitest";
import { listAbsences } from "../db/absences.ts";
import { createDb, migrateToLatest } from "../db/index.ts";
import type { DB } from "../db/schema.ts";
import { seed } from "../db/seed.ts";
import { loadSnapshot } from "../db/snapshot.ts";
import { listLoginUsers, listStaff, type UserRow } from "../db/users.ts";
import { addDays } from "../lib/dates.ts";
import { buildPlanning, teamTmaIds, type Group } from "./view.ts";

// Semaine du seed : lundi 19 oct. 2026 (maquette A). Deux semaines affichées.
const MONDAY = "2026-10-19";
const DAYS = [0, 1, 2, 3, 4, 7, 8, 9, 10, 11].map((n) => addDays(MONDAY, n));
const LAST = addDays(MONDAY, 13);
// Index d'une case : 2 par jour (matin, après-midi).
const cell = (day: number, afternoon = false) => day * 2 + (afternoon ? 1 : 0);

let db: Kysely<DB>;
let users: UserRow[];

beforeEach(async () => {
  db = createDb(":memory:");
  await migrateToLatest(db);
  await seed(db, { monday: MONDAY });
  users = await listLoginUsers(db);
});
afterEach(async () => {
  await db.destroy();
});

async function plan(viewerName: string, tmaIds: number[] | null = null) {
  const viewer = users.find((u) => u.name === viewerName)!;
  const snapshot = await loadSnapshot(db, MONDAY, LAST);
  const assigned = new Set(snapshot.assignments.map((a) => a.userId));
  const groups = buildPlanning({
    snapshot,
    absences: await listAbsences(db, viewer, MONDAY, LAST),
    days: DAYS,
    tmaIds,
    unassigned: (await listStaff(db)).filter((p) => !assigned.has(p.userId)),
  });
  return { groups, snapshot, viewer };
}
const group = (groups: Group[], name: string) =>
  groups.find((g) => g.name === name)!;

describe("ligne « Personnes disponibles » (calcul de couverture)", () => {
  it("Client A : lundi matin = trou (0), lundi après-midi = 2 personnes (S01)", async () => {
    const { groups } = await plan("Visiteur");
    const a = group(groups, "Client A").coverage!;
    expect(a[cell(0)]).toEqual({ state: "gap", count: 0, names: [] });
    expect(a[cell(0, true)]).toEqual({
      state: "ok",
      count: 2,
      names: ["Alice", "Bob"],
    });
  });

  it("Client C : mercredi = trou, jeudi = Gina seule (à surveiller), vendredi = fermée (S02)", async () => {
    const { groups } = await plan("Visiteur");
    const c = group(groups, "Client C").coverage!;
    expect(c[cell(2)]).toMatchObject({ state: "gap", count: 0 });
    expect(c[cell(2, true)]).toMatchObject({ state: "gap", count: 0 });
    expect(c[cell(3)]).toEqual({ state: "watch", count: 1, names: ["Gina"] });
    expect(c[cell(4)]).toEqual({ state: "closed", reason: "closure" });
  });

  it("compte les trous et les « à surveiller » de la période", async () => {
    const { groups } = await plan("Visiteur");
    expect(group(groups, "Client A").gaps).toBe(1);
    expect(group(groups, "Client C").gaps).toBeGreaterThanOrEqual(2);
    expect(group(groups, "Client B").watches).toBeGreaterThan(0);
  });

  it("un jour férié ferme toutes les TMA (S04)", async () => {
    await db
      .insertInto("holidays")
      .values({ date: "2026-10-21", label: "Test" })
      .execute();
    const { groups } = await plan("Visiteur");
    for (const g of groups) {
      expect(g.coverage![cell(2)]).toEqual({
        state: "closed",
        reason: "holiday",
      });
    }
  });
});

describe("cases des personnes : le motif suit le droit de lecture", () => {
  it("le visiteur voit « absent », sans type ni commentaire", async () => {
    const { groups } = await plan("Visiteur");
    const alice = group(groups, "Client A").people.find(
      (p) => p.name === "Alice",
    )!;
    expect(alice.cells[cell(0)]).toEqual({ kind: "absent" });
    expect(alice.cells[cell(0, true)]).toEqual({ kind: "free" });
    expect(JSON.stringify(groups)).not.toMatch(/RTT|LEAVE|MISSION|SICK/);
  });

  it("Alice voit son RTT, mais la case de Bob reste « absent »", async () => {
    const { groups } = await plan("Alice");
    const people = group(groups, "Client A").people;
    expect(people.find((p) => p.name === "Alice")!.cells[cell(0)]).toEqual({
      kind: "detail",
      type: "RTT",
      comment: null,
    });
    expect(people.find((p) => p.name === "Bob")!.cells[cell(0)]).toEqual({
      kind: "absent",
    });
  });

  it("l'administrateur voit tous les motifs", async () => {
    const { groups } = await plan("Admin");
    const bob = group(groups, "Client A").people.find((p) => p.name === "Bob")!;
    expect(bob.cells[cell(0)]).toMatchObject({ kind: "detail", type: "LEAVE" });
  });

  it("une case fermée reste fermée même si une absence existe ce jour-là", async () => {
    await db
      .insertInto("absences")
      .values({
        user_id: users.find((u) => u.name === "Gina")!.id,
        date: addDays(MONDAY, 4),
        period: "MORNING",
        type: "SICK",
        comment: null,
      })
      .execute();
    const { groups } = await plan("Admin");
    const gina = group(groups, "Client C").people.find(
      (p) => p.name === "Gina",
    )!;
    expect(gina.cells[cell(4)]).toEqual({ kind: "closed" });
  });
});

describe("lignes et filtres", () => {
  it("personnes triées par niveau puis nom, avec leur niveau", async () => {
    const { groups } = await plan("Visiteur");
    expect(
      group(groups, "Client B").people.map((p) => [p.name, p.level]),
    ).toEqual([
      ["Chloé", 1],
      ["David", 2],
      ["Emma", 3],
    ]);
  });

  it("vue Équipe : seulement les TMA d'Alice ; teamTmaIds la retrouve", async () => {
    const { snapshot, viewer } = await plan("Alice");
    const ids = teamTmaIds(snapshot, viewer.id);
    expect(ids).toHaveLength(1);
    const { groups } = await plan("Alice", ids);
    expect(groups.map((g) => g.name)).toEqual(["Client A"]);
  });

  it("un visiteur n'a aucune TMA", async () => {
    const { snapshot, viewer } = await plan("Visiteur");
    expect(teamTmaIds(snapshot, viewer.id)).toEqual([]);
  });

  it("une personne sans affectation apparaît en « Sans affectation » (vue Domaine seulement)", async () => {
    await db
      .insertInto("users")
      .values({
        name: "Hugo",
        email: "hugo@example.test",
        role: "USER",
        external_id: null,
      })
      .execute();
    users = await listLoginUsers(db);
    const hugo = users.find((u) => u.name === "Hugo")!;
    await db
      .insertInto("absences")
      .values({
        user_id: hugo.id,
        date: MONDAY,
        period: "MORNING",
        type: "LEAVE",
        comment: null,
      })
      .execute();

    const domain = (await plan("Visiteur")).groups;
    const orphans = group(domain, "Sans affectation");
    expect(orphans.coverage).toBeNull();
    expect(orphans.people[0]!.cells[cell(0)]).toEqual({ kind: "absent" });

    const { snapshot, viewer } = await plan("Alice");
    const team = (await plan("Alice", teamTmaIds(snapshot, viewer.id))).groups;
    expect(team.some((g) => g.name === "Sans affectation")).toBe(false);
  });
});
