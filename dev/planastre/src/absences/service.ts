// RÃ¨gles d'Ã©criture des absences, sans dÃ©pendance Ã  Next (testÃ©es sur base en mÃ©moire).
// Ordre imposÃ© (CLAUDE.md, rÃ¨gle 4) : droits (refus par dÃ©faut) â†’ zod â†’ requÃªtes paramÃ©trÃ©es â†’ audit.
import type { Kysely } from "kysely";
import { z } from "zod";
import { authorizeActor } from "../auth/guard.ts";
import type { Actor } from "../auth/rights.ts";
import {
  deleteAbsence,
  existingSlots,
  findAbsenceOwner,
  insertAbsences,
} from "../db/absences.ts";
import { audit } from "../db/audit.ts";
import type { DB, Period } from "../db/schema.ts";
import { findUser } from "../db/users.ts";
import { addDays, daysBetween, isIsoDate, isWeekend } from "../lib/dates.ts";
import { ABSENCE_TYPES, MOMENTS } from "./labels.ts";

export type Outcome =
  | { ok: true; count: number }
  | { ok: false; error: "invalid" | "conflict" | "unknown_user" | "not_found" };

const id = z.coerce.number().int().positive();
const isoDate = z.string().refine(isIsoDate);

const declareInput = z
  .object({
    userId: id,
    from: isoDate,
    to: isoDate,
    moment: z.enum(MOMENTS),
    type: z.enum(ABSENCE_TYPES),
    comment: z
      .string()
      .trim()
      .max(100)
      .optional()
      .transform((c) => c || null),
  })
  .refine(
    // Dates dÃ©jÃ  valides ici : daysBetween lÃ¨ve sur une date inexistante.
    (d) =>
      isIsoDate(d.from) &&
      isIsoDate(d.to) &&
      d.from <= d.to &&
      daysBetween(d.from, d.to) <= 365,
  );

type Raw = Record<string, unknown>;
type Caller = (Actor & { id: number }) | null;

/**
 * DÃ©clare une absence du `from` au `to` (week-ends ignorÃ©s). Tout ou rien : si une demi-journÃ©e
 * est dÃ©jÃ  dÃ©clarÃ©e, rien n'est Ã©crit. Le propriÃ©taire visÃ© vient du formulaire, donc il est
 * autorisÃ© tel quel : un utilisateur ne peut viser que lui-mÃªme.
 */
export async function declareAbsence(
  db: Kysely<DB>,
  actor: Caller,
  raw: Raw,
): Promise<Outcome> {
  const owner = id.safeParse(raw.userId);
  await authorizeActor(
    db,
    actor,
    "absence:write",
    owner.success ? owner.data : undefined,
  );

  const parsed = declareInput.safeParse(raw);
  if (!parsed.success) return { ok: false, error: "invalid" };
  const { userId, from, to, moment, type, comment } = parsed.data;

  const target = await findUser(db, userId);
  if (!target?.active) return { ok: false, error: "unknown_user" };

  const periods: Period[] =
    moment === "FULL" ? ["MORNING", "AFTERNOON"] : [moment];
  const slots: { date: string; period: Period }[] = [];
  for (let d = from; d <= to; d = addDays(d, 1)) {
    if (isWeekend(d)) continue;
    for (const period of periods) slots.push({ date: d, period });
  }
  if (slots.length === 0) return { ok: false, error: "invalid" };

  return db.transaction().execute(async (trx): Promise<Outcome> => {
    const taken = await existingSlots(trx, userId, from, to);
    if (slots.some((s) => taken.has(`${s.date}|${s.period}`))) {
      return { ok: false, error: "conflict" };
    }
    await insertAbsences(trx, userId, slots, type, comment);
    // Sans `returning` (non portable) : on journalise la personne concernÃ©e, jamais le motif.
    await audit(trx, {
      actorId: actor!.id,
      action: "absence.create",
      entity: "user",
      entityId: userId,
    });
    return { ok: true, count: slots.length };
  });
}

/** Supprime une demi-journÃ©e d'absence. Le propriÃ©taire est relu en base, jamais lu dans le formulaire. */
export async function removeAbsence(
  db: Kysely<DB>,
  actor: Caller,
  raw: Raw,
): Promise<Outcome> {
  const parsedId = id.safeParse(raw.id);
  const ownerId = parsedId.success
    ? await findAbsenceOwner(db, parsedId.data)
    : null;
  // Absence inconnue ou id invalide : pas de propriÃ©taire, donc un utilisateur est refusÃ©.
  await authorizeActor(db, actor, "absence:write", ownerId ?? undefined);
  if (!parsedId.success || ownerId === null) {
    return { ok: false, error: parsedId.success ? "not_found" : "invalid" };
  }
  await db.transaction().execute(async (trx) => {
    await deleteAbsence(trx, parsedId.data);
    await audit(trx, {
      actorId: actor!.id,
      action: "absence.delete",
      entity: "absence",
      entityId: parsedId.data,
    });
  });
  return { ok: true, count: 1 };
}
