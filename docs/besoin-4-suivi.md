# Suivi du besoin 4 : saisir une absence sur une période déjà occupée (v1.56)

Ce document suit, étape par étape, le développement du besoin 4. La règle métier et le plan complet sont dans [l'analyse des évolutions de décembre 2026](analyse-evolutions-decembre-2026.md#besoin-4--saisir-une-absence-sur-une-période-déjà-occupée).

**État au 21/12/2026** : développement terminé (étapes 1 à 12). La v1.56 est déployée sur le site de test ; elle n'est pas encore commitée.

## Le changement en bref

Avant, si un seul jour de la période était déjà pris, toute la période était refusée. Désormais, l'application liste les jours déjà pris et propose trois choix :

- **Écraser les jours non validés** : ces jours sont remplacés par la nouvelle absence ;
- **Compléter les jours libres seulement** : les jours déjà pris restent tels quels ;
- **Annuler** : rien n'est enregistré.

Une absence validée n'est jamais écrasée, quel que soit le choix ou la personne qui saisit.

## Décisions prises pendant le développement

| Date | Question | Décision |
|---|---|---|
| 21/12/2026 | La période contient des jours validés et des jours libres, mais aucun jour non validé : faut-il afficher l'écran de confirmation ? | Non. Les jours libres sont enregistrés directement, et les jours validés sont gardés. |
| 21/12/2026 | « Compléter » alors que tous les jours sont déjà pris : que se passe-t-il ? | Rien n'est ajouté, et le message « Aucun jour libre dans cette période, rien n'a été ajouté. » s'affiche. |
| 21/12/2026 | Permettre à l'auteur de supprimer son absence validée oblige à toucher la règle de suppression, qui contient une faille connue (un utilisateur peut supprimer l'absence non validée d'un autre, par l'adresse du lien ou par période). Faut-il la corriger ? | Non. La faille garde exactement son étendue actuelle : elle n'est ni corrigée ni élargie aux absences validées des autres. |

## Étapes

Chaque étape suit la même méthode : on écrit d'abord un test qui décrit le comportement voulu et qui échoue, puis le code minimal qui le fait passer. Les tests sont dans `tests/pages/AbsenceTest.php`. Ils passent par la page Absences, comme une personne avec son navigateur.

| # | Étape | État |
|---|---|---|
| 1 | Écran de confirmation quand la période contient un jour non validé | ✅ Fait |
| 2 | Choix « Écraser » par un utilisateur | ✅ Fait |
| 3 | Choix « Compléter les jours libres seulement » | ✅ Fait |
| 4 | Choix « Annuler » | ✅ Fait |
| 5 | Jour validé gardé, même avec « Écraser » (utilisateur) | ✅ Fait |
| 6 | Jour validé gardé, même quand l'administrateur saisit | ✅ Fait |
| 7 | Validation automatique pour un responsable, sur ses jours écrasés | ✅ Fait |
| 8 | Validation automatique pour l'administrateur, sur les jours écrasés | ✅ Fait |
| 9 | Récapitulatif après l'enregistrement | ✅ Fait |
| 10 | Suppression de sa propre absence validée (liste et période) | ✅ Fait |
| 11 | Ce qui reste interdit (absence passée, validation automatique d'un responsable pour un autre) | ✅ Fait |
| 12 | Livraison v1.56 (version, journal, catalogue des tests, relecture) | ✅ Fait (déployée sur le site de test ; commit après validation) |

### Étape 1 : écran de confirmation

**Comportement.** MARTIN (utilisateur) a un congé non validé le mardi. Il pose une période du lundi au vendredi. Au lieu d'un refus, il voit l'écran « Des jours de cette période sont déjà pris ». Cet écran liste le mardi avec son type et son état, et propose les trois choix. Rien n'est enregistré tant qu'il n'a pas choisi.

**Test.** `testUnePeriodeQuiContientUnJourNonValideDemandeConfirmation`. Il a échoué d'abord, parce que le bouton « Écraser les jours non validés » n'existait pas. L'ancien cas de test « période qui contient déjà une absence → refusée » est retiré, puisque cette règle n'existe plus.

**Code** (`objet.class.php`) :

- `saisieCorrectePeriode()` ne refuse plus la période entière ;
- nouvelle fonction `joursASaisir()` : les jours qu'une saisie enregistrerait (sans le week-end, seulement les jours cochés) ;
- nouvelle fonction `joursDejaPris()` : les absences déjà enregistrées ces jours-là, avec leur type et leur état. La requête est préparée ;
- nouvelle fonction `form_confirmationChevauchement()` : l'écran de confirmation. Il fonctionne sans JavaScript, car chaque bouton renvoie toute la saisie dans des champs cachés ;
- `insertMultiAbs()` affiche cet écran et s'arrête, s'il y a un jour non validé et que la personne n'a pas encore choisi.

### Étape 2 : « Écraser »

**Comportement.** MARTIN choisit « Écraser ». Son mardi est remplacé par la nouvelle absence. Les cinq jours sont en validation, et MARTIN est enregistré comme auteur de la saisie.

**Test.** `testEcraserRemplaceLeJourNonValideEtLaissePeriodeEnValidation`. Il a échoué d'abord : l'ancien enregistrement butait sur le mardi déjà pris, et toute la période était perdue. Le test clique vraiment sur le bouton de l'écran (outil `choisir()`), ce qui vérifie aussi le fonctionnement sans JavaScript.

**Code** (`insertMultiAbs()`) : l'ancien INSERT, construit en collant des chaînes de texte, est remplacé.

- La suppression des jours écrasés et l'ajout de la nouvelle absence se font en une seule transaction, avec des requêtes préparées.
- Les jours validés sont toujours gardés. La suppression porte en plus la condition `VALID_ABS = 0`, par sécurité.

### Étape 3 : « Compléter les jours libres seulement »

**Comportement.**

- MARTIN choisit « Compléter » : son mardi garde son type (RTT), et les autres jours reçoivent la nouvelle absence (Congés).
- Si tous les jours sont déjà pris, rien n'est ajouté, et le message « Aucun jour libre dans cette période, rien n'a été ajouté. » s'affiche.

**Tests.**

- `testCompleterGardeLeJourDejaPrisEtAjouteLesJoursLibres` est passé dès son écriture, parce que le code de l'étape 2 gardait déjà les jours pris quand on ne choisit pas « Écraser ». Il reste utile : il protège ce comportement.
- `testCompleterSansJourLibreLeSignale` a échoué d'abord, faute de message.

**Code** (`insertMultiAbs()`) : le message est affiché quand aucun jour n'a été ajouté.

### Étape 4 : « Annuler »

**Comportement.** MARTIN choisit « Annuler ». Rien n'est enregistré ni supprimé. Le formulaire de saisie se rouvre avec tout ce qu'il avait saisi : dates de début et de fin, type, matin ou après-midi, commentaire et jours de la semaine cochés.

**Test.** `testAnnulerNEnregistreRienEtGardeLaSaisie`. Il a échoué d'abord, parce que « Annuler » enregistrait les jours libres. La saisie du test est volontairement différente des valeurs par défaut du formulaire (matin seulement, trois jours cochés, type Mission, commentaire), pour prouver qu'elle est bien reprise. L'outil `formulaireDeCreation()` lit le formulaire comme un navigateur : options sélectionnées, champ de texte, cases cochées.

**Code** (`objet.class.php`) :

- nouvelle fonction `saisieAnnulee()` : vrai quand la personne a choisi « Annuler » ;
- `insertMultiAbs()` ne fait rien dans ce cas ;
- `form_creation()` rouvre le formulaire et reprend les dates, le choix « Non » pour le matin ou l'après-midi, et les jours cochés. Le type et le commentaire étaient déjà repris.

**Bon à savoir.** La liste des types d'absence du formulaire est tirée des types déjà présents dans la table `absences`. C'est le fonctionnement d'origine de l'application, il n'est pas modifié.

### Étape 5 : jour validé gardé

**Comportement.**

- MARTIN a un jour validé (le mardi) et un jour non validé (le jeudi) dans la période. L'écran de confirmation annonce « Mission (validée, sera gardée telle quelle) » pour le mardi. S'il choisit « Écraser », seul le jeudi est remplacé : le mardi garde son type, sa validation et son commentaire.
- Si la période ne contient qu'un jour validé, aucun jour ne peut être écrasé : il n'y a pas d'écran de confirmation (décision A). Les jours libres sont ajoutés en validation et le jour validé est gardé.

**Tests.** `testEcraserGardeLeJourValide` et `testPeriodeAvecSeulementUnJourValideEstEnregistreeSansConfirmation`. Ils sont passés dès leur écriture, car le code des étapes 1 et 2 protégeait déjà les jours validés. Pour prouver qu'ils peuvent échouer, la protection a été retirée le temps d'un essai : les deux tests ont alors échoué (« FAILLE DE DROITS : MARTIN (utilisateur) a pu écraser son absence validée » et « l'écran de confirmation est affiché alors qu'aucun jour ne peut être écrasé »). Le code d'origine a ensuite été remis à l'identique. Un outil de test `valider()` est ajouté : l'administrateur valide une absence par le lien « Valider » de la liste.

**Code.** Aucun changement.

### Étape 6 : jour validé gardé, même pour l'administrateur

**Comportement.** CHEF (administrateur) saisit une période pour MARTIN et choisit « Écraser ». Le mardi validé de MARTIN est gardé tel quel ; seul le jeudi non validé est remplacé. La validation automatique de ce jeudi sera traitée à l'étape 8.

**Test.** `testLAdministrateurNEcrasePasUnJourValide`. Comme à l'étape 5, il est passé dès son écriture. Le même essai a été fait : protection retirée, le test échoue (« CHEF (administrateur) a écrasé une absence validée de MARTIN (utilisateur) »), puis code d'origine remis à l'identique.

**Code.** Aucun changement.

### Étape 7 : validation automatique pour un responsable

**Comportement.** DUPONT, responsable de la TMA BETA, a un mardi non validé. Il pose un congé du lundi au vendredi et choisit « Écraser ». Le mardi écrasé est validé automatiquement ; les quatre jours libres passent en validation.

**Test.** `testLeResponsableEcraseEtLeJourEcraseEstValideAutomatiquement`. Il a échoué d'abord : le mardi était en validation. Le test de l'étape 2 (MARTIN, simple utilisateur, dont le jour écrasé reste en validation) passe toujours : il vérifie que l'utilisateur n'a pas la validation automatique.

**Code** (`objet.class.php`) :

- nouvelle fonction `estResponsable()` : vrai si la personne est inscrite dans la table `responsables` pour au moins une TMA (requête préparée) ;
- `insertMultiAbs()` enregistre maintenant la colonne `VALID_ABS` : 1 pour un jour écrasé quand un responsable saisit **ses propres** absences, 0 dans tous les autres cas.

### Étape 8 : validation automatique pour l'administrateur

**Comportement.** CHEF (administrateur) saisit un congé du lundi au vendredi pour MARTIN, qui a un mardi non validé, et choisit « Écraser ». Le mardi écrasé est validé automatiquement ; les quatre jours libres passent en validation. CHEF est enregistré comme auteur de la saisie sur les cinq jours.

**Test.** `testLAdministrateurEcrasePourUnAutreEtLeJourEcraseEstValideAutomatiquement`. Il a échoué d'abord : le mardi était en validation. Dans les données de test, CHEF est aussi responsable de la TMA ALPHA ; comme il saisit pour MARTIN, la règle du responsable (ses propres absences seulement) ne s'applique pas, et c'est bien le rôle d'administrateur qui est testé.

**Code** (`insertMultiAbs()`) : la validation automatique s'applique aussi quand la personne connectée a le droit `TOUS` de la page Absences (agir sur les absences de tout le monde). Sur cette page, ce droit est réservé à l'administrateur ; c'est le même qui permet de saisir pour les autres.

### Étape 9 : récapitulatif

**Comportement.** Après l'enregistrement, la phrase habituelle (« Vous avez ajouté une période d'absence du … au … ») est suivie d'une ligne par jour, dans l'ordre des dates. Par exemple, pour DUPONT (responsable) qui a écrasé son mardi et gardé son lundi validé :

```
11-01-2027 : gardé tel quel (Mission, validée)
12-01-2027 : remplacé, validé automatiquement
13-01-2027 : ajouté, en validation
14-01-2027 : ajouté, en validation
15-01-2027 : ajouté, en validation
```

Un jour gardé avec « Compléter » apparaît comme « gardé tel quel (Mission, non validée) ».

**Test.** `testLeRecapitulatifDetailleChaqueJour`. Il a échoué d'abord : la liste n'existait pas. Le rendu de l'écran de confirmation et du récapitulatif a aussi été vérifié par une capture d'écran en local.

**Code** (`insertMultiAbs()`) : le détail est construit pendant l'enregistrement (jours ajoutés ou remplacés, avec leur état de validation), complété par les jours gardés, puis affiché sous la phrase habituelle.

### Étape 10 : supprimer sa propre absence validée

**Comportement.**

- Dans sa liste, MARTIN voit maintenant le lien « Supprimer » sur ses absences validées, et ce lien les supprime.
- La suppression par période retire aussi ses absences validées.
- Comme avant, seules les absences à venir peuvent être supprimées.
- MARTIN ne peut pas supprimer l'absence **validée** d'un autre en tapant l'adresse du lien.

**Tests.**

- `testLAuteurSupprimeSonAbsenceValideeParLaListe` remplace l'ancien test « DUPONT ne peut plus supprimer son absence une fois qu'elle est validée », dont la règle est inversée. Il a échoué d'abord. La page affiche la liste deux fois (entête fixe) ; le test exige le lien sur les deux copies, car une seule l'avait.
- `testLAuteurSupprimeSonAbsenceValideeParPeriode` est passé dès son écriture : la suppression par période ne regardait déjà pas la validation. Il protège ce comportement.
- `testLAbsenceValideeDUnAutreNePeutPasEtreSupprimeeParLeLien` protège la décision du 21/12/2026 : la faille connue ne s'étend pas aux absences validées. Essai fait : la restriction retirée, le test échoue (« FAILLE DE DROITS : MARTIN (utilisateur) a pu supprimer l'absence validée de DUPONT ») ; code d'origine remis à l'identique.

**Code** (`objet.class.php`) :

- `delete()` : pour une personne sans le droit FILTRER, la condition « absence non validée » devient « absence non validée **ou** absence à elle » ;
- les deux copies de la liste affichent le lien « Supprimer » sur toutes les absences (la liste d'un utilisateur ne contient que les siennes, à venir).

Les deux tests de faille connus sur la suppression (`DroitsTest`) échouent toujours, comme avant : le nombre d'échecs reste à 36.

### Étape 11 : ce qui reste interdit

**Comportement.**

- MARTIN ne peut pas supprimer son absence passée, même validée, même en tapant l'adresse du lien « Supprimer ». La limite d'origine (seules les absences à venir) est gardée.
- DUPONT, responsable, n'a pas de validation automatique quand il écrase une absence de MARTIN : elle est réservée à ses propres absences.

**À savoir.** Saisir une absence pour quelqu'un d'autre est une faille connue, ouverte à tout le monde, même à un visiteur non connecté (tests `DroitsTest`, « ajouter une absence à DUPONT »). Conformément à la décision du 21/12/2026, elle est laissée en l'état. Le test vérifie seulement qu'un responsable n'en tire pas la validation automatique.

**Tests.**

- `testUneAbsencePasseeNePeutPasEtreSupprimee`. Le jeu de données reçoit un congé validé de MARTIN le lundi de la semaine dernière (toujours un jour ouvré passé). La liste des absences ne montrant que les absences à venir, le test le retrouve dans le planning de cette semaine-là (lettre « C »).
- `testLeResponsableNaPasDeValidationAutomatiquePourUnAutre`.

Les deux sont passés dès leur écriture : ils protègent des règles déjà en place. Essais faits, code d'origine remis à l'identique ensuite :

- limite des dates passées retirée : « MARTIN (utilisateur) a pu supprimer son absence passée » ;
- règle « ses propres absences » retirée : « FAILLE DE DROITS : DUPONT (…) a validé automatiquement une absence de MARTIN (utilisateur) ».

**Code.** Aucun changement. Données de test : `tests/donnees/jeu-de-donnees.sql` (absence passée ajoutée).

### Étape 12 : livraison

**Documents.** `version.php` passe en v1.56. Le [journal des versions](CHANGELOG.md) a une entrée v1.56. Le [catalogue des tests](../tests/CATALOGUE.md) décrit les tests S10 à S27 et l'absence passée ajoutée au jeu de données. L'[analyse](analyse-evolutions-decembre-2026.md) indique que le besoin 4 est développé.

**Relecture du code.** Deux points corrigés :

- **Échec en cours d'enregistrement.** Si une requête échouait, MariaDB annulait déjà la transaction inachevée, mais la personne voyait une page d'erreur PHP. L'annulation est maintenant explicite, avec le message « L'enregistrement a échoué, rien n'a été modifié. ». Test `testUnEnregistrementQuiEchoueNeModifieRien` : une valeur refusée par la base est envoyée pour le matin ; le jour à écraser n'est pas perdu. Il a échoué d'abord, faute de message. Ce test couvre aussi l'enregistrement « tout ou rien », que le plan jugeait impossible à tester.
- **Espaces en fin de ligne.** Quatre lignes d'origine avaient perdu des espaces invisibles pendant les modifications. Ils sont remis, pour que le diff ne montre que les vrais changements.

**Déploiement sur le site de test** (21/12/2026). Fichiers sauvegardés avant dans `/home/planastreadmin/backups/planastre/20261221-1449-v1.56/`. Copiés : `objet.class.php` et `version.php` (fins de ligne CRLF, comme sur le site). Vérifié : pas d'erreur de syntaxe, page « A propos » en v1.56, page Absences ouverte sans erreur avec un compte réel. Aucune absence n'a été créée sur le site de test pour cette vérification.

## Résultat des tests

| Après l'étape | Tests | Échecs | Commentaire |
|---|---|---|---|
| 1 | 131 | 36 | Les 36 échecs sont les failles de sécurité connues, laissées en place pour la v2. |
| 2 | 132 | 36 | Idem |
| 3 | 134 | 36 | Idem |
| 4 | 135 | 36 | Idem |
| 5 | 137 | 36 | Idem |
| 6 | 138 | 36 | Idem |
| 7 | 139 | 36 | Idem |
| 8 | 140 | 36 | Idem |
| 9 | 141 | 36 | Idem |
| 10 | 143 | 36 | Idem |
| 11 | 145 | 36 | Idem |
| 12 | 146 | 36 | Idem |
