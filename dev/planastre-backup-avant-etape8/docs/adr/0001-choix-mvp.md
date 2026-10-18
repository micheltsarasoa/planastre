# ADR 0001 : choix techniques du MVP

Date : 2026-10-15. Statut : accepté. Détail des décisions : `PLAN.md` §1.

## Contexte

Remplacer Planastre PHP/MySQL par un outil interne Next.js, en MVP. Cadre : `METHODOLOGIE_developpement_maison_securise.md`.

## Décisions

- **Next.js 16.3.8, épinglée** : la 16.4.1 datait d'un jour. Délai de 14 jours appliqué (méthodologie §9) via `minimumReleaseAge` de pnpm.
- **pnpm** (la méthodologie cite `npm ci`) : même garantie, installation figée par `pnpm-lock.yaml`.
- **Node 24 LTS visé** (`.node-version`, `engines` `>=22 <25`). better-sqlite3 est un module natif, compilé à l'installation sous Windows. **Dette** : le poste de développement tourne en Node 25.2.1 (ligne impaire, hors support) et better-sqlite3 s'y est compilé depuis les sources (outils de build MSVC requis). À passer sur Node 24 LTS (binaire précompilé) avant de prendre un poste de l'IT comme référence.
- **Kysely + better-sqlite3** : requêtes typées et paramétrées ; dialecte MSSQL (tedious + tarn) vérifié dans la documentation. Ne masque pas toutes les différences SQLite / SQL Server (voir `CLAUDE.md` règle 6). Test d'intégration sur SQL Server (Docker) à l'étape 9.
- **Pas de migrations « down »** en MVP. **Dette** : obligatoires avant la production, avec de vraies données.
- **Pas de Git pour l'instant** (choix du propriétaire). **Dette** : Git, protection de branche et relecture humaine avant la réception IT (G4).
- **Faux login de dev** au lieu du SSO Entra : cookie signé (HMAC-SHA256, 8 h) qui ne porte que l'identifiant ; rôle et état actif relus en base à chaque requête (désactiver un compte coupe sa session). **Dette** : SSO avant la production ; cookie sans `secure` (http local) ; pas de révocation d'une session avant son expiration, hors désactivation du compte ; `SESSION_SECRET` dans `.env.local`, pas de rotation.
- **Style inspiré de Plane (AGPL-3.0)** : principes seulement, valeurs propres, aucun fichier, logo ni nom copié.
- **Jetons de couleur en `light-dark()`** (`src/app/globals.css`) : une seule définition par jeton, `color-scheme` choisit le thème (système par défaut, forcé par `data-theme` lu dans un cookie côté serveur : pas de script, pas de flash). Le build (Lightning CSS) réécrit `light-dark()` en variante de compatibilité, vérifiée dans le CSS produit. Le test `src/ui/contrast.test.ts` lit ce fichier et contrôle le contraste AA de chaque paire, dans les deux thèmes ; un jeton sans paire fait échouer le test.
- **shadcn/ui sur Base UI, Button seulement** (accord du propriétaire, étape 5) : 5 paquets ajoutés (`@base-ui/react`, `class-variance-authority`, `clsx`, `tailwind-merge`, `lucide-react`), versions figées par `pnpm-lock.yaml` et délai de 14 jours respecté. Les autres composants arrivent quand une page en a besoin. Pas de variante rouge : le rouge est réservé à « aucune personne ».
- **Formulaires : composants shadcn** (demande du propriétaire, étape 6) : `calendar` + `popover` (sélecteur de période), `combobox` (listes avec recherche), `input`. Paquet ajouté : `react-day-picker` (v10, qui embarque `date-fns`). Les dates du calendrier sont des dates locales à midi, converties en `YYYY-MM-DD` par `isoToLocalNoon`/`localToIso` (règle 3) ; un clic sur une période complète en démarre une nouvelle (`nextRange`). Le formulaire reste un formulaire serveur : les champs cachés gardent les mêmes noms et la Server Action revalide tout.
- **Tests de bout en bout : Playwright + axe sur Edge** (étape 6), dans `pnpm verify` après le build. Base jetable `data/e2e.db` recréée à chaque lancement, un seul worker. Ils vérifient en plus de l'interface la **base** (aucune ligne écrite, ligne `authz.denied`) et le **HTML brut** (aucun motif dans la page d'un visiteur).
- **CSP avec `'unsafe-inline'`** pour les scripts et styles de Next. **Dette** : CSP à nonce via `proxy.ts` avant la production.

## Conséquences

Le MVP est démontrable sans l'IT. Les dettes ci-dessus sont bloquantes pour la production et listées dans `docs/backlog.md`.
