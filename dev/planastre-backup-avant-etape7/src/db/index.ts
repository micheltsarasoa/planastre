import { mkdirSync } from "node:fs";
import { dirname } from "node:path";
import Database from "better-sqlite3";
import { Kysely, SqliteDialect } from "kysely";
import { Migrator, type Migration } from "kysely/migration";
import * as init from "./migrations/001-init.ts";
import type { DB } from "./schema.ts";

// Seul module qui connaît le moteur de base. Passer à SQL Server = changer createDb().
const migrations: Record<string, Migration> = {
  "001-init": init,
};

export function createDb(path: string): Kysely<DB> {
  if (path !== ":memory:") mkdirSync(dirname(path), { recursive: true });
  const sqlite = new Database(path);
  sqlite.pragma("foreign_keys = ON");
  if (path !== ":memory:") sqlite.pragma("journal_mode = WAL");
  return new Kysely<DB>({ dialect: new SqliteDialect({ database: sqlite }) });
}

export async function migrateToLatest(db: Kysely<DB>): Promise<void> {
  const migrator = new Migrator({
    db,
    provider: { getMigrations: async () => migrations },
  });
  const { error } = await migrator.migrateToLatest();
  if (error) throw error;
}
