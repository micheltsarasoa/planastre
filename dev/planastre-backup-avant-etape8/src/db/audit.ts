import type { Kysely } from "kysely";
import type { DB } from "./schema.ts";

// Journal d'audit : qui, quoi, sur quelle ligne. La forme de l'argument interdit par
// construction d'y mettre un type, un motif ou un commentaire d'absence (CLAUDE.md, règle 4).
export interface AuditEvent {
  actorId: number | null;
  action: string; // ex. « login », « authz.denied », « absence.create »
  entity: string;
  entityId?: number | string | null;
}

export async function audit(db: Kysely<DB>, e: AuditEvent): Promise<void> {
  await db
    .insertInto("audit_log")
    .values({
      at: new Date().toISOString(),
      actor_user_id: e.actorId,
      action: e.action,
      entity: e.entity,
      entity_id: e.entityId == null ? null : String(e.entityId),
    })
    .execute();
}
