import { authConfig } from "./auth/config.ts";

try {
  authConfig();
} catch (e) {
  console.error(`Démarrage refusé : ${e instanceof Error ? e.message : e}`);
  process.exit(1);
}
