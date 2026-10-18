import { defineConfig } from "@playwright/test";
import { E2E_DB, PORT } from "./e2e/constants.ts";

// Base jetable (e2e/constants.ts) : recréée et remplie de données fictives à chaque lancement.

export default defineConfig({
  testDir: "e2e",
  // Les scénarios partagent une même base : un seul worker, dans l'ordre.
  workers: 1,
  fullyParallel: false,
  forbidOnly: !!process.env.CI,
  reporter: [["list"]],
  use: {
    baseURL: `http://127.0.0.1:${PORT}`,
    // ponytail: Edge est déjà sur le poste Windows (pas de téléchargement de navigateur).
    // En CI Linux : retirer `channel` et lancer `playwright install chromium`.
    channel: "msedge",
    locale: "fr-FR",
    timezoneId: "Europe/Paris",
    trace: "retain-on-failure",
  },
  // Demande `pnpm build` préalable (fait par `pnpm verify`).
  webServer: {
    command: `node e2e/prepare-db.ts && pnpm start -p ${PORT}`,
    url: `http://127.0.0.1:${PORT}/login`,
    reuseExistingServer: false,
    timeout: 120_000,
    env: {
      AUTH_MODE: "dev",
      SESSION_SECRET: "e2e-only-secret-not-used-anywhere-else-0123456789",
      DATABASE_PATH: E2E_DB,
    },
  },
});
