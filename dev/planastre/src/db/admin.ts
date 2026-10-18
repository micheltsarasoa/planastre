// Accès aux données de l'administration (utilisateurs, TMA, affectations, fermetures, fériés).
// Module d'accès : aucune règle de droit ici, elles vivent dans src/admin/service.ts.
// Pas de `returning` ni de SQL brut (non portables SQLite ↔ SQL Server, CLAUDE.md règle 6) :
// l'identifiant d'une ligne créée se relit par sa clé naturelle.
import type { Kysely } from "kysely";
import type { IsoDate } from "../lib/dates.ts";
import type { DB, Role } from "./schema.ts";

// ---------- Utilisateurs ----------

export interface AdminUser {
  id: number;
  name: string;
  email: string;
  role: Role;
  active: boolean;
}

export async function listUsers(db: Kysely<DB>): Promise<AdminUser[]> {
  const rows = await db
    .selectFrom("users")
    .select(["id", "name", "email", "role", "active"])
    .orderBy("name")
    .execute();
  return rows.map((u) => ({ ...u, active: u.active === 1 }));
}

/** Autre utilisateur portant déjà cet e-mail (déjà en minuscules) ? */
export async function emailTaken(
  db: Kysely<DB>,
  email: string,
  exceptId?: number,
): Promise<boolean> {
  let q = db
    .selectFrom("users")
    .select("id")
    .where((eb) => eb(eb.fn("lower", ["email"]), "=", email));
  if (exceptId !== undefined) q = q.where("id", "!=", exceptId);
  return (await q.executeTakeFirst()) !== undefined;
}

export async function insertUser(
  db: Kysely<DB>,
  u: { name: string; email: string; role: Role },
): Promise<number> {
  await db.insertInto("users").values(u).execute();
  const row = await db
    .selectFrom("users")
    .select("id")
    .where("email", "=", u.email)
    .executeTakeFirstOrThrow();
  return row.id;
}

export async function updateUserRow(
  db: Kysely<DB>,
  id: number,
  u: { name: string; role: Role; active: boolean },
): Promise<void> {
  await db
    .updateTable("users")
    .set({ name: u.name, role: u.role, active: u.active ? 1 : 0 })
    .where("id", "=", id)
    .execute();
}

// ---------- TMA ----------

export interface TmaRow {
  id: number;
  name: string;
}

export async function listTmas(db: Kysely<DB>): Promise<TmaRow[]> {
  return db.selectFrom("tma").select(["id", "name"]).orderBy("name").execute();
}

export async function findTma(
  db: Kysely<DB>,
  id: number,
): Promise<TmaRow | null> {
  const t = await db
    .selectFrom("tma")
    .select(["id", "name"])
    .where("id", "=", id)
    .executeTakeFirst();
  return t ?? null;
}

export async function tmaNameTaken(
  db: Kysely<DB>,
  name: string,
  exceptId?: number,
): Promise<boolean> {
  let q = db
    .selectFrom("tma")
    .select("id")
    .where((eb) => eb(eb.fn("lower", ["name"]), "=", name.toLowerCase()));
  if (exceptId !== undefined) q = q.where("id", "!=", exceptId);
  return (await q.executeTakeFirst()) !== undefined;
}

export async function insertTma(db: Kysely<DB>, name: string): Promise<number> {
  await db.insertInto("tma").values({ name }).execute();
  const row = await db
    .selectFrom("tma")
    .select("id")
    .where("name", "=", name)
    .executeTakeFirstOrThrow();
  return row.id;
}

export async function renameTmaRow(
  db: Kysely<DB>,
  id: number,
  name: string,
): Promise<void> {
  await db.updateTable("tma").set({ name }).where("id", "=", id).execute();
}

// ---------- Affectations ----------

export interface AssignmentRow {
  id: number;
  userId: number;
  userName: string;
  tmaId: number;
  level: number;
  start: IsoDate;
  end: IsoDate | null;
}

const assignmentSelect = (db: Kysely<DB>) =>
  db
    .selectFrom("assignments")
    .innerJoin("users", "users.id", "assignments.user_id")
    .select([
      "assignments.id as id",
      "assignments.user_id as userId",
      "users.name as userName",
      "assignments.tma_id as tmaId",
      "assignments.level as level",
      "assignments.start_date as start",
      "assignments.end_date as end",
    ]);

/** Toutes les affectations d'une TMA (en cours, futures et terminées), niveau puis nom. */
export async function listAssignments(
  db: Kysely<DB>,
  tmaId: number,
): Promise<AssignmentRow[]> {
  return assignmentSelect(db)
    .where("assignments.tma_id", "=", tmaId)
    .orderBy("assignments.level")
    .orderBy("users.name")
    .orderBy("assignments.start_date")
    .execute();
}

export async function findAssignment(
  db: Kysely<DB>,
  id: number,
): Promise<AssignmentRow | null> {
  const a = await assignmentSelect(db)
    .where("assignments.id", "=", id)
    .executeTakeFirst();
  return a ?? null;
}

/** Les affectations d'une personne dans une TMA : de quoi tester le chevauchement. */
export async function listPairAssignments(
  db: Kysely<DB>,
  userId: number,
  tmaId: number,
): Promise<{ id: number; start: IsoDate; end: IsoDate | null }[]> {
  return db
    .selectFrom("assignments")
    .select(["id", "start_date as start", "end_date as end"])
    .where("user_id", "=", userId)
    .where("tma_id", "=", tmaId)
    .execute();
}

export async function insertAssignment(
  db: Kysely<DB>,
  a: {
    userId: number;
    tmaId: number;
    level: number;
    start: IsoDate;
    end: IsoDate | null;
  },
): Promise<void> {
  await db
    .insertInto("assignments")
    .values({
      user_id: a.userId,
      tma_id: a.tmaId,
      level: a.level,
      start_date: a.start,
      end_date: a.end,
    })
    .execute();
}

export async function updateAssignmentRow(
  db: Kysely<DB>,
  id: number,
  a: { level: number; start: IsoDate; end: IsoDate | null },
): Promise<void> {
  await db
    .updateTable("assignments")
    .set({ level: a.level, start_date: a.start, end_date: a.end })
    .where("id", "=", id)
    .execute();
}

export async function deleteAssignmentRow(
  db: Kysely<DB>,
  id: number,
): Promise<void> {
  await db.deleteFrom("assignments").where("id", "=", id).execute();
}

// ---------- Fermetures ----------

export interface ClosureRow {
  id: number;
  tmaId: number;
  date: IsoDate;
}

/** Fermetures d'une TMA à partir de `from` (incluse). */
export async function listClosures(
  db: Kysely<DB>,
  tmaId: number,
  from: IsoDate,
): Promise<ClosureRow[]> {
  return db
    .selectFrom("closures")
    .select(["id", "tma_id as tmaId", "date"])
    .where("tma_id", "=", tmaId)
    .where("date", ">=", from)
    .orderBy("date")
    .execute();
}

export async function closureDates(
  db: Kysely<DB>,
  tmaId: number,
  from: IsoDate,
  to: IsoDate,
): Promise<Set<IsoDate>> {
  const rows = await db
    .selectFrom("closures")
    .select("date")
    .where("tma_id", "=", tmaId)
    .where("date", ">=", from)
    .where("date", "<=", to)
    .execute();
  return new Set(rows.map((r) => r.date));
}

export async function insertClosures(
  db: Kysely<DB>,
  tmaId: number,
  dates: IsoDate[],
): Promise<void> {
  // Par paquets : SQL Server limite une requête à 2100 paramètres.
  for (let i = 0; i < dates.length; i += 100) {
    await db
      .insertInto("closures")
      .values(dates.slice(i, i + 100).map((date) => ({ tma_id: tmaId, date })))
      .execute();
  }
}

export async function findClosure(
  db: Kysely<DB>,
  id: number,
): Promise<ClosureRow | null> {
  const c = await db
    .selectFrom("closures")
    .select(["id", "tma_id as tmaId", "date"])
    .where("id", "=", id)
    .executeTakeFirst();
  return c ?? null;
}

export async function deleteClosureRow(
  db: Kysely<DB>,
  id: number,
): Promise<void> {
  await db.deleteFrom("closures").where("id", "=", id).execute();
}

// ---------- Jours fériés ----------

export interface HolidayRow {
  date: IsoDate;
  label: string;
}

/** Fériés à partir de `from` (incluse), du plus proche au plus lointain. */
export async function listHolidays(
  db: Kysely<DB>,
  from: IsoDate,
): Promise<HolidayRow[]> {
  return db
    .selectFrom("holidays")
    .select(["date", "label"])
    .where("date", ">=", from)
    .orderBy("date")
    .execute();
}

export async function holidayExists(
  db: Kysely<DB>,
  date: IsoDate,
): Promise<boolean> {
  const r = await db
    .selectFrom("holidays")
    .select("date")
    .where("date", "=", date)
    .executeTakeFirst();
  return r !== undefined;
}

export async function insertHoliday(
  db: Kysely<DB>,
  date: IsoDate,
  label: string,
): Promise<void> {
  await db.insertInto("holidays").values({ date, label }).execute();
}

export async function deleteHolidayRow(
  db: Kysely<DB>,
  date: IsoDate,
): Promise<void> {
  await db.deleteFrom("holidays").where("date", "=", date).execute();
}
