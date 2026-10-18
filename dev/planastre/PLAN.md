# Plan MVP — Planastre (Next.js + SQLite) — v2

Statut : **décisions prises (grilling Q1-Q16), en attente de ta confirmation**. Relu par Opus (go avec changements, intégrés ci-dessous).
Remplace `planastre1.0` (PHP). Cadre : `METHODOLOGIE_developpement_maison_securise.md` + `RAPPORT_comparatif…` (option B).
Philosophie : **ponytail** (le plus simple qui marche), sauf validation serveur, droits, sécurité, accessibilité de base, tests du calcul.

## 1. Décisions prises

| #     | Sujet                 | Décision                                                                                                                                                                                                                                                                                              |
| ----- | --------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Q1    | Connexion             | Faux login de dev, seulement si `AUTH_MODE=dev`, écoute `127.0.0.1`, bannière visible, cookie de session signé httpOnly SameSite=Lax. SSO Entra avant la production.                                                                                                                                  |
| Q2    | Périmètre             | **Cœur seul**. Attributions et responsables de TMA : 2ᵉ tranche.                                                                                                                                                                                                                                      |
| Q3    | Motif d'absence       | Vu par l'intéressé + admin. Les autres voient « Absent ». Masquage dans la **couche d'accès aux données**, jamais à l'affichage.                                                                                                                                                                      |
| Q4    | Accès base            | **Kysely** + `better-sqlite3`. Migrations via le schema builder. Pas de `onConflict`, `offset`, ni `sql` brut hors du module d'accès. Test sur SQL Server (Docker) avant la fin du MVP.                                                                                                               |
| Q5    | Données               | Fictives uniquement (Alice, Bob, « Client A »).                                                                                                                                                                                                                                                       |
| Q6    | Calcul                | Toute absence retire la personne (plus de validation, voir Q12). Mission interne/externe et Temps partiel = indisponible. Horizon 90 jours glissants. Lundi-vendredi hors fériés et hors fermetures de la TMA.                                                                                        |
| Q7    | Git                   | **Pas de Git pour l'instant.** Écart assumé avec la méthodologie (historique et retour arrière absents) ; à corriger avant la réception IT (G4). Relecture par agent sur fichiers nommés, pas `/code-review`.                                                                                         |
| Q8    | Cas limites           | UNIQUE (personne, date, période) ; dates en Europe/Paris ; même niveau → ordre alphabétique ; utilisateur désactivé exclu ; bandeau si fériés de l'année suivante absents.                                                                                                                            |
| Q9    | Maquettes             | Croquis des plannings (grille desktop + liste mobile) validés par toi **avant** de coder l'écran.                                                                                                                                                                                                     |
| Q10   | Migrations            | Pas de « down » en MVP. Dette notée en ADR, obligatoire avant production.                                                                                                                                                                                                                             |
| Q11   | Visibilité            | Tout le monde voit Équipe + Domaine (motifs masqués selon Q3).                                                                                                                                                                                                                                        |
| Q12   | Validation            | **Retirée du MVP** (pas de colonne « validée »).                                                                                                                                                                                                                                                      |
| Q13   | Interface             | Tailwind 4 + shadcn/ui sur Base UI dès le départ. Composants ajoutés au besoin.                                                                                                                                                                                                                       |
| Q14   | Langue                | Code en anglais ; mots métier (TMA, astreinte) gardés et listés dans `docs/glossaire.md` ; interface en français.                                                                                                                                                                                     |
| Q15   | Droits d'écriture     | Visiteur lit. Utilisateur saisit **ses** absences. Admin gère tout (utilisateurs, TMA, affectations, fermetures, fériés).                                                                                                                                                                             |
| Q17   | Cas validés (étape 3) | Validés le 2026-10-15, voir `docs/regles-test.md` : TMA sans personne = trou ; la case ambre « une seule personne » est **affichée dès le MVP** (sortie du backlog) ; **affectation avec date de début et date de fin optionnelle**, bornes incluses.                                                 |
| Q16   | Validation métier     | Toi, sur une page de ~15 cas concrets, après l'étape 3.                                                                                                                                                                                                                                               |
| V1    | Identité visuelle     | Inspirée de l'interface de Plane, **valeurs propres à Planastre** (Plane est sous AGPL-3.0 : on reprend les principes, aucun fichier, logo ni nom). Pas de charte SPC. Outils d'extraction (dembrandt) : usage ponctuel, jamais une dépendance.                                                       |
| V2    | Accueil               | Les trous de couverture à venir, visibles en 2 secondes.                                                                                                                                                                                                                                              |
| V3    | Appareils             | Ordinateur + téléphone (vue liste sur mobile). Pas d'écran mural ni d'export PDF dans le MVP.                                                                                                                                                                                                         |
| V4-V7 | Direction             | Maquettes : `https://claude.ai/artifact/47GfZvcASNjNEhKeFmK3Ju`. **A (grille de couverture) par défaut ; C (frise de couverture) en 2ᵉ vue sur la page Planning**. B (accueil en cartes de trous) : non retenu, mais sa carte « Pourquoi cette alerte ? » est gardée comme idée pour la page Alertes. |
| V8    | Thème                 | Clair + sombre, suit le réglage du système, bouton pour forcer. Jetons définis dans les deux thèmes, contraste AA testé par un test unitaire.                                                                                                                                                         |

## 2. Stack

Next.js 16 App Router · React 19 · TypeScript strict · Tailwind 4 · shadcn/ui (Base UI) · Kysely + better-sqlite3 · zod · Vitest · Playwright + axe · ESLint/Prettier · pnpm (noté en ADR, la méthodologie cite `npm ci`) · version de Node figée (module natif sous Windows). Une seule app, pas de monorepo. Toute dépendance hors de cette liste : demande préalable.

## 3. Règles de conception

1. **Une seule fonction de calcul** : `couverture(snapshot, jour, période, tma)`. Les données de la période sont chargées **une fois** (snapshot), le calcul est pur et en mémoire. Résultat typé : `{ouvre:false, raison:'weekend'|'ferie'|'fermeture'}` ou `{ouvre:true, disponibles:[…triés par niveau]}`. Astreintes et Alertes l'appellent toutes les deux (fini les contradictions). Prépare « Pourquoi cette alerte ? ».
2. Absence = 1 ligne par (personne, date, MATIN|APRES_MIDI). « Journée » = 2 lignes.
3. Chaque action = Server Action : `authorize()` (refus par défaut) → `zod.parse` → requête paramétrée → ligne dans `audit_log` (identifiant + action seulement, **jamais le type ni le motif**).
4. Identité : clé interne `id` + champ `external_id`/email prêt pour Entra, jamais le nom comme clé.
5. Alerte = couleur + icône + texte. Cibles ≥ 24×24 px. Mobile d'abord. axe dès le premier écran.
6. En-têtes de sécurité (dont CSP) dès l'étape 1. Messages d'erreur sobres. `.db` et `.env` hors livrable.
7. Aucune vraie donnée. UTF-8 partout ; test « Congés » aller-retour.
8. Droits : matrice rôle × action × ressource, testée par un seul test en tableau.

## 4. Étapes

| #   | Étape                                                                                                                                                                             | Sortie vérifiable                                                                     |
| --- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------- |
| 1   | Scaffold, `CLAUDE.md`, `pnpm verify` (typecheck+lint+test+build), en-têtes de sécurité                                                                                            | `pnpm verify` vert sur page vide                                                      |
| 2   | Schéma (schema builder), seed fictif, module d'accès unique                                                                                                                       | Base neuve + seed OK, test d'intégration                                              |
| 3   | **`couverture()` en TDD** + `docs/regles-test.md` avec colonne « écart volontaire avec l'ancien code »                                                                            | Tests verts + **page de ~15 cas à valider par toi (Q16)**                             |
| 4   | Faux login, `authorize()`, `audit_log`, test de la matrice de droits                                                                                                              | Tests de droits verts (dont : un utilisateur ne modifie pas l'absence d'un collègue)  |
| 5   | **Jetons et coquille d'interface** : tokens clair/sombre (`globals.css`), shadcn/Base UI, test de contraste AA des paires de jetons. Maquettes A/C/mobile déjà dessinées (canvas) | **Direction validée (V7)** ; test de contraste vert                                   |
| 6   | Saisie d'absence + planning Équipe/Domaine, vue **A** (grille avec ligne de couverture, liste sur mobile)                                                                         | Playwright : Alice déclare une absence ; visiteur voit « Absent », jamais « Maladie » |
| 7   | Astreintes + Alertes (bandeau des trous en accueil)                                                                                                                               | Playwright : lundi matin rouge « Aucune personne disponible », après-midi correct     |
| 7b  | Vue **C** « Frise » sur la page Planning (même `couverture()`, aucune règle en plus), bascule A / C                                                                               | Playwright : mêmes trous dans A et C ; axe sans violation grave                       |
| 8   | Admin minimal (utilisateurs, TMA, affectations **avec dates et refus des chevauchements pour une même personne et une même TMA**, fermetures, fériés)                             | Tests d'intégration + 1 e2e                                                           |
| 9   | Durcissement : axe, `npm audit`, gitleaks, test d'intégration sur SQL Server (Docker)                                                                                             | Rapport `pnpm verify:full`                                                            |
| 10  | Démo à 2-3 personnes, écarts listés, ADR                                                                                                                                          | Compte rendu daté                                                                     |

## 5. Estimation (honnête)

Le rapport chiffre l'option B complète à 46-85 j-homme. Le cœur seul, hors reprise de données, mise en production et dossier de maintenance final : **≈ 26-46 j-homme** selon les lignes du rapport. Avec l'assistance de l'IA, le goulet n'est pas le code mais **tes validations** (cas concrets étape 3, maquettes étape 5, démo étape 10). Estimation non confrontée : à recalibrer après l'étape 3. La vue Frise (7b) ajoute environ 2 à 4 jours-homme (nouveau rendu, accessibilité clavier et mobile à soigner) ; la logique de calcul n'est pas dupliquée.

## 6. Hors MVP (backlog)

Attributions · responsables de TMA · validation des absences · SSO Entra · reprise des données (accents) · migrations « down » · Git + forge + relecture humaine · pipeline complet (SAST, SBOM, ZAP) · Docker/sauvegardes/surveillance · manuel de dépannage · alerte « une seule personne restante » · « Pourquoi cette alerte ? » · export iCal · notifications.

## 7. Risques

| Risque                     | Parade                                                                                                          |
| -------------------------- | --------------------------------------------------------------------------------------------------------------- |
| Règle de couverture fausse | Fonction unique, matrice règle→test, validation métier (Q16)                                                    |
| SQLite ≠ SQL Server        | Module d'accès unique, méthodes non portables interdites, test SQL Server à l'étape 9                           |
| Pas de Git                 | Copie du dossier avant chaque étape (OneDrive garde aussi l'historique des fichiers) ; Git obligatoire avant G4 |
| Faux login oublié en prod  | Refus de démarrer si `NODE_ENV=production` sans `AUTH_MODE` explicite, test dédié                               |
| Dérive de périmètre        | §1 et §6 = contrat ; toute demande hors liste → `docs/backlog.md`                                               |

## 8. Plan du `CLAUDE.md` (créé à l'étape 1, après ta confirmation)

Contexte + liens (méthodologie, rapport, ancien code en lecture seule) · stack et commandes (`pnpm verify`, `db:migrate`, `db:seed`), chemins absolus sous Windows · ponytail actif (échelle de décision, commentaires `ponytail:`, pas de dépendance hors liste) · décisions §1 · règles §3 et interdits (SQL concaténé, droits côté client seul, motif dans les logs, vraies données) · format de réponse `i-have-adhd` + « fin de tâche = fait · verify ✅/❌ · prochaine action » · règles tokens (travail en ligne, sous-agents pour recherche large, Opus pour valider plan/architecture à ta demande) · glossaire et langue (Q14) · SemVer `0.x` + changelog.
