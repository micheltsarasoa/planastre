# CLAUDE.md

@AGENTS.md

**Le `CLAUDE.md` parent (`../../CLAUDE.md`) décrit seulement le PHP legacy.** Ses règles d'encodage ISO-8859-1, d'annotations inline (initiales + date), de `version.php` et « pas de build system » ne s'appliquent pas ici : UTF-8, ADR, `CHANGELOG.md`, `pnpm verify`.

Planastre : remplaçant Next.js du PHP `../../planastre1.0` (lecture seule). MVP, pas production. Planning des absences (demi-journées) et **couverture des TMA** : pour chaque TMA et chaque demi-journée, qui est disponible, dans l'ordre des niveaux.

Cadre (à lire au besoin, ne pas tout relire) : `../../METHODOLOGIE_developpement_maison_securise.md`, `../../RAPPORT_comparatif_remplacement_planastre.md`, `PLAN.md` (décisions Q1-Q16, V1-V8, étapes 1-10), maquettes : https://claude.ai/artifact/47GfZvcASNjNEhKeFmK3Ju

## Stack

Next 16 (App Router) · React 19 · TypeScript strict · Tailwind 4 · shadcn/ui sur Base UI · Kysely + better-sqlite3 (SQL Server plus tard) · zod · Vitest · Playwright + axe (étape 6). pnpm, Node 24 LTS visé (≥22 <25 ; le poste actuel est en Node 25, voir ADR 0001). Une seule app, pas de monorepo.

Aucune dépendance hors de cette liste sans demande préalable. `minimumReleaseAge` (14 jours) est réglé dans `pnpm-workspace.yaml` : ne pas le contourner.

## Commandes

| Tâche        | Commande                                                                                                                    |
| ------------ | --------------------------------------------------------------------------------------------------------------------------- |
| Installer    | `pnpm install`                                                                                                              |
| Dev          | `pnpm dev`                                                                                                                  |
| **Gates**    | `pnpm verify` (typecheck + lint + format:check + test + build + e2e)                                                        |
| E2E seul     | `pnpm e2e` (Playwright + axe sur Edge ; demande `pnpm build` avant ; base jetable `data/e2e.db`)                            |
| Formater     | `pnpm format`                                                                                                               |
| Un seul test | `pnpm vitest run <fichier>`                                                                                                 |
| Base de démo | `pnpm db:seed` (données fictives, refuse une base non vide), `pnpm db:migrate`; réglages `.env.local` : `docs/dev-setup.md` |

Windows : `pnpm`/`node` sous bash cassent parfois ; utiliser PowerShell. Pas de Git dans ce dossier (choix du propriétaire, Q7) : avant une étape risquée, copier le dossier ailleurs. Git devient obligatoire avant la réception IT.

**Fait = `pnpm verify` vert.** Rapporter les échecs, jamais coller de logs entiers : erreurs seulement. Ne jamais affirmer « fait » sans sortie de commande.

## Ponytail (actif, niveau full)

Le plus simple qui marche. Échelle : ce besoin existe-t-il ? déjà dans le code ? stdlib ? fonction native (HTML, CSS, contrainte SQL) ? dépendance déjà installée ? une ligne ? sinon le minimum de code. Pas d'abstraction avant un 2ᵉ usage réel. Simplification volontaire = commentaire `// ponytail: …` avec son plafond et la suite. **Jamais simplifier** : validation aux frontières, droits, sécurité, accessibilité de base, tests du calcul de couverture.

## Règles non négociables

1. **Une seule fonction de couverture** `couverture(snapshot, jour, période, tma)`, pure, qui reçoit les données déjà chargées (une requête par période, pas par appel). Résultat : `{ouvre:false, raison:'weekend'|'ferie'|'fermeture'}` ou `{ouvre:true, disponibles:[…triés par niveau puis nom]}`. Astreintes, Alertes, Planning et la vue Frise l'appellent toutes. Interdit de recalculer la couverture ailleurs.
2. Absence = 1 ligne par (personne, date, MATIN|APRES_MIDI), UNIQUE sur ce triplet. « Journée » = 2 lignes. Toute absence retire la personne (pas de validation en MVP). Mission interne/externe et Temps partiel = indisponible. Horizon 90 jours glissants, lundi-vendredi hors fériés et hors fermetures de la TMA. Utilisateur désactivé exclu. Une affectation (personne → TMA, niveau) a une date de début et une date de fin optionnelle, bornes incluses : seule l'affectation en vigueur ce jour-là compte. Une TMA ouverte sans personne = trou. Une seule personne disponible = « à surveiller » (ambre), affiché dès le MVP. Détail et cas : `docs/regles-test.md` (validé).
3. Dates `YYYY-MM-DD` en texte, calculées en **Europe/Paris**, jamais `new Date("YYYY-MM-DD")` (lu en UTC).
4. Chaque action = Server Action, qui délègue à un service : `authorizeActor()` (refus par défaut, côté serveur, refus journalisé) → `zod.parse` → requête paramétrée Kysely → ligne `audit_log` (identifiant + action seulement, **jamais type ni motif d'absence**). Droits : visiteur lit ; utilisateur saisit **ses** absences ; admin gère tout.
5. Le motif d'absence est masqué **dans la couche d'accès aux données** (objet de sortie), pas à l'affichage : intéressé + admin le voient, les autres lisent « Absent ». Jamais de motif dans les journaux.
6. Accès base : un seul module. Interdits en code métier : SQL concaténé, `sql` brut, `onConflict`, `offset`/`fetch`, `returning` (non portables SQLite ↔ SQL Server). Migrations via le schema builder, sans « down » en MVP (dette notée dans l'ADR). Clé d'identité : `id` interne + `external_id`/email pour Entra, jamais le nom.
7. Connexion MVP = faux login de dev, actif seulement avec `AUTH_MODE=dev`, écoute `127.0.0.1`, bannière visible, cookie signé httpOnly SameSite=Lax. Sans `AUTH_MODE=dev` et `SESSION_SECRET` (≥ 32 car.), l'app s'arrête au démarrage (`src/instrumentation-node.ts`). SSO Entra avant toute production. Réglages et installation : `docs/dev-setup.md`. Fichiers `.env*` : l'agent ne peut pas les écrire, c'est le propriétaire qui les crée.
   - Écriture d’absences : `src/absences/service.ts` (sans Next, testé sur base en mémoire) applique droits → zod → transaction → audit ; `actions.ts` n’est que la colle. Le masquage du motif est dans `src/db/absences.ts` (`listAbsences`).
   - Droits : `src/auth/rights.ts` (`can()`, pure, matrice testée) est la seule source ; `authorizeActor(db, acteur, action, ownerId?)` (`src/auth/guard.ts`) en tête de tout service d’écriture, `requireUser()` dans toute page protégée (un layout ne suffit pas : il ne se rejoue pas à chaque navigation).
   - `ownerId` : jamais lu dans le formulaire. Pour modifier ou supprimer, le relire sur la ligne en base (`absences.user_id`) ; si la modification change le propriétaire, autoriser l'ancien **et** le nouveau. Fait (étape 6) : « Alice poste l'identifiant de Bob → refus, aucune ligne, `authz.denied` journalisé » dans `src/absences/service.test.ts` et `e2e/planning.spec.ts`. Tout nouveau service d’écriture reçoit le même test.
8. Aucune vraie donnée (seed fictif : Alice, Bob, « Client A »). UTF-8 partout ; un test vérifie que « Congés » survit à l'aller-retour base. `.env` et `.db` jamais livrés.
9. Alerte = couleur **+ icône + texte/chiffre**, jamais la couleur seule. Cibles ≥ 24×24 px (44 px sur mobile). Contraste AA dans les deux thèmes (test unitaire sur les paires de jetons). Messages d'erreur sobres.
10. Tout bug corrigé reçoit un test qui l'aurait attrapé.

## Interface

- Direction retenue : vue **A** (grille avec ligne « Personnes disponibles » par TMA) par défaut, vue **C** (frise) en 2ᵉ onglet du Planning, liste sur mobile. Maquettes dans le lien ci-dessus.
- Style inspiré de Plane (contrôles 28 px sur grille 4 px, bordures fines, ombres douces) mais **valeurs propres à Planastre** : Plane est AGPL-3.0, ne copier ni fichier, ni logo, ni nom. dembrandt ne sert qu'à inspecter, jamais en dépendance.
- Thème clair + sombre selon le système, bouton pour forcer. Rouge réservé à « aucune personne ».
- Interface en français ; code, identifiants et colonnes en anglais ; mots métier (TMA, astreinte) listés dans `docs/glossaire.md`.
- `components/ui/*` = primitives shadcn quasi par défaut (installés : `button`, `input`, `popover`, `calendar`, `combobox` ; `components.json` en place, ajouter les autres au besoin) ; la marque vit dans les jetons CSS et la couche applicative.
- Couleurs : uniquement via les jetons de `src/app/globals.css` (classes `bg-page`, `text-muted`, `bg-gap-bg`…), jamais de couleur Tailwind brute ni de `#hex` dans un composant. Nouveau jeton = nouvelle paire dans `src/ui/contrast.test.ts` (sinon le test échoue). Format imposé dans le CSS : `--nom: light-dark(#clair, #sombre);` sur une ligne.

## Réponses (mode i-have-adhd)

Actif en permanence (désactiver seulement sur « stop adhd mode »). Première ligne = prochaine action. Étapes numérotées. Restater l'état à chaque tour (« étape N sur 10 »). Estimations en durées concrètes. Une prochaine action < 2 min à la fin. Pas de préambule ni de conclusion polie. Listes ≤ 5 éléments. Erreurs : cause + correction, ton neutre.

Fin de tâche : **fait (1-3 lignes) · `pnpm verify` ✅/❌ · prochaine action.**

## Ressources et agents

- Travail en ligne par défaut. Sous-agents seulement : recherche large (`Explore`), tâche mécanique indépendante avec brief complet. Opus seulement pour valider un plan/une architecture, à la demande du propriétaire.
- Pas de sous-agent pour un travail de moins de ~5 appels d'outil ni pour une boucle TDD.
- Tout flux multi-agents probablement > 200k tokens : demander d'abord en ≤ 8 lignes (nécessité, coût, option moins chère, décision éclairée). Sans réponse : option en ligne.
- Si le contexte devient long : dire « Lance /compact » ou « Lance /clear ».
- Relecture après une étape : agent sur fichiers nommés (pas `/code-review`, qui demande un diff Git).
- Décisions hors plan ou changement de périmètre : demander ; toute demande hors §1/§6 du plan va dans `docs/backlog.md`.

## Conventions

SemVer en `0.x` pour le MVP ; journal `CHANGELOG.md` (Keep a Changelog) à partir de la première version démontrable. L'historique des décisions vit dans les ADR (`docs/adr/`), pas dans des commentaires inline.
