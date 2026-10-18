# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

Planastre is a French-language PHP/MySQL web app (SPC Consultants) for planning staff absences ("indisponibilités") and on-call duty ("astreintes") per TMA (a client/application support team). There is no build system, package manager, linter, or test suite, and the directory is not a git repository. The app is plain PHP + Bootstrap 2 served by Apache/PHP with MySQL (the Windows/WAMP-style `root`@`127.0.0.1` setup).

## Repository layout

- `planastre1.0/` — the full baseline application (v1.3.1 per `version.php`): all pages, assets, bootstrap, calendar widget.
- `V1.5 WSE 2021/Package_Migration/` — an **upgrade package**, not a full app. It holds only the files changed/added in v1.5:
  - `Maj_Fichiers/` — replacement files (`index.php`, `absence.php`, `objet.class.php`, `Pbastreintes.php`, `version.php`) plus new pages `attributions.php` and `responsables.php`.
  - `Maj_BDD/Maj_BDD.sql` — the DB migration (new `responsables` and `attributions` tables, `absences.COMMENTAIRE`, Mission Interne/Externe types, and a full reset of the `pages` table).
  - `README/*.docx` — French install and user notices (install steps: back up files and DB, run `Maj_BDD.sql`, copy `Maj_Fichiers/*` over the v1.0 install, check DB credentials near line 50 of `objet.class.php`).

To get the current (v1.5) app, overlay `Maj_Fichiers/` on `planastre1.0/`. The two `objet.class.php` files have diverged heavily (3289 vs 4415 lines), so edit the v1.5 copy for anything touching shared behaviour, and keep in mind that the v1.0 copy is the older base. No full DB schema dump is in the repo, only the migration. Tables referenced in code include `users`, `roles`, `pages`, `absences`, `calendrier`, `affectations`, `tma`, `responsables` and `attributions`.

## Running it

No commands. Copy the app folder into an Apache/PHP document root with a MySQL database named `planastre` and open `index.php`. `objet.class.php` still calls `mcrypt_*` in `encrypt()`/`decrypt()` (which `__construct` invokes on every request), so it needs a PHP version that still has the `mcrypt` extension (removed in PHP 7.2) or those calls need to be removed.

## Architecture

Every page is a short script built around one god-class, `objet` (`objet.class.php`), which does routing glue, auth, DB access, form generation, and rendering. A page script follows this pattern (see `absence.php` for the canonical example):

1. `session_start()`, `include_once("./objet.class.php")`, `new objet("name", "page.php")`. The constructor opens a PDO connection (DSN, user, and password hardcoded around lines 50–53), loads the session role, and calls `autoriser()`.
2. Configure it: `setTablename()`, `addKey()` (primary key columns), `addAttribut(col, TYPE, table)` with TYPE one of `DATE`/`CHECKBOX`/`SELECT`/`TEXT`, `addAttributMasque()` (hidden fields with default values), `addRequete(name, sql)` (named SQL), `addFiltre()`.
3. Run the action handlers: `identifier()`, `insert()`/`insertMultiAbs()`, `update()`, `valider()`, `delete()`/`deleteMultiAbs()`. These read `$_GET`/`$_POST` themselves.
4. Add output: `addPage()`/`addGauche()`/`addDroite()`/`addDiv()` with HTML from `form_selection()`, `form_modification()`, `form_creation()`, `form_suppression()`, or `form_tableauCroise()` (the planning grid used on the home page).
5. `show()` echoes the whole page (Bootstrap CSS, menu from `addMenu()`, then the blocks).

Authorization is data-driven. The `pages` table has one row per page URL, with a required role name per capability (`SUPPRIMER`, `AJOUTER`, `MODIFIER`, `FILTRER`, `SELECTIONNER`, `VISIBLE`, `TOUS`) and an `ORDRE`/`IMAGE` used to build the menu. `autoriser()` compares the user's `roles.NIVEAU` against those, and pages branch on `isAutoriser("...")`. For example, `TOUS` means "may act on all users' data" and otherwise queries get `AND NOM = $_SESSION["LOGIN"]`. **Adding a new page requires both the PHP file and a `pages` row** (the v1.5 migration deletes and re-inserts every row in `pages`, so add new rows there too).

Domain notes: absence types are strings concatenated with the validation flag (e.g. `Mission1`, `Congés0`) to key colour/letter maps in `index.php`. v1.5 added half-day granularity (`MATIN`/`APRES_MIDI` on absences, `DEMIJOUR` on `attributions`). "Astreintes" (`astreintes.php`, `Pbastreintes.php`) is not a manual on-call rota: it is computed from `affectations` (person-to-TMA staffing, with a `NIVEAU` escalation order) minus `absences` minus `fermetures` (per-TMA closure days), over the next 90 days, Mon–Fri. `astreintes.php` shows the ordered list of available people per TMA per day (`NAME-1/NAME-2`), and `Pbastreintes.php` lists half-days where a TMA has zero available people. Only the v1.5 `attributions` table is a manual assignment. "Responsables" are TMA supervisors who see and assign on TMAs they don't belong to.

## Gotchas

- SQL is built by string concatenation with `$_SESSION["LOGIN"]`, `$_POST`, and `$_GET` values everywhere (injection-prone), and passwords are stored as unsalted `md5`. Keep this in mind when touching those paths, and prefer PDO prepared statements in any code you add.
- Real DB credentials are committed in `planastre1.0/objet.class.php`, and `cle.txt` holds an encrypted copy. Don't reproduce them elsewhere.
- Source files are in ISO-8859-1/legacy encodings with French accents and comments (pages send `charset=iso-8859-1`), and the DB uses latin1/utf8 mixed. Preserve the file encoding when editing, as an encoding change corrupts accented strings such as `Congés`.
- Modifications are annotated inline with initials and dates (`WSE 08/07/2020`, `MGRR 27/03/2013`, `YC 24/04/2012`) plus "fin modif" markers. Follow this convention for new changes, and update the version string in `version.php` (an "A propos" page).
