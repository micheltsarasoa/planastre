import type { Kysely } from "kysely";
import { afterEach, beforeEach, describe, expect, it } from "vitest";
import { listAbsences, listManageableAbsences } from "./absences.ts";
import { createDb, migrateToLatest } from "./index.ts";
import type { DB } from "./schema.ts";
import { seed } from "./seed.ts";
import { listLoginUsers, type UserRow } from "./users.ts";

let db: Kysely<DB>;
let alice: UserRow, bob: UserRow, admin: UserRow, visitor: UserRow;

beforeEach(async () => {
  db = createDb(":memory:");
  await migrateToLatest(db);
  await seed(db, { monday: "2026-10-19" });
  const users = await listLoginUsers(db);
  const by = (n: string) => users.find((u) => u.name === n)!;
  [alice, bob, admin, visitor] = [
    by("Alice"),
    by("Bob"),
    by("Admin"),
    by("Visiteur"),
  ];
  // Une absence au motif sensible, avec commentaire, pour Alice.
  await db
    .insertInto("absences")
    .values({
      user_id: alice.id,
      date: "2026-10-23",
      period: "MORNING",
      type: "SICK",
      comment: "chimiothérapie",
    })
    .execute();
});
afterEach(async () => {
  await db.destroy();
});

const week = (viewer: UserRow) =>
  listAbsences(db, viewer, "2026-10-19", "2026-10-23");

describe("listAbsences : le motif est masqué dans la couche d'accès (R22)", () => {
  it("le visiteur et un collègue reçoivent des objets sans `type` ni `comment`", async () => {
    for (const viewer of [visitor, bob]) {
      const rows = await week(viewer);
      const hers = rows.find(
        (r) => r.userId === alice.id && r.date === "2026-10-23",
      )!;
      expect(hers.reveal).toBe(false);
      expect(Object.keys(hers).sort()).toEqual([
        "date",
        "period",
        "reveal",
        "userId",
      ]);
      // Bob voit son propre motif ; on vérifie seulement ce qui concerne les autres.
      const others = rows.filter((r) => r.userId !== viewer.id);
      expect(JSON.stringify(others)).not.toMatch(/SICK|RTT|LEAVE|chimio/);
    }
  });

  it("l'intéressée voit son motif, mais pas celui de Bob", async () => {
    const rows = await week(alice);
    expect(
      rows.find((r) => r.userId === alice.id && r.date === "2026-10-23"),
    ).toMatchObject({ reveal: true, type: "SICK", comment: "chimiothérapie" });
    const bobs = rows.find((r) => r.userId === bob.id)!;
    expect(bobs.reveal).toBe(false);
    expect("type" in bobs).toBe(false);
  });

  it("l'administrateur voit tout", async () => {
    const rows = await week(admin);
    expect(rows.length).toBeGreaterThan(0);
    expect(rows.every((r) => r.reveal)).toBe(true);
  });

  it("un compte désactivé ne voit aucun motif", async () => {
    const rows = await week({ ...admin, active: false });
    expect(rows.every((r) => !r.reveal)).toBe(true);
  });

  it("respecte la fenêtre [from, to], bornes incluses", async () => {
    const rows = await listAbsences(db, admin, "2026-10-23", "2026-10-23");
    expect(new Set(rows.map((r) => r.date))).toEqual(new Set(["2026-10-23"]));
    expect(rows.some((r) => r.userId === alice.id)).toBe(true);
  });
});

describe("listManageableAbsences", () => {
  const range = (v: UserRow) =>
    listManageableAbsences(db, v, "2026-10-19", "2026-11-30");

  it("un utilisateur ne reçoit que les siennes", async () => {
    const rows = await range(alice);
    expect(rows.length).toBeGreaterThan(0);
    expect(rows.every((r) => r.userId === alice.id)).toBe(true);
  });

  it("le visiteur ne reçoit rien ; l'administrateur reçoit tout le monde", async () => {
    expect(await range(visitor)).toEqual([]);
    const all = new Set((await range(admin)).map((r) => r.userId));
    expect(all.has(alice.id) && all.has(bob.id)).toBe(true);
  });
});
