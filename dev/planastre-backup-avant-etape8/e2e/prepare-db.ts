// Recrée la base de test : supprime l'ancienne, migre, remplit de données fictives.
import { rmSync } from "node:fs";
import { createDb, migrateToLatest } from "../src/db/index.ts";
import { seed } from "../src/db/seed.ts";

const path = process.env.DATABASE_PATH;
if (!path || !path.includes("e2e")) {
  throw new Error("DATABASE_PATH doit désigner la base e2e (garde-fou).");
}
for (const suffix of ["", "-wal", "-shm", "-journal"]) {
  rmSync(path + suffix, { force: true });
}
const db = createDb(path);
await migrateToLatest(db);
await seed(db);
await db.destroy();
console.log("Base e2e prête.");
