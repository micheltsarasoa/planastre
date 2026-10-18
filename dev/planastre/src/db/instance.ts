import type { Kysely } from "kysely";
import { createDb } from "./index.ts";
import type { DB } from "./schema.ts";

// Une seule connexion par processus, conservée entre les rechargements à chaud de `next dev`.
const g = globalThis as { __planastreDb?: Kysely<DB> };

export function getDb(): Kysely<DB> {
  return (g.__planastreDb ??= createDb(
    process.env.DATABASE_PATH ?? "data/planastre.db",
  ));
}
