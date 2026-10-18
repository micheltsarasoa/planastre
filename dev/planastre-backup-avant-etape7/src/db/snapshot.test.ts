// Test de bout en bout du calcul : vraie base (SQLite mémoire) → snapshot → couverture().
import type { Kysely } from "kysely";
import { afterEach, beforeEach, describe, expect, it } from "vitest";
import { couverture, type Period } from "../coverage/coverage.ts";
import { createDb, migrateToLatest } from "./index.ts";
import type { AbsenceType, DB } from "./schema.ts";
import { seed } from "./seed.ts";
import { loadSnapshot } from "./snapshot.ts";

let db: Kysely<DB>;

beforeEach(async () => {
  db = createDb(":memory:");
  await migrateToLatest(db);
  await seed(db, { monday: "2026-10-19" });
});
afterEach(async () => {
  await db.destroy();
});

const tmaId = async (name: string) =>
  (
    await db
      .selectFrom("tma")
      .select("id")
      .where("name", "=", name)
      .executeTakeFirstOrThrow()
  ).id;
const userId = async (name: string) =>
  (
    await db
      .selectFrom("users")
      .select("id")
      .where("name", "=", name)
      .executeTakeFirstOrThrow()
  ).id;

async function who(
  tma: string,
  date: string,
  period: Period,
  from = "2026-10-19",
  to = "2026-11-13",
) {
  const s = await loadSnapshot(db, from, to);
  const c = couverture(s, date, period, await tmaId(tma));
  return c.open ? c.available.map((p) => p.name) : c.reason;
}

describe("scénarios des maquettes, sur la base de démonstration", () => {
  it("S01 Client A, lundi matin : personne (trou) ; après-midi : Alice puis Bob", async () => {
    expect(await who("Client A", "2026-10-19", "MORNING")).toEqual([]);
    expect(await who("Client A", "2026-10-19", "AFTERNOON")).toEqual([
      "Alice",
      "Bob",
    ]);
  });

  it("S02 Client C, mercredi : trou toute la journée ; jeudi : Gina seule ; vendredi : fermée", async () => {
    expect(await who("Client C", "2026-10-21", "MORNING")).toEqual([]);
    expect(await who("Client C", "2026-10-21", "AFTERNOON")).toEqual([]);
    expect(await who("Client C", "2026-10-22", "MORNING")).toEqual(["Gina"]);
    expect(await who("Client C", "2026-10-23", "MORNING")).toBe("closure");
  });

  it("S03 Client B, jeudi matin : Emma seule (« une seule personne »), l'après-midi David aussi", async () => {
    expect(await who("Client B", "2026-10-22", "MORNING")).toEqual(["Emma"]);
    expect(await who("Client B", "2026-10-22", "AFTERNOON")).toEqual([
      "David",
      "Emma",
    ]);
  });

  it("S04 le 11 novembre (férié) est fermé pour toutes les TMA", async () => {
    expect(await who("Client A", "2026-11-11", "MORNING")).toBe("holiday");
    expect(await who("Client B", "2026-11-11", "MORNING")).toBe("holiday");
  });
});

describe("règles tenues par le chargement", () => {
  it("R19 tout type d'absence retire la personne (maladie, temps partiel, mission interne…)", async () => {
    const [alice, bob, chloe] = await Promise.all([
      userId("Alice"),
      userId("Bob"),
      userId("Chloé"),
    ]);
    const add = (
      user_id: number,
      date: string,
      period: Period,
      type: AbsenceType,
    ) =>
      db
        .insertInto("absences")
        .values({ user_id, date, period, type, comment: null })
        .execute();
    await add(alice, "2026-10-20", "MORNING", "SICK");
    await add(bob, "2026-10-20", "AFTERNOON", "PART_TIME");
    await add(chloe, "2026-10-27", "MORNING", "MISSION_INTERNAL");
    expect(await who("Client A", "2026-10-20", "MORNING")).toEqual(["Bob"]);
    expect(await who("Client A", "2026-10-20", "AFTERNOON")).toEqual(["Alice"]);
    expect(await who("Client B", "2026-10-27", "MORNING")).toEqual([
      "David",
      "Emma",
    ]);
  });

  it("R20 un utilisateur désactivé en base est exclu du calcul", async () => {
    await db
      .updateTable("users")
      .set({ active: 0 })
      .where("name", "=", "Gina")
      .execute();
    expect(await who("Client C", "2026-10-22", "MORNING")).toEqual([]);
  });

  it("R21 le snapshot ne couvre que sa fenêtre [from, to] bornes incluses", async () => {
    const s = await loadSnapshot(db, "2026-10-20", "2026-10-23");
    expect(s.absentKeys.size).toBeGreaterThan(0);
    for (const k of s.absentKeys) {
      const date = k.split("|")[1]!;
      expect(date >= "2026-10-20" && date <= "2026-10-23").toBe(true);
    }
  });

  it("R28 le chargement écarte les affectations terminées avant la fenêtre ou commencées après", async () => {
    const gina = await userId("Gina");
    await db
      .updateTable("assignments")
      .set({ end_date: "2026-10-18" })
      .where("user_id", "=", gina)
      .execute();
    const s = await loadSnapshot(db, "2026-10-19", "2026-11-13");
    expect(s.assignments.map((a) => a.name)).not.toContain("Gina");
    expect(await who("Client C", "2026-10-22", "MORNING")).toEqual([]); // Farid absent, Gina partie
    const t = await loadSnapshot(db, "2025-01-01", "2025-01-31"); // avant toute affectation du seed (début 2025-10-20)
    expect(t.assignments).toEqual([]);
  });

  it("R22 le snapshot ne contient jamais le type ni le motif d'absence", async () => {
    const s = await loadSnapshot(db, "2026-10-19", "2026-11-13");
    const json = JSON.stringify({ ...s, absentKeys: [...s.absentKeys] });
    for (const t of ["LEAVE", "RTT", "SICK", "PART_TIME", "MISSION"]) {
      expect(json).not.toContain(t);
    }
  });
});
