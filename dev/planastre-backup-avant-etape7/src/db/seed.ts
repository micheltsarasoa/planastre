import type { Kysely } from "kysely";
import { addDays, nextMonday, todayParis } from "../lib/dates.ts";
import type { AbsenceType, DB } from "./schema.ts";

// Données FICTIVES uniquement (CLAUDE.md, règle 8). Calquées sur les maquettes.
// Jour d'indice i = semaine ⌊i/5⌋, jour ouvré i % 5 (0 = lundi).
// Absence : [type, moment] avec moment 0 = matin, 1 = après-midi, 2 = journée.
type Plan = Record<number, [AbsenceType, 0 | 1 | 2]>;

const PEOPLE: { name: string; tma: string; level: number; absences: Plan }[] = [
  {
    name: "Alice",
    tma: "Client A",
    level: 1,
    absences: {
      0: ["RTT", 0],
      7: ["LEAVE", 2],
      8: ["LEAVE", 2],
      9: ["LEAVE", 2],
    },
  },
  { name: "Bob", tma: "Client A", level: 2, absences: { 0: ["LEAVE", 0] } },
  {
    name: "Chloé",
    tma: "Client B",
    level: 1,
    absences: { 2: ["LEAVE", 2], 3: ["LEAVE", 2] },
  },
  { name: "David", tma: "Client B", level: 2, absences: { 3: ["RTT", 0] } },
  {
    name: "Emma",
    tma: "Client B",
    level: 3,
    absences: { 6: ["MISSION_EXTERNAL", 1] },
  },
  {
    name: "Farid",
    tma: "Client C",
    level: 1,
    absences: { 2: ["LEAVE", 2], 3: ["LEAVE", 2], 4: ["LEAVE", 2] },
  },
  {
    name: "Gina",
    tma: "Client C",
    level: 2,
    absences: { 2: ["MISSION_EXTERNAL", 2] },
  },
];

const CLOSURES: { tma: string; day: number }[] = [{ tma: "Client C", day: 4 }];

// Jours fériés métropole 2026-2027 (Pâques 2026 = 5 avril, 2027 = 28 mars).
const HOLIDAYS: [string, string][] = [
  ["2026-01-01", "Jour de l'an"],
  ["2026-04-06", "Lundi de Pâques"],
  ["2026-05-01", "Fête du travail"],
  ["2026-05-08", "Victoire 1945"],
  ["2026-05-14", "Ascension"],
  ["2026-05-25", "Lundi de Pentecôte"],
  ["2026-07-14", "Fête nationale"],
  ["2026-08-15", "Assomption"],
  ["2026-11-01", "Toussaint"],
  ["2026-11-11", "Armistice 1918"],
  ["2026-12-25", "Noël"],
  ["2027-01-01", "Jour de l'an"],
  ["2027-03-29", "Lundi de Pâques"],
  ["2027-05-01", "Fête du travail"],
  ["2027-05-06", "Ascension"],
  ["2027-05-08", "Victoire 1945"],
  ["2027-05-17", "Lundi de Pentecôte"],
  ["2027-07-14", "Fête nationale"],
  ["2027-08-15", "Assomption"],
  ["2027-11-01", "Toussaint"],
  ["2027-11-11", "Armistice 1918"],
  ["2027-12-25", "Noël"],
];

export async function seed(
  db: Kysely<DB>,
  opts: { monday?: string } = {},
): Promise<void> {
  const existing = await db.selectFrom("users").select("id").limit(1).execute();
  if (existing.length > 0) throw new Error("Base non vide : seed refusé.");

  const monday = opts.monday ?? nextMonday(todayParis());
  const dateOf = (i: number) =>
    addDays(monday, Math.floor(i / 5) * 7 + (i % 5));

  await db
    .insertInto("users")
    .values([
      {
        name: "Admin",
        email: "admin@example.test",
        role: "ADMIN",
        external_id: null,
      },
      {
        name: "Visiteur",
        email: "visiteur@example.test",
        role: "VISITOR",
        external_id: null,
      },
      ...PEOPLE.map((p) => ({
        name: p.name,
        email: `${p.name.normalize("NFD").replace(/\p{M}/gu, "").toLowerCase()}@example.test`,
        role: "USER" as const,
        external_id: null,
      })),
    ])
    .execute();
  await db
    .insertInto("tma")
    .values([...new Set(PEOPLE.map((p) => p.tma))].map((name) => ({ name })))
    .execute();

  const users = new Map(
    (await db.selectFrom("users").select(["id", "name"]).execute()).map((u) => [
      u.name,
      u.id,
    ]),
  );
  const tmas = new Map(
    (await db.selectFrom("tma").select(["id", "name"]).execute()).map((t) => [
      t.name,
      t.id,
    ]),
  );

  await db
    .insertInto("assignments")
    .values(
      PEOPLE.map((p) => ({
        user_id: users.get(p.name)!,
        tma_id: tmas.get(p.tma)!,
        level: p.level,
        start_date: addDays(monday, -365),
        end_date: null,
      })),
    )
    .execute();

  await db
    .insertInto("absences")
    .values(
      PEOPLE.flatMap((p) =>
        Object.entries(p.absences).flatMap(([day, [type, when]]) =>
          (when === 2
            ? (["MORNING", "AFTERNOON"] as const)
            : [when === 0 ? ("MORNING" as const) : ("AFTERNOON" as const)]
          ).map((period) => ({
            user_id: users.get(p.name)!,
            date: dateOf(Number(day)),
            period,
            type,
            comment: null,
          })),
        ),
      ),
    )
    .execute();

  await db
    .insertInto("closures")
    .values(
      CLOSURES.map((c) => ({ tma_id: tmas.get(c.tma)!, date: dateOf(c.day) })),
    )
    .execute();
  await db
    .insertInto("holidays")
    .values(HOLIDAYS.map(([date, label]) => ({ date, label })))
    .execute();
}
