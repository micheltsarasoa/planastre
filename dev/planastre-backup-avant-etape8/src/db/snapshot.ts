import type { Kysely } from "kysely";
import { absentKey, closureKey, type Snapshot } from "../coverage/coverage.ts";
import type { IsoDate } from "../lib/dates.ts";
import type { DB } from "./schema.ts";

/**
 * Charge d'un coup tout ce dont `couverture()` a besoin pour [from, to] (bornes incluses).
 * Le type d'absence n'est PAS lu : toute absence retire la personne, et le motif reste
 * hors du calcul (CLAUDE.md, règles 2 et 5).
 */
export async function loadSnapshot(
  db: Kysely<DB>,
  from: IsoDate,
  to: IsoDate,
): Promise<Snapshot> {
  const [tmas, assignments, absences, closures, holidays] = await Promise.all([
    db.selectFrom("tma").select(["id", "name"]).orderBy("name").execute(),
    db
      .selectFrom("assignments")
      .innerJoin("users", "users.id", "assignments.user_id")
      .select([
        "assignments.tma_id as tmaId",
        "users.id as userId",
        "users.name as name",
        "assignments.level as level",
        "assignments.start_date as startDate",
        "assignments.end_date as endDate",
        "users.active as active",
      ])
      .where("assignments.start_date", "<=", to)
      .where((eb) =>
        eb.or([
          eb("assignments.end_date", "is", null),
          eb("assignments.end_date", ">=", from),
        ]),
      )
      .execute(),
    db
      .selectFrom("absences")
      .select(["user_id", "date", "period"])
      .where("date", ">=", from)
      .where("date", "<=", to)
      .execute(),
    db
      .selectFrom("closures")
      .select(["tma_id", "date"])
      .where("date", ">=", from)
      .where("date", "<=", to)
      .execute(),
    db
      .selectFrom("holidays")
      .select("date")
      .where("date", ">=", from)
      .where("date", "<=", to)
      .execute(),
  ]);

  return {
    tmas,
    assignments: assignments.map((a) => ({ ...a, active: a.active === 1 })),
    absentKeys: new Set(
      absences.map((a) => absentKey(a.user_id, a.date, a.period)),
    ),
    closureKeys: new Set(closures.map((c) => closureKey(c.tma_id, c.date))),
    holidays: new Set(holidays.map((h) => h.date)),
  };
}
