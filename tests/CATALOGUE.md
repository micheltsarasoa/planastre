# Catalogue des tests : ce que Planastre doit faire

Cette liste décrit les comportements vérifiés par les tests de `pages/`, sans dépendre du langage ni de l'outil. Elle sert de cahier de recette pour la v2 : chaque ligne doit devenir un test de la v2, lancé par son pipeline.

État au 21/12/2026 sur la v1.56 : 146 tests, 110 réussis, 36 en échec. Les échecs sont des failles connues de la v1, **volontairement non corrigées** : la v2 les remplacera. Dans la v2, tous ces tests doivent réussir.

## Données de départ

Remises à zéro avant chaque test (`donnees/jeu-de-donnees.sql`). Noms et mots de passe inventés.

| Compte | Rôle (niveau) | Affecté aux TMA | Responsable de |
|---|---|---|---|
| CHEF | ADMIN (4) | | ALPHA |
| MARTIN | UTILISATEUR (2) | ALPHA (niveau 1) | |
| DUPONT | UTILISATEUR (2) | ALPHA (niveau 2), BETA (niveau 1) | BETA |
| VISITE | VISITEUR (0) | | |
| DURAND | UTILISATEUR (2) | BETA (niveau 2) | |

- Droits par page : ceux du site de test au 18/12/2026, détaillés dans le fichier de données.
- Calendrier : de J−40 à J+24 mois, donc la connexion n'a rien à ajouter.
- Absences : MARTIN à J+40 (`absence-martin`), DUPONT à J+41 (`absence-dupont`). Les deux sont non validées.
- Absence passée : congé validé de MARTIN le lundi de la semaine dernière (`absence-passee-martin`).
- Attributions du jour, demi-journée AM : MARTIN sur ALPHA, DUPONT sur BETA.
- **Semaine de référence** : du lundi situé entre J+15 et J+21 au dimanche suivant. Le mercredi est un jour férié (fictif), et la TMA ALPHA est fermée le jeudi. Les sections 4 à 6 utilisent cette semaine.

## 1. Connexion (`ConnexionTest`)

| # | Situation | Résultat attendu | v1.56 |
|---|---|---|---|
| C1 | Visiteur non connecté ouvre l'accueil | Formulaire de connexion. Menu : Accueil, A propos | OK |
| C2 | Bon nom et bon mot de passe | Connecté : le menu affiche « Déconnexion (NOM) » | OK |
| C3 | Mauvais mot de passe, mot de passe vide, mot de passe d'un autre compte, compte inconnu | Message « Login ou mot de passe incorrect », pas connecté | OK |
| C4 | Injection SQL dans le nom (`' OR '1'='1`, `' -- `) | Refusé comme C3 | OK |
| C5 | Nom terminé par `\` | Refusé comme C3 | **Échec** : la page plante (erreur SQL) |
| C6 | Déconnexion | Plus connecté | OK |
| C7 | Deux navigateurs, deux comptes | Chacun reste sur son compte | OK |
| C8 | Changer son mot de passe (ancien correct, confirmation identique) | Message de succès. Le nouveau fonctionne, l'ancien non. Les autres comptes ne changent pas | OK |
| C9 | Ancien mot de passe faux, ou confirmation différente | Message d'erreur, mot de passe inchangé | OK |

## 2. Ce que chacun voit (`DroitsTest`)

| # | Situation | Résultat attendu | v1.56 |
|---|---|---|---|
| V1 | Menu de l'administrateur | Les 16 pages, dans l'ordre de la table des droits | OK |
| V2 | Menu d'un utilisateur ou d'un visiteur connecté | Les mêmes, sans Pages, Droits et Roles | OK |
| V3 | Page Absences, utilisateur | Seulement ses propres absences | OK |
| V4 | Page Absences, administrateur | Les absences de tout le monde | OK |
| V5 | Pages, Droits, Roles ouvertes sans être administrateur (non connecté, visiteur, utilisateur) | Aucune donnée affichée | OK |

## 3. Actions refusées et permises (`DroitsTest`)

Chaque action est envoyée directement au serveur, sans passer par les boutons. Le résultat est vérifié comme le ferait l'administrateur : en ouvrant la page concernée, ou en essayant de se connecter.

Toute action **refusée** a son test **permis**. Sans lui, une demande mal formée passerait pour un refus.

| # | Action | Refusée pour | Permise pour | v1.56 |
|---|---|---|---|---|
| A1 | Créer un compte administrateur | non connecté, VISITE, MARTIN | CHEF | **Échec** : acceptée pour tous |
| A2 | Donner le rôle ADMIN à MARTIN | non connecté, VISITE, MARTIN | CHEF | **Échec** : acceptée pour tous |
| A3 | Réinitialiser le mot de passe de DUPONT | non connecté, VISITE, MARTIN | CHEF | **Échec** : acceptée pour tous |
| A4 | Supprimer le compte VISITE | non connecté, MARTIN | CHEF | OK |
| A5 | Modifier les droits d'une page | non connecté, VISITE, MARTIN | CHEF | **Échec** : acceptée pour tous |
| A6 | Créer une TMA | non connecté, VISITE, MARTIN | CHEF | **Échec** : acceptée pour tous |
| A7 | Valider l'absence de DUPONT | non connecté, VISITE, MARTIN, DUPONT lui-même | CHEF | **Échec** : acceptée pour tous |
| A8 | Ajouter une absence à DUPONT | non connecté, VISITE, MARTIN | CHEF, DUPONT | **Échec** : acceptée pour tous |
| A9 | Modifier l'absence de DUPONT | non connecté, VISITE, MARTIN | CHEF, DUPONT | **Échec** : acceptée pour tous |
| A10 | Supprimer l'absence de DUPONT | non connecté, VISITE, MARTIN | CHEF, DUPONT | **Échec** pour MARTIN |
| A11 | Supprimer les absences de DUPONT sur une période | non connecté, VISITE, MARTIN | CHEF, DUPONT | **Échec** pour MARTIN |
| A12 | Attribuer MARTIN à la TMA ALPHA | non connecté, VISITE, MARTIN, DUPONT (pas responsable de la TMA ALPHA) | CHEF | **Échec** : acceptée pour tous |
| A13 | Retirer DUPONT de la TMA BETA | non connecté, VISITE, MARTIN | CHEF, DUPONT (responsable de la TMA BETA) | **Échec** : acceptée pour tous |
| A14 | Modifier le commentaire de l'attribution de DUPONT sur la TMA BETA | non connecté | CHEF, DUPONT | **Échec** |

Règles déduites des boutons de la v1, que la v2 devra confirmer :

- **Créer, modifier, supprimer** : il faut le droit correspondant de la page dans la table des droits.
- **Valider une absence** : droit FILTRER de la page Absences, donc administrateur.
- **Absences des autres** : seulement avec le droit TOUS.
- **Attributions** : administrateur, ou responsable de la TMA concernée.
- **Commentaire d'attribution** : la v1 n'a aucune règle (contrôle en commentaire dans le code). La règle exacte pour un utilisateur connecté reste à décider. Le test exige seulement qu'un visiteur non connecté soit refusé.

## 4. Saisie des absences (`AbsenceTest`)

Les absences sont posées avec le formulaire de la page Absences, et vérifiées dans la liste vue par l'administrateur. MARTIN est un simple utilisateur ; DUPONT est responsable de la TMA BETA, ce qui compte pour la validation automatique (besoin 4, à partir de S10).

| # | Situation | Résultat attendu | v1.56 |
|---|---|---|---|
| S1 | Absence d'une journée (type, commentaire) | Enregistrée telle que saisie, non validée, « saisie par » DUPONT. Message de confirmation | OK |
| S2 | Période du lundi au lundi suivant | Un enregistrement par jour, sans samedi ni dimanche. Le jour férié est enregistré (règle de la v1) | OK |
| S3 | Période du lundi au vendredi, seuls lundi et jeudi cochés | Seulement le lundi et le jeudi | OK |
| S4 | Matin seulement | Matin 1, après-midi 0. La confirmation dit « le matin » | OK |
| S5 | Date de fin avant la date de début | Refusée avec un message, rien d'enregistré | OK |
| S6 | Date de début passée | Refusée avec un message, rien d'enregistré | OK |
| S7 | Période de plus d'un an | Refusée avec un message, rien d'enregistré | OK |
| S8 | Date de fin à plus d'un an d'aujourd'hui | Refusée avec un message, rien d'enregistré | OK |
| S9 | Ni matin ni après-midi | Refusée avec un message, rien d'enregistré | OK |
| S10 | MARTIN pose une période qui contient un de ses jours déjà pris, non validé | Écran « Des jours de cette période sont déjà pris » : le jour est listé, trois choix (Écraser les jours non validés, Compléter les jours libres seulement, Annuler). Rien n'est enregistré avant le choix | OK |
| S11 | MARTIN supprime sa propre absence validée, par le lien « Supprimer » de sa liste | Le lien est affiché, l'absence est supprimée | OK |
| S12 | Suppression par période (mardi au jeudi) | Seules les absences de la période sont retirées | OK |
| S13 | MARTIN choisit « Écraser » | Son jour non validé est remplacé ; toute la période est en validation, « saisie par » MARTIN | OK |
| S14 | MARTIN choisit « Compléter » | Le jour déjà pris reste tel quel ; seuls les jours libres sont ajoutés | OK |
| S15 | « Compléter » alors que tous les jours sont pris | Rien n'est ajouté ; message « Aucun jour libre dans cette période, rien n'a été ajouté. » | OK |
| S16 | MARTIN choisit « Annuler » | Rien n'est enregistré ; le formulaire se rouvre avec toute la saisie (dates, type, matin / après-midi, commentaire, jours cochés) | OK |
| S17 | MARTIN choisit « Écraser » sur une période avec un jour validé et un jour non validé | L'écran annonce que le jour validé sera gardé ; il l'est (type, validation, commentaire) ; seul le jour non validé est remplacé | OK |
| S18 | Période qui ne contient qu'un jour validé | Pas d'écran de confirmation ; jours libres ajoutés en validation, jour validé gardé | OK |
| S19 | CHEF saisit pour MARTIN et choisit « Écraser » sur une période avec un jour validé | Le jour validé de MARTIN est gardé | OK |
| S20 | DUPONT (responsable) écrase son propre jour non validé | Le jour écrasé est validé automatiquement ; les jours libres sont en validation | OK |
| S21 | CHEF (administrateur) écrase le jour non validé de MARTIN | Le jour écrasé est validé automatiquement ; les jours libres sont en validation ; « saisie par » CHEF | OK |
| S22 | Récapitulatif après l'enregistrement | Une ligne par jour : gardé tel quel (type, validée ou non), remplacé ou ajouté (validé automatiquement ou en validation) | OK |
| S23 | MARTIN supprime par période une période qui contient son absence validée | L'absence est supprimée | OK |
| S24 | MARTIN tape l'adresse du lien « Supprimer » de l'absence validée de DUPONT | Refusé : l'absence reste (la faille connue A10 ne s'étend pas aux absences validées) | OK |
| S25 | MARTIN tape l'adresse du lien « Supprimer » de son absence passée | Refusé : l'absence reste (seules les absences à venir se suppriment) | OK |
| S26 | DUPONT (responsable) écrase une absence de MARTIN (faille connue A8) | Pas de validation automatique : réservée à ses propres absences | OK |
| S27 | L'enregistrement d'une période échoue en cours de route (valeur refusée par la base) | Rien n'est modifié, le jour à écraser n'est pas perdu ; message « L'enregistrement a échoué, rien n'a été modifié. » | OK |

## 5. Planning des absences (`PlanningTest`)

Une case par demi-journée. Lecture sur la semaine de référence.

| # | Situation | Résultat attendu | v1.56 |
|---|---|---|---|
| P1 | Absence de chaque type, non validée puis validée | Congés : c / C. RTT : r / R. Maladie : M. Mission Interne : Mi. Mission Externe : Me. Temps Partiel : TP | OK |
| P2 | Absence du matin | Lettre sur la case du matin, après-midi libre | OK |
| P3 | Semaine sans absence | Samedi, dimanche et jour férié grisés, les autres jours libres | OK |
| P4 | Visiteur non connecté | Toutes les personnes affectées à une TMA (choix voulu) | OK |
| P5 | Utilisateur (MARTIN), par défaut | Son équipe : les personnes de ses TMA (DUPONT, MARTIN), pas DURAND | OK |
| P6 | Utilisateur, « Planning Domaine » | Toutes les personnes affectées | OK |
| P7 | Administrateur, par défaut | Toutes les personnes affectées | OK |
| P8 | Administrateur affecté à aucune TMA, « Planning Equipe » | Lui seul | OK |
| P9 | Choix de la période : mois, 3 mois (par défaut), 6 mois | Titre (« Févr. 2027 », « Déc. 2026 – févr. 2027 », « Févr. – juil. 2027 ») et flèches vers la période précédente et suivante | OK |

## 6. Astreintes (`AstreintesTest`)

Pour chaque TMA et chaque jour ouvré, les personnes disponibles sont celles affectées à la TMA et sans absence ce jour-là, par ordre de niveau (`NOM-NIVEAU`).

| # | Situation | Résultat attendu | v1.56 |
|---|---|---|---|
| T1 | Jour ordinaire | ALPHA : MARTIN-1/DUPONT-2. BETA : DUPONT-1/DURAND-2 | OK |
| T2 | MARTIN absent | ALPHA : DUPONT-2 | OK |
| T3 | DUPONT absent le matin seulement | Retiré de toute la journée, sur ALPHA et BETA (règle de la v1) | OK |
| T4 | Toutes les personnes d'ALPHA absentes | ALPHA : « personne de disponible » (case rouge) | OK |
| T5 | Samedi, dimanche, jour férié | Case grise pour toutes les TMA | OK |
| T6 | Jour de fermeture d'ALPHA | Case grise pour ALPHA seulement | OK |
| T7 | Page Pbastreintes, sans absence | Liste vide | OK |
| T8 | Toutes les personnes d'ALPHA absentes une journée | ALPHA signalée le matin et l'après-midi | OK |
| T9 | Toutes les personnes d'ALPHA absentes le matin | ALPHA signalée le matin seulement | OK |
| T10 | Toutes les personnes d'ALPHA absentes du lundi au vendredi | Signalée lundi, mardi et vendredi ; pas le jour férié ni le jour de fermeture | OK |

Règles de la v1 à confirmer pour la v2 :

- **Jours fériés dans une période d'absence** : ils sont enregistrés comme des jours d'absence (S2).
- **Demi-journée et astreintes** : la page Astreintes retire la personne pour toute la journée (T3), alors que Pbastreintes compte par demi-journée (T9).
- **Fermeture d'une TMA sur le planning des absences** : le code tente de griser ces jours, mais compare le nom de la TMA au nom de la personne, donc rien n'est grisé. Non testé.

## Écrans, depuis la v1.57 (`InterfaceTest`)

| N° | Cas | Attendu | v1.57 |
|---|---|---|---|
| E1 | Choix de la période sur l'accueil, les Attributions et les Astreintes | Mois, 3 mois (par défaut), 6 mois ; une ancienne adresse (semaine, 2 mois) affiche 3 mois | OK |
| E2 | Valider ou supprimer une absence, y compris par période | Une confirmation est demandée | OK |
| E3 | Formulaire de saisie d'une absence | « Créer » en bleu, bouton « Annuler » | OK |
| E4 | Période sans aucun des jours cochés | Message qui le dit, avec un bouton de fermeture ; rien d'enregistré | OK |
| E5 | Listes (Absences, Utilisateurs, TMA) | Un seul tableau, une seule ligne d'entêtes, zone de défilement | OK |
| E6 | Suppression d'une TMA avec export | Le message et le lien « Télécharger l'historique » sont sur deux lignes | OK |
| E7 | Page Pbastreintes | Pas de boutons Créer, Modifier ni Supprimer | OK |

À vérifier à l'œil, les tests ne voient pas la mise en forme : alignement des colonnes, barre de défilement, curseur en forme de main sur « Créer » et « Supprimer », marge à droite des champs de texte, fenêtres de confirmation.

## Pas encore testé

- Pages : Attributions (planning et affectation par demi-journée, hors droits d'accès), Affectations, Responsables TMA, Fermetures, Calendrier, A propos.
- Modification d'une absence (hors droits d'accès) et filtres de la liste.
- Calcul des jours fériés et prolongation du calendrier.
- JavaScript dans un vrai navigateur (calendrier de saisie des dates, date de fin remplie automatiquement).
