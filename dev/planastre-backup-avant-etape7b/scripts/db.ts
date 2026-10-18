// Usage : node scripts/db.ts migrate | seed [--monday=YYYY-MM-DD]
import { createDb, migrateToLatest } from "../src/db/index.ts";
import { seed } from "../src/db/seed.ts";

const [command, ...args] = process.argv.slice(2);
const db = createDb(process.env.DATABASE_PATH ?? "data/planastre.db");

try {
  if (command === "migrate") {
    await migrateToLatest(db);
    console.log("Migrations appliquées.");
  } else if (command === "seed") {
    await migrateToLatest(db);
    const monday = args
      .find((a) => a.startsWith("--monday="))
      ?.slice("--monday=".length);
    await seed(db, { monday });
    console.log("Données fictives créées.");
  } else {
    console.error(
      "Usage : node scripts/db.ts migrate | seed [--monday=YYYY-MM-DD]",
    );
    process.exitCode = 1;
  }
} finally {
  await db.destroy();
}
