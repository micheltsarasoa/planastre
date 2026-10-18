import type { Kysely } from "kysely";
import type { Snapshot } from "../coverage/coverage.ts";
import { horizonDays } from "../horizon/view.ts";
import type { IsoDate } from "../lib/dates.ts";
import type { DB } from "./schema.ts";
import { loadSnapshot } from "./snapshot.ts";

/** Jours ouvrables des 90 jours à venir + le snapshot qui les couvre (une requête par table). */
export async function loadHorizon(
  db: Kysely<DB>,
  today: IsoDate,
): Promise<{ days: IsoDate[]; snapshot: Snapshot }> {
  const days = horizonDays(today);
  return { days, snapshot: await loadSnapshot(db, days[0]!, days.at(-1)!) };
}
