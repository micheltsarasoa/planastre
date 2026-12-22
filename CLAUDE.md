# CLAUDE.md

## What this is

Planastre: French PHP/MySQL app (SPC Consultants) planning staff absences ("indisponibilités") and on-call ("astreintes") per TMA (client support team). Plain PHP + Bootstrap 2, Apache + MySQL (`planastre` DB). No build, package manager, linter or tests.

## Layout

- `planastre_legacy/` — current app (v1.57, `version.php`), full code. Older versions (v1.1–v1.5, `planastre1.0`) were removed from the tree; recover them from git history (commit `e2d4448`). Prod SQL dumps live outside the repo (`~/planastre-prive/`).
- `dev/planastre/` — v2 (Next.js). `docs/`, `design/` (links to online mockups + `oneuptime-design-system/`), `tools/` — v2 specs and tooling.
- `tests/` + `phpunit.xml` — v1 PHP tests, `tests/fiches-recette/` manual test sheets. `docs/doc-interne/` — v1 docs. `postman/` — API collections.

Schema: no full dump, only migrations in git history. Tables: `users`, `roles`, `pages`, `absences`, `calendrier`, `affectations`, `tma`, `responsables`, `attributions`.

## Running

Copy into an Apache/PHP docroot, open `index.php`. `objet.class.php` calls `mcrypt_*` on every request (`__construct` → `encrypt()`/`decrypt()`): needs PHP < 7.2 or remove those calls.

## Architecture

Each page is a short script around one god-class `objet` (`objet.class.php`: auth, DB, forms, rendering). Pattern (see `absence.php`):

1. `session_start()`, include `objet.class.php`, `new objet("name", "page.php")` (opens PDO, loads role, calls `autoriser()`).
2. Configure: `setTablename()`, `addKey()`, `addAttribut(col, TYPE, table)` (`DATE`/`CHECKBOX`/`SELECT`/`TEXT`), `addAttributMasque()`, `addRequete()`, `addFiltre()`.
3. Handlers (read `$_GET`/`$_POST` themselves): `identifier()`, `insert()`/`insertMultiAbs()`, `update()`, `valider()`, `delete()`/`deleteMultiAbs()`.
4. Output: `addPage()`/`addGauche()`/`addDroite()`/`addDiv()` with `form_selection/modification/creation/suppression()` or `form_tableauCroise()` (home planning grid).
5. `show()` echoes everything.

Authorization is data-driven: `pages` has one row per URL, with a required role per capability (`SUPPRIMER`, `AJOUTER`, `MODIFIER`, `FILTRER`, `SELECTIONNER`, `VISIBLE`, `TOUS`) plus `ORDRE`/`IMAGE` for the menu. `autoriser()` compares `roles.NIVEAU`; pages branch on `isAutoriser("...")`. Without `TOUS`, queries get `AND NOM = $_SESSION["LOGIN"]`. **A new page needs the PHP file and a `pages` row** (v1.5 migration wipes and re-inserts `pages`, so add it there).

Domain:
- Absence types are strings + validation flag (`Mission1`, `Congés0`) keying colour/letter maps in `index.php`. v1.5 added half-days (`MATIN`/`APRES_MIDI` on absences, `DEMIJOUR` on `attributions`).
- "Astreintes" (`astreintes.php`, `Pbastreintes.php`) is computed, not a manual rota: `affectations` (person↔TMA, `NIVEAU` escalation order) minus `absences` minus `fermetures` (TMA closure days), next 90 days, Mon–Fri. `astreintes.php` lists available people per TMA/day (`NAME-1/NAME-2`); `Pbastreintes.php` lists half-days with zero available. Only `attributions` (v1.5) is manual.
- "Responsables" = TMA supervisors who see/assign on TMAs they don't belong to.

## Gotchas

- SQL is string-concatenated from `$_SESSION`/`$_POST`/`$_GET` everywhere (injectable); passwords are unsalted `md5`. Use PDO prepared statements in new code.
- Real DB credentials are committed in `planastre_legacy/objet.class.php` (~lines 48–56). Don't reproduce them.
- Files are ISO-8859-1 (pages send `charset=iso-8859-1`), DB is mixed latin1/utf8. Preserve encoding or `Congés` etc. break.
- Annotate changes inline with initials + date (`WSE 08/07/2020`) and a "fin modif" marker; bump `version.php`.
