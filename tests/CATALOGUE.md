# Catalogue des tests : ce que Planastre doit faire

Cette liste décrit les comportements vérifiés par les tests de `pages/`, sans dépendre du langage ni de l'outil. Elle sert de cahier de recette pour la v2 : chaque ligne doit devenir un test de la v2, lancé par son pipeline.

État au 21/12/2026 sur la v1.54 : 83 tests, 47 réussis, 36 en échec. Les échecs sont des failles connues de la v1, **volontairement non corrigées** : la v2 les remplacera. Dans la v2, tous ces tests doivent réussir.

## Données de départ

Remises à zéro avant chaque test (`donnees/jeu-de-donnees.sql`). Noms et mots de passe inventés.

| Compte | Rôle (niveau) | Affecté aux TMA | Responsable de |
|---|---|---|---|
| CHEF | ADMIN (4) | | ALPHA |
| MARTIN | UTILISATEUR (2) | ALPHA (niveau 1) | |
| DUPONT | UTILISATEUR (2) | ALPHA (niveau 2), BETA (niveau 1) | BETA |
| VISITE | VISITEUR (0) | | |

- Droits par page : ceux du site de test au 18/12/2026, détaillés dans le fichier de données.
- Calendrier : de J−40 à J+24 mois, donc la connexion n'a rien à ajouter.
- Absences : MARTIN à J+40 (`absence-martin`), DUPONT à J+41 (`absence-dupont`). Les deux sont non validées.
- Attributions du jour, demi-journée AM : MARTIN sur ALPHA, DUPONT sur BETA.

## 1. Connexion (`ConnexionTest`)

| # | Situation | Résultat attendu | v1.54 |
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

| # | Situation | Résultat attendu | v1.54 |
|---|---|---|---|
| V1 | Menu de l'administrateur | Les 16 pages, dans l'ordre de la table des droits | OK |
| V2 | Menu d'un utilisateur ou d'un visiteur connecté | Les mêmes, sans Pages, Droits et Roles | OK |
| V3 | Page Absences, utilisateur | Seulement ses propres absences | OK |
| V4 | Page Absences, administrateur | Les absences de tout le monde | OK |
| V5 | Pages, Droits, Roles ouvertes sans être administrateur (non connecté, visiteur, utilisateur) | Aucune donnée affichée | OK |

## 3. Actions refusées et permises (`DroitsTest`)

Chaque action est envoyée directement au serveur, sans passer par les boutons. Le résultat est vérifié comme le ferait l'administrateur : en ouvrant la page concernée, ou en essayant de se connecter.

Toute action **refusée** a son test **permis**. Sans lui, une demande mal formée passerait pour un refus.

| # | Action | Refusée pour | Permise pour | v1.54 |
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

## Pas encore testé

- Pages : Astreintes, Pbastreintes, Affectations, Responsables TMA, Fermetures, Calendrier, A propos.
- Calcul des jours fériés et prolongation du calendrier.
- JavaScript dans un vrai navigateur (calendrier de saisie des dates).
