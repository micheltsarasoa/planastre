import type { Kysely } from "kysely";
import { afterEach, beforeEach, describe, expect, it } from "vitest";
import { createDb, migrateToLatest } from "./index.ts";
import type { DB } from "./schema.ts";
import { seed } from "./seed.ts";

let db: Kysely<DB>;

beforeEach(async () => {
  db = createDb(":memory:");
  await migrateToLatest(db);
});
afterEach(async () => {
  await db.destroy();
});

const count = async (table: keyof DB) => {
  const rows = await db.selectFrom(table).selectAll().execute();
  return rows.length;
};

describe("migration + seed fictif", () => {
  it("crée toutes les tables", async () => {
    const tables = (await db.introspection.getTables()).map((t) => t.name);
    expect(tables).toEqual(
      expect.arrayContaining([
        "users",
        "tma",
        "assignments",
        "absences",
        "closures",
        "holidays",
        "audit_log",
      ]),
    );
  });

  it("seed : 9 utilisateurs, 3 TMA, 7 affectations, 22 demi-journées d'absence, 1 fermeture", async () => {
    await seed(db, { monday: "2026-10-19" });
    expect(await count("users")).toBe(9);
    expect(await count("tma")).toBe(3);
    expect(await count("assignments")).toBe(7);
    expect(await count("absences")).toBe(22);
    expect(await count("closures")).toBe(1);
    expect(await count("holidays")).toBeGreaterThanOrEqual(20);
  });

  it("seed : Alice absente lundi matin seulement, Bob aussi (le trou de Client A)", async () => {
    await seed(db, { monday: "2026-10-19" });
    const rows = await db
      .selectFrom("absences")
      .innerJoin("users", "users.id", "absences.user_id")
      .select(["users.name", "absences.period"])
      .where("absences.date", "=", "2026-10-19")
      .orderBy("users.name")
      .execute();
    expect(rows).toEqual([
      { name: "Alice", period: "MORNING" },
      { name: "Bob", period: "MORNING" },
    ]);
  });

  it("seed : refuse une base non vide", async () => {
    await seed(db, { monday: "2026-10-19" });
    await expect(seed(db, { monday: "2026-10-19" })).rejects.toThrow(
      "Base non vide",
    );
  });
});

describe("contraintes de la base", () => {
  beforeEach(() => seed(db, { monday: "2026-10-19" }));
  const alice = () =>
    db
      .selectFrom("users")
      .select("id")
      .where("name", "=", "Alice")
      .executeTakeFirstOrThrow();

  it("refuse deux absences sur la même demi-journée", async () => {
    const { id } = await alice();
    await expect(
      db
        .insertInto("absences")
        .values({
          user_id: id,
          date: "2026-10-19",
          period: "MORNING",
          type: "LEAVE",
          comment: null,
        })
        .execute(),
    ).rejects.toThrow();
  });

  it("refuse une période ou un type inconnu", async () => {
    const { id } = await alice();
    const base = { user_id: id, date: "2026-10-22", comment: null };
    await expect(
      db
        .insertInto("absences")
        .values({ ...base, period: "NOON" as never, type: "LEAVE" })
        .execute(),
    ).rejects.toThrow();
    await expect(
      db
        .insertInto("absences")
        .values({ ...base, period: "MORNING", type: "HOLIDAY" as never })
        .execute(),
    ).rejects.toThrow();
  });

  it("refuse une affectation qui finit avant de commencer, ou en double au même début", async () => {
    const { id } = await alice();
    const tma = await db
      .selectFrom("tma")
      .select("id")
      .where("name", "=", "Client B")
      .executeTakeFirstOrThrow();
    const base = { user_id: id, tma_id: tma.id, level: 2 };
    await expect(
      db
        .insertInto("assignments")
        .values({ ...base, start_date: "2026-11-01", end_date: "2026-10-01" })
        .execute(),
    ).rejects.toThrow();
    await db
      .insertInto("assignments")
      .values({ ...base, start_date: "2026-11-01", end_date: null })
      .execute();
    await expect(
      db
        .insertInto("assignments")
        .values({ ...base, start_date: "2026-11-01", end_date: null })
        .execute(),
    ).rejects.toThrow();
  });

  it("refuse une absence pour un utilisateur inexistant", async () => {
    await expect(
      db
        .insertInto("absences")
        .values({
          user_id: 9999,
          date: "2026-10-22",
          period: "MORNING",
          type: "LEAVE",
          comment: null,
        })
        .execute(),
    ).rejects.toThrow();
  });

  it("garde les accents intacts (aller-retour « Congés »)", async () => {
    const { id } = await alice();
    const comment = "Congés d'été — déjà posés, pôle réseau";
    await db
      .updateTable("absences")
      .set({ comment })
      .where("user_id", "=", id)
      .where("date", "=", "2026-10-19")
      .execute();
    const row = await db
      .selectFrom("absences")
      .select("comment")
      .where("user_id", "=", id)
      .where("date", "=", "2026-10-19")
      .executeTakeFirstOrThrow();
    expect(row.comment).toBe(comment);
  });
});
