// Garde de droits sans dépendance à Next : testable avec une base en mémoire.
// Les services d’écriture (src/absences/service.ts) reçoivent l’acteur déjà lu depuis la session.
import type { Kysely } from "kysely";
import { audit } from "../db/audit.ts";
import type { DB } from "../db/schema.ts";
import { can, type Action, type Actor } from "./rights.ts";

export class ForbiddenError extends Error {
  constructor() {
    super("Accès refusé.");
  }
}

/** Refus par défaut : sans droit, journalise `authz.denied` puis lève ForbiddenError. */
export async function authorizeActor(
  db: Kysely<DB>,
  actor: (Actor & { id: number }) | null,
  action: Action,
  ownerId?: number,
): Promise<void> {
  if (actor && can(actor, action, ownerId)) return;
  await audit(db, {
    actorId: actor?.id ?? null,
    action: "authz.denied",
    entity: action,
    entityId: ownerId ?? null,
  });
  throw new ForbiddenError();
}
