// Écritures d'administration, sans dépendance à Next (testées sur base en mémoire).
// Ordre imposé (CLAUDE.md, règle 4) : droits (refus par défaut) → zod → transaction → audit.
// Chaque fonction commence par `authorizeActor(…, "admin:manage")` : jamais de lecture du
// formulaire avant le contrôle des droits.
import type { Kysely } from "kysely";
import { z } from "zod";
import { authorizeActor } from "../auth/guard.ts";
import type { Actor } from "../auth/rights.ts";
import {
  closureDates,
  deleteAssignmentRow,
  deleteClosureRow,
  deleteHolidayRow,
  emailTaken,
  findAssignment,
  findClosure,
  findTma,
  holidayExists,
  insertAssignment,
  insertClosures,
  insertHoliday,
  insertTma,
  insertUser,
  listPairAssignments,
  renameTmaRow,
  tmaNameTaken,
  updateAssignmentRow,
  updateUserRow,
} from "../db/admin.ts";
import { audit } from "../db/audit.ts";
import type { DB } from "../db/schema.ts";
import { findUser } from "../db/users.ts";
import { addDays, daysBetween, isIsoDate, isWeekend } from "../lib/dates.ts";
import { findOverlap } from "./overlap.ts";

export type AdminOutcome =
  | { ok: true; id?: number } // `id` : la ligne créée, quand la page doit s'y rendre
  | {
      ok: false;
      error:
        | "invalid"
        | "not_found"
        | "duplicate"
        | "overlap"
        | "not_assignable"
        | "self";
    };

type Raw = Record<string, unknown>;
type Caller = (Actor & { id: number }) | null;

const OK: AdminOutcome = { ok: true };
const fail = (error: Extract<AdminOutcome, { ok: false }>["error"]) =>
  ({ ok: false, error }) as const;

const id = z.coerce.number().int().positive();
const name = z.string().trim().min(1).max(100);
// Bornes larges : elles attrapent surtout les fautes de frappe (0202, 20266).
const isoDate = z
  .string()
  .trim()
  .refine((d) => isIsoDate(d) && d >= "2000-01-01" && d <= "2099-12-31");
const optionalDate = z
  .string()
  .trim()
  .optional()
  .transform((d) => d || null)
  .pipe(isoDate.nullable());
const role = z.enum(["VISITOR", "USER", "ADMIN"]);
// Case à cocher HTML : « 1 » si cochée, absente sinon.
const checkbox = z
  .literal("1")
  .optional()
  .transform((v) => v === "1");
const level = z.coerce.number().int().min(1).max(99);

const endAfterStart = (d: { start: string; end: string | null }) =>
  d.end === null || d.end >= d.start;

const requireAdmin = (db: Kysely<DB>, actor: Caller) =>
  authorizeActor(db, actor, "admin:manage");

// ---------- Utilisateurs ----------

const createUserInput = z.object({
  name,
  email: z.string().trim().toLowerCase().max(200).pipe(z.email()),
  role,
});

export async function createUser(
  db: Kysely<DB>,
  actor: Caller,
  raw: Raw,
): Promise<AdminOutcome> {
  await requireAdmin(db, actor);
  const parsed = createUserInput.safeParse(raw);
  if (!parsed.success) return fail("invalid");
  const u = parsed.data;
  return db.transaction().execute(async (trx): Promise<AdminOutcome> => {
    if (await emailTaken(trx, u.email)) return fail("duplicate");
    const newId = await insertUser(trx, u);
    await audit(trx, {
      actorId: actor!.id,
      action: "user.create",
      entity: "user",
      entityId: newId,
    });
    return OK;
  });
}

const updateUserInput = z.object({ id, name, role, active: checkbox });

/** L'e-mail ne change pas (clé d'identité pour Entra). Un administrateur ne se retire pas lui-même. */
export async function updateUser(
  db: Kysely<DB>,
  actor: Caller,
  raw: Raw,
): Promise<AdminOutcome> {
  await requireAdmin(db, actor);
  const parsed = updateUserInput.safeParse(raw);
  if (!parsed.success) return fail("invalid");
  const u = parsed.data;
  // Garde-fou contre le verrouillage : si l'unique administrateur pouvait se rétrograder ou se
  // désactiver, plus personne ne pourrait gérer l'application.
  if (u.id === actor!.id && (u.role !== "ADMIN" || !u.active)) {
    return fail("self");
  }
  return db.transaction().execute(async (trx): Promise<AdminOutcome> => {
    if (!(await findUser(trx, u.id))) return fail("not_found");
    await updateUserRow(trx, u.id, u);
    await audit(trx, {
      actorId: actor!.id,
      action: "user.update",
      entity: "user",
      entityId: u.id,
    });
    return OK;
  });
}

// ---------- TMA ----------

export async function createTma(
  db: Kysely<DB>,
  actor: Caller,
  raw: Raw,
): Promise<AdminOutcome> {
  await requireAdmin(db, actor);
  const parsed = z.object({ name }).safeParse(raw);
  if (!parsed.success) return fail("invalid");
  const { name: tmaName } = parsed.data;
  return db.transaction().execute(async (trx): Promise<AdminOutcome> => {
    if (await tmaNameTaken(trx, tmaName)) return fail("duplicate");
    const newId = await insertTma(trx, tmaName);
    await audit(trx, {
      actorId: actor!.id,
      action: "tma.create",
      entity: "tma",
      entityId: newId,
    });
    return { ok: true, id: newId };
  });
}

export async function renameTma(
  db: Kysely<DB>,
  actor: Caller,
  raw: Raw,
): Promise<AdminOutcome> {
  await requireAdmin(db, actor);
  const parsed = z.object({ id, name }).safeParse(raw);
  if (!parsed.success) return fail("invalid");
  const { id: tmaId, name: tmaName } = parsed.data;
  return db.transaction().execute(async (trx): Promise<AdminOutcome> => {
    if (!(await findTma(trx, tmaId))) return fail("not_found");
    if (await tmaNameTaken(trx, tmaName, tmaId)) return fail("duplicate");
    await renameTmaRow(trx, tmaId, tmaName);
    await audit(trx, {
      actorId: actor!.id,
      action: "tma.rename",
      entity: "tma",
      entityId: tmaId,
    });
    return OK;
  });
}

// ---------- Affectations ----------

const createAssignmentInput = z
  .object({
    userId: id,
    tmaId: id,
    level,
    start: isoDate,
    end: optionalDate,
  })
  .refine(endAfterStart);

// ponytail: la vérification de chevauchement et l'écriture partagent une transaction, ce qui
// suffit sous SQLite (écrivain unique). Sous SQL Server, il faudra un niveau d'isolation
// SERIALIZABLE (ou un verrou) sur cette transaction : à traiter à l'étape 9 (test SQL Server).
export async function createAssignment(
  db: Kysely<DB>,
  actor: Caller,
  raw: Raw,
): Promise<AdminOutcome> {
  await requireAdmin(db, actor);
  const parsed = createAssignmentInput.safeParse(raw);
  if (!parsed.success) return fail("invalid");
  const a = parsed.data;
  return db.transaction().execute(async (trx): Promise<AdminOutcome> => {
    if (!(await findTma(trx, a.tmaId))) return fail("not_found");
    // Seule une personne active de rôle « Utilisateur » entre dans le calcul de couverture
    // (comme `listStaff`) : on refuse ici tout autre cas.
    const person = await findUser(trx, a.userId);
    if (!person?.active || person.role !== "USER") {
      return fail("not_assignable");
    }
    const spans = await listPairAssignments(trx, a.userId, a.tmaId);
    if (findOverlap(spans, a)) return fail("overlap");
    await insertAssignment(trx, a);
    await audit(trx, {
      actorId: actor!.id,
      action: "assignment.create",
      entity: "assignment",
      entityId: `${a.userId}:${a.tmaId}`,
    });
    return OK;
  });
}

const updateAssignmentInput = z
  .object({ id, level, start: isoDate, end: optionalDate })
  .refine(endAfterStart);

/** Niveau et dates seulement : changer de personne ou de TMA = supprimer puis recréer. */
export async function updateAssignment(
  db: Kysely<DB>,
  actor: Caller,
  raw: Raw,
): Promise<AdminOutcome> {
  await requireAdmin(db, actor);
  const parsed = updateAssignmentInput.safeParse(raw);
  if (!parsed.success) return fail("invalid");
  const a = parsed.data;
  return db.transaction().execute(async (trx): Promise<AdminOutcome> => {
    const current = await findAssignment(trx, a.id);
    if (!current) return fail("not_found");
    const spans = await listPairAssignments(trx, current.userId, current.tmaId);
    if (findOverlap(spans, a, a.id)) return fail("overlap");
    await updateAssignmentRow(trx, a.id, a);
    await audit(trx, {
      actorId: actor!.id,
      action: "assignment.update",
      entity: "assignment",
      entityId: a.id,
    });
    return OK;
  });
}

export async function deleteAssignment(
  db: Kysely<DB>,
  actor: Caller,
  raw: Raw,
): Promise<AdminOutcome> {
  await requireAdmin(db, actor);
  const parsed = z.object({ id }).safeParse(raw);
  if (!parsed.success) return fail("invalid");
  return db.transaction().execute(async (trx): Promise<AdminOutcome> => {
    if (!(await findAssignment(trx, parsed.data.id))) return fail("not_found");
    await deleteAssignmentRow(trx, parsed.data.id);
    await audit(trx, {
      actorId: actor!.id,
      action: "assignment.delete",
      entity: "assignment",
      entityId: parsed.data.id,
    });
    return OK;
  });
}

// ---------- Fermetures ----------

const closuresInput = z
  .object({ tmaId: id, from: isoDate, to: isoDate })
  .refine((d) => d.from <= d.to && daysBetween(d.from, d.to) <= 366);

/**
 * Ferme la TMA du `from` au `to` (week-ends ignorés). Les jours déjà fermés sont laissés tels
 * quels ; s'il n'y a rien de nouveau à fermer, la demande est refusée (« duplicate »).
 */
export async function addClosures(
  db: Kysely<DB>,
  actor: Caller,
  raw: Raw,
): Promise<AdminOutcome> {
  await requireAdmin(db, actor);
  const parsed = closuresInput.safeParse(raw);
  if (!parsed.success) return fail("invalid");
  const { tmaId, from, to } = parsed.data;
  const days: string[] = [];
  for (let d = from; d <= to; d = addDays(d, 1)) {
    if (!isWeekend(d)) days.push(d);
  }
  if (days.length === 0) return fail("invalid");
  return db.transaction().execute(async (trx): Promise<AdminOutcome> => {
    if (!(await findTma(trx, tmaId))) return fail("not_found");
    const already = await closureDates(trx, tmaId, from, to);
    const fresh = days.filter((d) => !already.has(d));
    if (fresh.length === 0) return fail("duplicate");
    await insertClosures(trx, tmaId, fresh);
    await audit(trx, {
      actorId: actor!.id,
      action: "closure.create",
      entity: "tma",
      entityId: tmaId,
    });
    return OK;
  });
}

export async function deleteClosure(
  db: Kysely<DB>,
  actor: Caller,
  raw: Raw,
): Promise<AdminOutcome> {
  await requireAdmin(db, actor);
  const parsed = z.object({ id }).safeParse(raw);
  if (!parsed.success) return fail("invalid");
  return db.transaction().execute(async (trx): Promise<AdminOutcome> => {
    if (!(await findClosure(trx, parsed.data.id))) return fail("not_found");
    await deleteClosureRow(trx, parsed.data.id);
    await audit(trx, {
      actorId: actor!.id,
      action: "closure.delete",
      entity: "closure",
      entityId: parsed.data.id,
    });
    return OK;
  });
}

// ---------- Jours fériés ----------

export async function addHoliday(
  db: Kysely<DB>,
  actor: Caller,
  raw: Raw,
): Promise<AdminOutcome> {
  await requireAdmin(db, actor);
  const parsed = z.object({ date: isoDate, label: name }).safeParse(raw);
  if (!parsed.success) return fail("invalid");
  const { date, label } = parsed.data;
  return db.transaction().execute(async (trx): Promise<AdminOutcome> => {
    if (await holidayExists(trx, date)) return fail("duplicate");
    await insertHoliday(trx, date, label);
    await audit(trx, {
      actorId: actor!.id,
      action: "holiday.create",
      entity: "holiday",
      entityId: date,
    });
    return OK;
  });
}

export async function deleteHoliday(
  db: Kysely<DB>,
  actor: Caller,
  raw: Raw,
): Promise<AdminOutcome> {
  await requireAdmin(db, actor);
  const parsed = z.object({ date: isoDate }).safeParse(raw);
  if (!parsed.success) return fail("invalid");
  const { date } = parsed.data;
  return db.transaction().execute(async (trx): Promise<AdminOutcome> => {
    if (!(await holidayExists(trx, date))) return fail("not_found");
    await deleteHolidayRow(trx, date);
    await audit(trx, {
      actorId: actor!.id,
      action: "holiday.delete",
      entity: "holiday",
      entityId: date,
    });
    return OK;
  });
}
