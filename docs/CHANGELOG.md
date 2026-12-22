# Journal des versions de Planastre (v1.5 à v1.57)

Ce document retrace les changements de l'application `planastre_legacy/`, de la plus récente à la plus ancienne version. Le numéro de version est affiché sur la page « A propos ».

Les numéros de besoin renvoient à [l'analyse des évolutions de décembre 2026](analyse-evolutions-decembre-2026.md).

| Version | Date | Contenu | Besoins | Commits |
|---|---|---|---|---|
| [v1.57](#v157--22122026) | 22/12/2026 | Périodes Mois / 3 mois / 6 mois ; page Absences, listes, TMA et Pbastreintes : corrections d'écran | – | le commit qui ajoute cette ligne |
| [v1.56](#v156--21122026) | 21/12/2026 | Saisir une absence sur une période déjà occupée ; supprimer sa propre absence validée | 4 | `ce14837` |
| [v1.55](#v155--21122026) | 21/12/2026 | Page d'accueil : connexion en haut à droite, jours à largeur fixe | – | `05ecf42` |
| [v1.54](#v154--18122026) | 18/12/2026 | Correction de la page Pbastreintes | – | `405fbcf` |
| [v1.53](#v153--18122026) | 18/12/2026 | Calendrier prolongé automatiquement | 6 | `947e667`, `3b0956b` |
| [v1.52](#v152--18122026) | 18/12/2026 | Choix des dates dans un calendrier | 3 et 5 | `9a26986` |
| [v1.51](#v151--18122026) | 18/12/2026 | Nouveaux plannings, suppression d'une TMA | 1 et 2 | `dbb9c8f`, `141c276` |
| [v1.5](#v15--08012021) | 08/01/2021 | Demi-journées, attributions, responsables de TMA | – | `f8d5258` (import) |

Les versions v1.51 à v1.57 sont installées sur le site de test `planastre-dev.groupe-spc.local`. Elles ne changent pas la structure de la base de données.

Outils de test, sans changement de l'application : les parcours principaux sont aussi rejouables avec Postman, sur le serveur de test local ou, en lecture seule, sur le site de test. Voir [postman/README.md](../postman/README.md).

## v1.57 – 22/12/2026

Ces changements ne changent pas la structure de la base de données.

### Modifié

- **Choix de la période** (accueil, Attributions, Astreintes) : « Mois », « 3 mois » (par défaut) et « 6 mois » sur les trois pages. Les vues « Semaine » et « 2 mois » sont retirées ; une ancienne adresse qui les demande affiche 3 mois.
- **Page Absences** :
  - une confirmation est demandée avant « Valider », « Supprimer » et la suppression par période ;
  - le formulaire de création a un bouton « Annuler », et « Créer » est en bleu.
- **Listes** : la ligne d'entêtes reste fixe pendant le défilement et le tableau est entouré d'une bordure.
- **Présentation** : curseur en forme de main sur « Créer » et « Supprimer » ; marge à droite des champs de texte des formulaires.

### Corrigé

- Listes : les données sont alignées sous leurs entêtes, et les entêtes ne recouvrent plus la barre de défilement.
- Page Absences : le message « Aucun jour libre dans cette période » peut être fermé. Quand la période ne contient aucun des jours cochés, le message le dit.
- Suppression d'une TMA : le lien « Télécharger l'historique » ne chevauche plus le message.
- Page Pbastreintes : la colonne ACTIONS est retirée. La liste est calculée, ses boutons ne faisaient rien.

### À savoir

- La vue 6 mois de l'accueil et des Attributions est nouvelle ; son temps d'affichage avec tous les utilisateurs n'a pas été mesuré.
- Le cas signalé où « Aucun jour libre » s'affiche alors que des jours ont été saisis n'a pas été reproduit.

Fichiers : `objet.class.php`, `css/bootstrap.css`, `version.php`. Tests : `tests/pages/InterfaceTest.php` (nouveau), `tests/pages/AbsenceTest.php`, `tests/pages/DroitsTest.php`, `tests/pages/PlanningTest.php`, `tests/CATALOGUE.md`, deux requêtes Postman.

## v1.56 – 21/12/2026

Besoin 4. Le détail, étape par étape, avec les tests et les décisions prises en cours de route, est dans [le suivi du besoin 4](besoin-4-suivi.md).

### Modifié

- **Saisir une absence sur une période déjà occupée** (page Absences). Avant, la période entière était refusée dès qu'un seul jour était déjà pris. Désormais :
  - si la période contient au moins un jour déjà pris **non validé**, un écran liste les jours déjà pris et propose trois choix : « Écraser les jours non validés », « Compléter les jours libres seulement » ou « Annuler » ;
  - « Annuler » n'enregistre rien et rouvre le formulaire avec toute la saisie ;
  - « Compléter » alors que tous les jours sont pris affiche « Aucun jour libre dans cette période, rien n'a été ajouté. » ;
  - si la période ne contient que des jours validés et des jours libres, il n'y a pas de question : les jours libres sont ajoutés ;
  - **une absence validée n'est jamais écrasée**, quels que soient le choix et la personne qui saisit.
- **Validation** des jours enregistrés :
  - les jours libres passent toujours en validation, même quand un responsable ou l'administrateur saisit ;
  - les jours écrasés sont validés automatiquement quand c'est l'administrateur qui saisit, ou un responsable de TMA pour ses propres absences ; sinon, ils passent en validation.
- **Récapitulatif** après l'enregistrement : une ligne par jour, « ajouté », « remplacé » ou « gardé tel quel », avec l'état de validation.
- **Supprimer sa propre absence validée** : le lien « Supprimer » apparaît maintenant sur les absences validées, dans la liste. Comme avant, seules les absences à venir peuvent être supprimées.

### À savoir

- « Écraser » remplace la journée entière ; le remplacement à la demi-journée n'est pas prévu.
- L'enregistrement d'une période se fait en une seule transaction, avec des requêtes préparées : si une étape échoue, rien n'est modifié et le message « L'enregistrement a échoué, rien n'a été modifié. » s'affiche.
- Les failles connues sur les absences (saisir, modifier ou supprimer l'absence non validée d'un autre) sont laissées en l'état, ni corrigées ni élargies. Voir le [catalogue des tests](../tests/CATALOGUE.md).

Fichiers : `objet.class.php`, `version.php`. Tests : `tests/pages/AbsenceTest.php`, `tests/donnees/jeu-de-donnees.sql`.

## v1.55 – 21/12/2026

### Modifié

- **Formulaire de connexion** (page d'accueil, sans être connecté) : le titre « Formulaire d'identification » est à gauche, les champs Login et Mot de passe et le bouton « Se connecter » en haut à droite. Cliquer sur « Login » ou « Mot de passe » place le curseur dans le champ.
- **Planning de l'accueil** (connecté ou non) : un jour ouvré fait au moins 68 px de large (34 px par demi-journée), un jour de week-end ou férié 30 px. En vues « Mois » et « 2 mois », le tableau défile à l'horizontale. En vue « Semaine », les jours s'élargissent pour remplir l'écran. Les plannings des attributions et des astreintes ne changent pas.

Fichiers : `objet.class.php`, `css/bootstrap.css`, `version.php`.

## v1.54 – 18/12/2026

### Corrigé

- **Page Pbastreintes** : les week-ends, les jours fériés et les jours de fermeture de la TMA ne sont plus signalés comme des jours sans personne disponible. La règle est la même que sur le planning des attributions.

### À savoir

- Une TMA à laquelle personne n'est affecté reste signalée chaque jour ouvré. Pour qu'elle disparaisse de la liste, il faut lui affecter quelqu'un, ou la supprimer si elle n'est plus utilisée.

Fichiers : `Pbastreintes.php`, `version.php`.

## v1.53 – 18/12/2026

### Ajouté

- **Calendrier prolongé automatiquement (besoin 6).** À chaque connexion réussie, l'application ajoute les jours manquants à la fin du calendrier, pour couvrir les 24 prochains mois. Les jours existants ne sont jamais modifiés.
- **Jours fériés calculés.** Les 11 jours fériés nationaux sont marqués dans les jours ajoutés, y compris le lundi de Pâques, l'Ascension et le lundi de Pentecôte. Les jours fériés régionaux ne sont pas gérés.

### Modifié

- **Ajout manuel sur la page Calendrier.** Les jours fériés nationaux sont aussi marqués. Avant, tous les jours étaient ajoutés comme non fériés.

### Retiré

- `addDayInCalendar()`, un ancien brouillon en commentaire, remplacé par la prolongation automatique.

### À savoir

- **Données :** la première connexion après l'installation ajoute des lignes à la table `calendrier`. Sur le site de test, 475 jours ont été ajoutés (du 01/09/2027 au 18/12/2028).
- **En cas d'erreur** pendant la prolongation, la connexion fonctionne quand même. L'erreur est écrite dans le journal de PHP.
- **Limite connue :** le formulaire d'ajout manuel refuse les dates à plus d'un an, et n'accepte que les dates situées après la fin du calendrier. Comme le calendrier couvre maintenant 24 mois, ce formulaire refuse toutes les dates.

Fichiers : `objet.class.php`, `version.php`.

## v1.52 – 18/12/2026

### Ajouté

- **Choix des dates dans un calendrier (besoin 3).** Il remplace à l'écran les trois listes jour, mois et année. Les week-ends et les jours fériés sont grisés, mais restent sélectionnables.
- **Date de fin remplie automatiquement (besoin 5).** Choisir la date de début donne la même valeur à la date de fin.

### À savoir

- Les trois listes restent dans le formulaire, masquées. L'enregistrement des dates ne change donc pas.

Fichiers : `js/calendrier.js` (nouveau), `css/bootstrap.css`, `objet.class.php`, `version.php`.

## v1.51 – 18/12/2026

### Ajouté

- **Choix de la période affichée** sur les plannings : semaine, mois ou 2 mois pour l'accueil et les attributions ; mois, 2 mois ou 6 mois pour les astreintes. Des flèches permettent de passer d'une période à l'autre.
- **Suppression complète d'une TMA (besoin 1).** Une page de confirmation indique le nombre de lignes concernées. La TMA est ensuite supprimée avec ses attributions, responsables, affectations et fermetures, en une seule opération. L'historique peut être exporté en CSV.

### Modifié

- **Page Astreintes** : même présentation que les autres plannings, avec une ligne par TMA et une colonne par jour.
- **Entêtes des plannings** : les dates et les noms restent visibles pendant le défilement.

### Corrigé

- **Entêtes des listes (besoin 2)** : ils ne défilent plus avec la molette.
- **Commentaires d'attribution** (`141c276`) : ils n'étaient pas enregistrés quand le nom de la TMA contenait un espace ou un point. Une apostrophe dans le commentaire provoquait une erreur 500.
- **Page Pbastreintes** : une requête utilisait encore l'ancien nom de la base et des noms de tables en majuscules, refusés sous Linux.
- **Fichiers CSS et JavaScript** : le navigateur recharge la feuille de style et le script des plannings dès qu'ils changent. L'appel à `jquery.doubleScroll.js`, un fichier absent, est retiré.

Fichiers : `js/planning.js` (nouveau), `css/bootstrap.css`, `objet.class.php`, `index.php`, `astreintes.php`, `Pbastreintes.php`, `absence.php`, `tma.php`, `version.php`.

## v1.5 – 08/01/2021

Version de référence, livrée sous forme de package dans `V1.5 WSE 2021/Package_Migration/`.

### Ajouté

- **Demi-journées** (matin et après-midi) sur le planning des indisponibilités et dans la détection des journées problématiques.
- **Commentaires** sur les absences.
- **Types d'absence** Mission Interne et Mission Externe. Les anciennes « Mission » deviennent « Mission Externe ».
- **Responsables de TMA** : ils voient et gèrent des TMA auxquelles ils ne sont pas affectés (nouvelle page `responsables.php`).
- **Attributions** : désignation, par demi-journée, de la personne qui prend en charge une TMA (nouvelle page `attributions.php`).

### Base de données

Script `Maj_BDD/Maj_BDD.sql` :

- nouvelles tables `responsables` et `attributions` ;
- nouvelle colonne `COMMENTAIRE` dans `absences` ;
- contenu de la table `pages` entièrement remplacé.

### Différences entre le package de 2021 et la version importée

Le commit `f8d5258` (18/12/2026) ajoute l'application complète au dépôt. Son numéro est resté v1.5, mais elle diffère du package de 2021 sur ces points :

- connexion à la base adaptée au serveur Debian : le mot de passe est lu dans un fichier hors du site, et `mcrypt`, absent de PHP 8.4, n'est plus appelé au démarrage ;
- noms de tables écrits en minuscules, car MariaDB distingue les majuscules sous Linux ;
- type « Activité Partielle » (AP) affiché « Temps Partiel » (TP) ;
- absences « Congés » (avec accent) reconnues sur le planning.

La migration vers Debian est décrite dans [le readme de l'application](../planastre_legacy/readme.md).
