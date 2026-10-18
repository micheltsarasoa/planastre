# Poste de développement

Prérequis : Node ≥ 22.18 < 25 (24 LTS visé), pnpm 10.

1. `pnpm install`
2. Créer **`.env.local`** à la racine (jamais livré, ignoré par `.gitignore`) :

   ```
   AUTH_MODE=dev
   SESSION_SECRET=<32 caractères aléatoires minimum>
   ```

   Générer le secret : `node -e "console.log(require('node:crypto').randomBytes(32).toString('hex'))"`

3. `pnpm db:seed` (crée `data/planastre.db` avec des données fictives ; refuse une base non vide)
4. `pnpm dev` puis ouvrir http://127.0.0.1:3000

Variables : `AUTH_MODE` (obligatoire, seule valeur : `dev`), `SESSION_SECRET` (obligatoire, ≥ 32 caractères), `DATABASE_PATH` (défaut `data/planastre.db`).
Sans elles, l'application **refuse de démarrer** (`src/instrumentation.ts`).

`pnpm dev` et `pnpm start` écoutent sur `127.0.0.1` uniquement ; le faux login refuse tout autre nom d'hôte.
