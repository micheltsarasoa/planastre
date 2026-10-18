// AccÃ¨s aux absences. Le motif (type + commentaire) est masquÃ© ICI, dans l'objet de sortie :
// hors intÃ©ressÃ© et administrateur, la ligne ne contient ni `type` ni `comment` (CLAUDE.md, rÃ¨gle 5).
import type { Kysely } from "kysely";
import { can, type Actor } from "../auth/rights.ts";
import type { IsoDate } from "../lib/dates.ts";
import type { AbsenceType, DB, Period } from "./schema.ts";

export type AbsenceView =
  | { reveal: false; userId: number; date: IsoDate; period: Period }
  | {
      reveal: true;
      id: number;
      userId: number;
      date: IsoDate;
      period: Period;
      type: AbsenceType;
      comment: string | null;
    };

/** Absences de [from, to] (bornes incluses), vues par `viewer`. */
export async function listAbsences(
  db: Kysely<DB>,
  viewer: Actor,
  from: IsoDate,
  to: IsoDate,
): Promise<AbsenceView[]> {
  const rows = await db
    .selectFrom("absences")
    .select(["id", "user_id", "date", "period", "type", "comment"])
    .where("date", ">=", from)
    .where("date", "<=", to)
    .orderBy("date")
    .execute();
  return rows.map((r) =>
    can(viewer, "absence:readReason", r.user_id)
      ? {
          reveal: true,
          id: r.id,
          userId: r.user_id,
          date: r.date,
          period: r.period,
          type: r.type,
          comment: r.comment,
        }
      : { reveal: false, userId: r.user_id, date: r.date, period: r.period },
  );
}

/** Absences Ã  venir que `viewer` peut gÃ©rer : les siennes, ou toutes pour un administrateur. */
export async function listManageableAbsences(
  db: Kysely<DB>,
  viewer: Actor,
  from: IsoDate,
  to: IsoDate,
): Promise<(Extract<AbsenceView, { reveal: true }> & { userName: string })[]> {
  let q = db
    .selectFrom("absences")
    .innerJoin("users", "users.id", "absences.user_id")
    .select([
      "absences.id as id",
      "absences.user_id as user_id",
      "users.name as user_name",
      "absences.date as date",
      "absences.period as period",
      "absences.type as type",
      "absences.comment as comment",
    ])
    .where("absences.date", ">=", from)
    .where("absences.date", "<=", to);
  if (viewer.role !== "ADMIN") q = q.where("absences.user_id", "=", viewer.id);
  const rows = await q
    .orderBy("absences.date")
    .orderBy("absences.period")
    .orderBy("users.name")
    .execute();
  // Dernier garde-fou : on ne rend que ce que la matrice autorise.
  return rows
    .filter((r) => can(viewer, "absence:write", r.user_id))
    .map((r) => ({
      reveal: true as const,
      id: r.id,
      userId: r.user_id,
      userName: r.user_name,
      date: r.date,
      period: r.period,
      type: r.type,
      comment: r.comment,
    }));
}

/** PropriÃ©taire d'une absence, relu en base (jamais pris dans le formulaire). */
export async function findAbsenceOwner(
  db: Kysely<DB>,
  id: number,
): Promise<number | null> {
  const r = await db
    .selectFrom("absences")
    .select("user_id")
    .where("id", "=", id)
    .executeTakeFirst();
  return r ? r.user_id : null;
}

export async function deleteAbsence(db: Kysely<DB>, id: number): Promise<void> {
  await db.deleteFrom("absences").where("id", "=", id).execute();
}

/** Demi-journÃ©es dÃ©jÃ  dÃ©clarÃ©es pour cette personne dans [from, to]. */
export async function existingSlots(
  db: Kysely<DB>,
  userId: number,
  from: IsoDate,
  to: IsoDate,
): Promise<Set<string>> {
  const rows = await db
    .selectFrom("absences")
    .select(["date", "period"])
    .where("user_id", "=", userId)
    .where("date", ">=", from)
    .where("date", "<=", to)
    .execute();
  return new Set(rows.map((r) => `${r.date}|${r.period}`));
}

export async function insertAbsences(
  db: Kysely<DB>,
  userId: number,
  slots: { date: IsoDate; period: Period }[],
  type: AbsenceType,
  comment: string | null,
): Promise<void> {
  // Par paquets : SQL Server limite une requÃªte Ã  2100 paramÃ¨tres.
  for (let i = 0; i < slots.length; i += 100) {
    await db
      .insertInto("absences")
      .values(
        slots
          .slice(i, i + 100)
          .map((s) => ({ user_id: userId, ...s, type, comment })),
      )
      .execute();
  }
}
