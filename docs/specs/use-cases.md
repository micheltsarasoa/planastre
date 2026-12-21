# Planastre v2 — Use cases

Ce document recense ce que chaque utilisateur peut faire dans Planastre v2, et comment il le fait : quel écran ouvrir, quel bouton cliquer, quelle carte manipuler, ce qui s'affiche ensuite.

## Sources et conventions

- **Maquette** : le canvas [Planastre — Refonte UI](https://claude.ai/artifact/6ca93k6maigUh7bZBC8zos), référencé dans `design/README.md`. Les numéros d'écran (1 à 13) sont ceux du canvas.
- **Spécification** : [docs/specs/specification-fonctionnelle.md](specification-fonctionnelle.md). Les renvois « §4.5 » pointent vers ses sections.
- **Flux principal** : il suit ce que l'utilisateur clique dans le canvas. Quand la spécification décide autre chose, un encadré **Écart spec** décrit le comportement retenu par la spec.
- **Statut maquette**, en tête de chaque fiche :
  - **Câblé** : le parcours fonctionne dans le canvas.
  - **Partiellement câblé** : certains champs ou boutons sont dessinés mais ne réagissent pas.
  - **Non câblé** : l'écran montre le point d'entrée, mais rien ne se passe au clic. Le scénario décrit la cible, d'après le libellé et la spec.
  - **Pas encore maquetté** : écart du §9 de la spec, sans écran. Le scénario décrit la cible en texte.
- **Données d'exemple** : celles du canvas. Aujourd'hui = lundi 19 octobre 2026. Les trigrammes (TBE, CLE…) sont les identifiants SPC.
- **Format des fiches** : fiche complète (acteurs, déclencheur, préconditions, garanties, scénario nominal, extensions, règles, données, fréquence).

## Acteurs

| Acteur | Qui | Persona du canvas |
| --- | --- | --- |
| Utilisateur non connecté | N'importe quelle personne qui arrive sur Planastre avant de s'identifier. Après connexion, elle devient Collaborateur, Responsable de TMA ou Admin. | — (identifiant pré-rempli « CLE ») |
| Collaborateur | Membre d'une ou plusieurs TMA (ou pas encore affecté). Déclare ses absences, suit ses astreintes. | Thomas Bernard (TBE), Finance 3e et Logistique 3e. Bastien Marchand (BMA), nouveau, sans TMA. |
| Responsable de TMA | Collaborateur nommé responsable d'une ou plusieurs TMA (§3). Ses droits étendus valent sur ces TMA seulement. Il peut faire tout ce que fait un Collaborateur. | JMO, RBO, SPE, OFA (2 TMA chacun). Claire Lefèvre pour Finance, RH, Portail Client, Logistique et Paie. |
| Admin | Gère les comptes, les TMA, les responsables, le temps partiel et les paramètres. A les droits de Responsable sur toutes les TMA. | Claire Lefèvre (CLE), « Administratrice ». |

Trois rôles seulement (§3, §10). Le rôle « Visiteur » du canvas n'est pas retenu : voir l'annexe [Corrections à apporter au canvas](#annexe-b--corrections-à-apporter-au-canvas).

Répartition Responsable / Admin : le canvas n'a qu'une persona d'encadrement, Claire Lefèvre, qui est à la fois Admin et responsable de 5 TMA. Les use cases sont attribués selon la matrice du §3 : ce qu'un responsable fait sur ses TMA est rangé sous **Responsable de TMA**, avec l'Admin en acteur secondaire « sur toutes les TMA » ; ce qui est réservé à l'Admin est rangé sous **Admin**.

## Index

| ID | Use case | Acteur principal | Écran | Lot | Maquette |
| --- | --- | --- | --- | --- | --- |
| UC-01 | [Se connecter](#uc-01--se-connecter) | Non connecté | 1 | 1 | Non câblé |
| UC-02 | [Récupérer l'accès après un oubli de mot de passe](#uc-02--récupérer-laccès-après-un-oubli-de-mot-de-passe) | Non connecté | 1 | 1 | Non câblé |
| UC-03 | [Naviguer et replier le menu latéral](#uc-03--naviguer-et-replier-le-menu-latéral) | Tous les connectés | tous | 1 | Câblé |
| UC-04 | [Changer de thème](#uc-04--changer-de-thème) | Tous les connectés | tous | 1 | Câblé |
| UC-05 | [Ouvrir le menu du profil](#uc-05--ouvrir-le-menu-du-profil) | Tous les connectés | tous | 2 | Câblé |
| UC-06 | [Se déconnecter](#uc-06--se-déconnecter) | Tous les connectés | tous | 1 | Câblé |
| UC-07 | [Consulter le planning](#uc-07--consulter-le-planning) | Tous les connectés | 2, 8 | 1 | Câblé |
| UC-08 | [Savoir qui appeler sur chaque TMA](#uc-08--savoir-qui-appeler-sur-chaque-tma) | Tous les connectés | 11 | 1 | Câblé |
| UC-09 | [Consulter et trier ses notifications](#uc-09--consulter-et-trier-ses-notifications) | Tous les connectés | 12 | 2 | Câblé |
| UC-10 | [Déclarer une absence pour soi](#uc-10--déclarer-une-absence-pour-soi) | Collaborateur | 3 | 1 | Partiellement câblé |
| UC-11 | [Suivre ses absences](#uc-11--suivre-ses-absences) | Collaborateur | 13 | 2 | Câblé |
| UC-12 | [Annuler sa demande en attente](#uc-12--annuler-sa-demande-en-attente) | Collaborateur | 13 | 2 | Câblé |
| UC-13 | [Demander l'annulation d'une absence validée](#uc-13--demander-lannulation-dune-absence-validée) | Collaborateur | 13, détail d'absence | 1 | Pas encore maquetté |
| UC-14 | [Savoir quand on peut être appelé](#uc-14--savoir-quand-on-peut-être-appelé) | Collaborateur | 13 | 2 | Câblé |
| UC-15 | [Accepter ou refuser un renfort proposé](#uc-15--accepter-ou-refuser-un-renfort-proposé) | Collaborateur | e-mail, 12, 13 | 1 | Pas encore maquetté |
| UC-16 | [Consulter son profil et changer son mot de passe](#uc-16--consulter-son-profil-et-changer-son-mot-de-passe) | Collaborateur | 13 | 2 | Partiellement câblé |
| UC-17 | [Piloter ses TMA depuis l'accueil](#uc-17--piloter-ses-tma-depuis-laccueil) | Responsable | 10 | 2 | Câblé |
| UC-18 | [Valider une demande depuis l'accueil](#uc-18--valider-une-demande-depuis-laccueil) | Responsable | 10 | 2 | Câblé |
| UC-19 | [Valider des demandes d'absence](#uc-19--valider-des-demandes-dabsence) | Responsable | 4 | 1 | Câblé |
| UC-20 | [Refuser des demandes d'absence](#uc-20--refuser-des-demandes-dabsence) | Responsable | 4 | 1 | Partiellement câblé |
| UC-21 | [Annuler sa dernière décision](#uc-21--annuler-sa-dernière-décision) | Responsable | 4, 10 | 1 | Câblé |
| UC-22 | [Consulter l'historique des décisions](#uc-22--consulter-lhistorique-des-décisions) | Responsable | 4 | 1 | Câblé |
| UC-23 | [Déclarer une absence pour un collaborateur](#uc-23--déclarer-une-absence-pour-un-collaborateur) | Responsable | 3 | 1 | Partiellement câblé |
| UC-24 | [Consulter le détail d'une absence et l'annuler](#uc-24--consulter-le-détail-dune-absence-et-lannuler) | Responsable | 2, 4 | 1 | Pas encore maquetté |
| UC-25 | [Traiter une demande d'annulation](#uc-25--traiter-une-demande-dannulation) | Responsable | 4 | 1 | Pas encore maquetté |
| UC-26 | [Analyser la couverture d'astreinte](#uc-26--analyser-la-couverture-dastreinte) | Responsable | 5 | 1 | Câblé |
| UC-27 | [Ajouter un renfort sur un trou](#uc-27--ajouter-un-renfort-sur-un-trou) | Responsable | 6 | 1 | Câblé |
| UC-28 | [Retirer un renfort](#uc-28--retirer-un-renfort) | Responsable | 6 | 1 | Partiellement câblé |
| UC-29 | [Régler l'ordre d'escalade d'une TMA](#uc-29--régler-lordre-descalade-dune-tma) | Responsable | 9 | 1 | Câblé |
| UC-30 | [Régler le calendrier d'astreinte et les jours fériés](#uc-30--régler-le-calendrier-dastreinte-et-les-jours-fériés) | Responsable | 9 | 1 | Câblé |
| UC-31 | [Gérer les fermetures d'une TMA](#uc-31--gérer-les-fermetures-dune-tma) | Responsable | 9 | 1 | Câblé |
| UC-32 | [Gérer la liste des renforts possibles](#uc-32--gérer-la-liste-des-renforts-possibles) | Responsable | 9 | 1 | Pas encore maquetté |
| UC-33 | [Exporter en CSV](#uc-33--exporter-en-csv) | Responsable | 2, 5 | 1 | Pas encore maquetté |
| UC-34 | [Désigner les responsables d'une TMA](#uc-34--désigner-les-responsables-dune-tma) | Admin | 9 | 1 | Câblé |
| UC-35 | [Créer une TMA](#uc-35--créer-une-tma) | Admin | 9 | 1 | Non câblé |
| UC-36 | [Rechercher et filtrer les utilisateurs](#uc-36--rechercher-et-filtrer-les-utilisateurs) | Admin | 7 | 1 | Partiellement câblé |
| UC-37 | [Créer un compte utilisateur](#uc-37--créer-un-compte-utilisateur) | Admin | 7 | 1 | Non câblé |
| UC-38 | [Modifier le profil et le rôle d'un utilisateur](#uc-38--modifier-le-profil-et-le-rôle-dun-utilisateur) | Admin | 7 | 1 | Non câblé |
| UC-39 | [Réinitialiser le mot de passe d'un utilisateur](#uc-39--réinitialiser-le-mot-de-passe-dun-utilisateur) | Admin | 7 | 1 | Non câblé |
| UC-40 | [Désactiver un compte](#uc-40--désactiver-un-compte) | Admin | 7 | 1 | Non câblé |
| UC-41 | [Consulter la matrice des rôles et droits](#uc-41--consulter-la-matrice-des-rôles-et-droits) | Admin | 7 | 1 | Câblé |
| UC-42 | [Saisir un temps partiel](#uc-42--saisir-un-temps-partiel) | Admin | 3 | 1 | Partiellement câblé |
| UC-43 | [Régler les types d'absence et les délais de prévenance](#uc-43--régler-les-types-dabsence-et-les-délais-de-prévenance) | Admin | 7 | 1 | Pas encore maquetté |
| UC-44 | [Consulter le journal de paramétrage](#uc-44--consulter-le-journal-de-paramétrage) | Admin | 7 | 1 | Pas encore maquetté |

Lot 2 : écrans 10, 12 et 13, et les entrées du menu du profil qui y mènent (§5.0, §6).

---

## A. Utilisateur non connecté

### UC-01 · Se connecter

| | |
| --- | --- |
| **Acteur principal** | Utilisateur non connecté |
| **Écran** | 1 · Connexion (`Connexion.dc.html`) |
| **Lot** | 1 |
| **Maquette** | Non câblé : le bouton « Se connecter », l'œil et la case à cocher ne réagissent pas |
| **Déclencheur** | L'utilisateur ouvre Planastre, ou y revient après « Se déconnecter » (UC-06) |
| **Fréquence** | Quotidienne, sauf si « Rester connecté » est coché |

**Objectif** : entrer dans Planastre avec son identifiant SPC à trois lettres.

**Préconditions** : l'utilisateur a un compte actif, créé par l'Admin (UC-37).

**Garanties minimales** : un échec ne dit pas si c'est l'identifiant ou le mot de passe qui est faux.

**Garanties en cas de succès** : l'utilisateur est connecté et arrive sur sa page d'accueil.

**Scénario nominal**
1. L'écran « Connexion » s'affiche : « Connectez-vous avec votre identifiant SPC à trois lettres. »
2. L'utilisateur saisit son identifiant dans le champ « Identifiant ». La saisie passe en majuscules (ex. « TBE »).
3. Il saisit son mot de passe dans « Mot de passe ».
4. Il laisse cochée, ou décoche, la case « Rester connecté sur cet ordinateur » (cochée par défaut).
5. Il clique « Se connecter ».
6. Planastre ouvre sa page d'arrivée :
   - lot 1 : Planning (écran 2) pour tous ;
   - lot 2 : Accueil (écran 10) pour un Responsable ou l'Admin, Mon espace (écran 13) pour un Collaborateur.

**Extensions**
- 3a. L'utilisateur veut vérifier sa saisie : il clique l'œil « Afficher le mot de passe ». Le mot de passe s'affiche en clair.
- 5a. Identifiant inconnu, mot de passe faux ou compte désactivé : le message « Identifiant ou mot de passe incorrect » s'affiche, sans préciser lequel. L'utilisateur recommence à l'étape 2.
- 5b. L'utilisateur a oublié son mot de passe : UC-02.

**Règles métier** : identifiant unique de trois lettres (§5.8, §8). Un compte désactivé ne peut plus se connecter (§5.8). Critères d'acceptation : §5.1.

**Données du canvas** : identifiant pré-rempli « CLE ». La colonne de droite est une illustration décorative (semaine du 19 au 23 octobre, TMA Finance, RH, Portail Client).

> **Point ouvert (§10)** : verrouillage après plusieurs échecs et durée de « Rester connecté » à définir. Aucun état d'erreur n'est dessiné dans le canvas.

---

### UC-02 · Récupérer l'accès après un oubli de mot de passe

| | |
| --- | --- |
| **Acteur principal** | Utilisateur non connecté |
| **Acteurs secondaires** | Admin (envoie le lien, UC-39) |
| **Écran** | 1 · Connexion |
| **Lot** | 1 |
| **Maquette** | Non câblé : le lien « Mot de passe oublié ? » pointe vers une ancre inexistante |
| **Déclencheur** | L'utilisateur ne se souvient plus de son mot de passe |
| **Fréquence** | Rare |

**Objectif** : retrouver l'accès à Planastre.

**Préconditions** : l'utilisateur a un compte actif et une adresse e-mail renseignée.

**Garanties en cas de succès** : l'utilisateur reçoit un lien de réinitialisation à durée limitée et choisit un nouveau mot de passe.

**Scénario nominal**
1. Sur l'écran « Connexion », l'utilisateur clique « Mot de passe oublié ? ».
2. Planastre lui indique que l'Admin envoie un lien de réinitialisation.
3. L'utilisateur contacte l'Admin, qui réinitialise le mot de passe (UC-39).
4. L'utilisateur reçoit l'e-mail « Réinitialisation du mot de passe », avec un lien à durée limitée (§7).
5. Il ouvre le lien, choisit un nouveau mot de passe et revient à UC-01.

**Règles métier** : au lot 1, ce lien est le seul moyen de changer son mot de passe. Le changement libre arrive avec « Mon compte » au lot 2 (UC-16, §5.1).

---

## B. Tous les utilisateurs connectés

Ces use cases valent pour le Collaborateur, le Responsable de TMA et l'Admin (cadre commun, §5.0).

### UC-03 · Naviguer et replier le menu latéral

| | |
| --- | --- |
| **Acteur principal** | Tout utilisateur connecté |
| **Écran** | Barre latérale de tous les écrans connectés |
| **Lot** | 1 |
| **Maquette** | Câblé, sauf « Rechercher » (voir annexe A) |
| **Déclencheur** | L'utilisateur veut changer d'écran ou gagner de la place |
| **Fréquence** | Permanente |

**Objectif** : aller d'un écran à l'autre, et réduire le menu quand on a besoin de largeur (grilles du Planning, de la Couverture).

**Préconditions** : l'utilisateur est connecté.

**Garanties en cas de succès** : l'écran choisi s'ouvre ; l'entrée correspondante est surlignée dans le menu.

**Scénario nominal**
1. La barre latérale affiche le logo « planastre », le bouton de repli à gauche du logo et les entrées de navigation de son rôle :
   - Collaborateur, groupe « Mon espace » : « Mon espace », « Planning », « Astreintes », « Absences » ;
   - Responsable et Admin, groupe « Planification » : « Accueil », « Planning », « Astreintes », « Absences », « À valider » (badge du nombre de demandes), « Couverture » (badge rouge du nombre de trous à 30 jours), « Renforts » ; groupe « Paramètres » : « TMA et calendriers », et pour l'Admin seulement « Utilisateurs et droits ».
2. L'utilisateur clique une entrée : l'écran s'ouvre.
3. Pour gagner de la place, il clique le bouton « Replier le menu ». La barre passe de 232 px à 64 px : il ne reste que les icônes, un trait fin remplace chaque titre de groupe, le nom d'une entrée s'affiche au survol.
4. Il clique « Déplier le menu » pour retrouver la barre complète.

**Extensions**
- 3a. Le menu du profil était ouvert : le repli le ferme.

**Règles métier** : un droit refusé masque l'action à l'écran (§3). Badge « À valider » : demandes en attente du périmètre. Badge « Couverture » : trous des 30 prochains jours, aujourd'hui compris (§4.2).

> **Écart canvas** : la navigation admin s'affiche sur presque tous les écrans, même pour un Collaborateur, et les badges « 4 » et « 3 » sont figés sauf sur l'Accueil. Le lien « Absences » ouvre directement la saisie d'une absence.

---

### UC-04 · Changer de thème

| | |
| --- | --- |
| **Acteur principal** | Tout utilisateur connecté |
| **Écran** | En-tête de tous les écrans connectés |
| **Lot** | 1 |
| **Maquette** | Câblé (le lien ouvre la variante claire ou sombre de l'écran) |
| **Déclencheur** | Préférence visuelle de l'utilisateur |
| **Fréquence** | Rare |

**Objectif** : passer du thème sombre au thème clair, ou l'inverse.

**Scénario nominal**
1. Dans l'en-tête, l'utilisateur clique le bouton de thème, libellé « Passer au thème clair » (ou « Passer au thème sombre »).
2. L'écran passe dans l'autre thème sans changer de page ni perdre les filtres.
3. Le choix est conservé aux connexions suivantes.

**Règles métier** : critère d'acceptation du §5.0. Le libellé dit le thème actuel et l'action (« Thème sombre (passer au thème clair) »).

---

### UC-05 · Ouvrir le menu du profil

| | |
| --- | --- |
| **Acteur principal** | Tout utilisateur connecté |
| **Écran** | Pied de la barre latérale |
| **Lot** | 2 pour les trois entrées (masquées au lot 1) |
| **Maquette** | Câblé |
| **Déclencheur** | L'utilisateur veut accéder à son compte, ses absences ou ses notifications |
| **Fréquence** | Hebdomadaire |

**Objectif** : atteindre ses écrans personnels depuis n'importe quelle page.

**Scénario nominal**
1. En bas de la barre latérale, l'utilisateur clique sur son avatar, son nom et son rôle.
2. Le « Menu du profil » s'ouvre : en-tête « Nom », « Rôle · identifiant », puis « Mon compte », « Mes absences », « Préférences de notifications », et « Se déconnecter » en rouge.
3. Il clique une entrée :
   - « Mon compte » ouvre Mon espace sur l'onglet « Mon compte » (UC-16) ;
   - « Mes absences » ouvre Mon espace sur l'onglet « Mes absences » (UC-11) ;
   - « Préférences de notifications » ouvre le panneau Notifications (UC-09) ;
   - « Se déconnecter » : UC-06.

**Extensions**
- 2a. L'utilisateur clique ailleurs ou appuie sur Échap : le menu se ferme (§5.0).

> **Écart canvas** : le menu ne se ferme qu'en recliquant le profil ou en repliant la barre. Hors de l'écran 13, « Mon compte » et « Mes absences » ouvrent Mon espace sans choisir l'onglet, et toujours celui de Thomas Bernard.

> **Point ouvert (§10)** : il n'existe pas d'écran de préférences. L'entrée ouvre le panneau Notifications. À décider : choix par événement du §7 (e-mail, panneau) ou retrait de l'entrée.

---

### UC-06 · Se déconnecter

| | |
| --- | --- |
| **Acteur principal** | Tout utilisateur connecté |
| **Écran** | Pied de la barre latérale, ou menu du profil |
| **Lot** | 1 |
| **Maquette** | Câblé (retour à l'écran Connexion) |
| **Déclencheur** | L'utilisateur a fini, ou quitte un poste partagé |
| **Fréquence** | Quotidienne |

**Objectif** : fermer sa session.

**Scénario nominal**
1. L'utilisateur clique l'icône « Se déconnecter » à côté de son profil (visible menu déplié ou replié), ou l'entrée « Se déconnecter » du menu du profil.
2. La session se ferme et l'écran Connexion s'affiche (UC-01).

**Garanties en cas de succès** : « Retour » dans le navigateur ne rouvre aucun écran connecté (§5.0).

---

### UC-07 · Consulter le planning

| | |
| --- | --- |
| **Acteur principal** | Tout utilisateur connecté |
| **Écran** | 2 · Planning (`Main.dc.html`) ; 8 · Planning vide (`Planning-vide.dc.html`) |
| **Lot** | 1 |
| **Maquette** | Câblé (filtres, échelle, période). Les cases de la grille ne sont pas cliquables |
| **Déclencheur** | L'utilisateur veut voir qui est absent et si chaque TMA reste couverte |
| **Fréquence** | Quotidienne |

**Objectif** : voir les absences de chacun et la couverture de chaque TMA sur deux mois, demi-journée par demi-journée.

**Préconditions** : l'utilisateur est connecté. Tous les rôles voient toutes les TMA (§3).

**Garanties en cas de succès** : la grille montre la période et les TMA choisies ; les trous sont signalés.

**Scénario nominal**
1. L'utilisateur clique « Planning » dans la barre latérale.
2. L'écran « Planning » s'affiche : « Octobre – novembre 2026 · 61 jours · 53 collaborateurs ». La grille a une ligne par collaborateur (trigramme, nom, TMA) et deux demi-cases par jour.
3. Sous la barre d'outils, un bandeau résume les trous, par exemple « TMA RH sans astreinte — mar. 20 oct., toute la journée », suivi des autres trous et d'une note « Trou si validé : TMA Logistique, jeu. 29 oct. → ven. 30 oct. (4 ½ j) ».
4. Pour restreindre l'affichage, il clique le bouton « Toutes les TMA ». Le panneau « Filtrer par TMA » s'ouvre :
   - il coche ou décoche des TMA ; les TMA avec un trou portent un badge « 2 ½ j » ;
   - ou il clique « Avec trou » pour ne garder que les TMA qui ont un trou ;
   - ou « Toutes » pour tout réafficher ;
   - puis « Fermer » (ou clic hors du panneau).
5. Le bouton prend le libellé du filtre (« TMA Finance », « 3 TMA »). Une pastille rouge signale qu'une TMA filtrée a un trou.
6. Il choisit l'échelle « Semaine », « Mois » ou « 2 mois » (défaut). En Semaine et en Mois, les cases affichent la lettre du type d'absence.
7. Il navigue avec « Période précédente » / « Période suivante », ou revient au jour courant avec « Aujourd'hui ».
8. Il survole une case pour lire le détail, par exemple « TBE · congés · lun. 26 oct. matin (en attente) », ou une barre de couverture : « mar. 20 oct. matin : trou, aucun disponible (TMA RH) ».

**Extensions**
- 3a. Aucun trou : « Aucun trou sur la période : astreinte assurée sur toutes les demi-journées » (complété par « pour la TMA X » ou « pour les N TMA sélectionnées »).
- 3b. Responsable de la TMA concernée : le bandeau propose « Ajouter un renfort », qui ouvre Renforts (UC-27).
- 4a. Toutes les TMA décochées : « Aucune TMA sélectionnée » / « Cochez au moins une TMA dans le filtre pour afficher ses collaborateurs et sa couverture d'astreinte. » Le bouton « Afficher toutes les TMA » rétablit l'affichage.
- 2a. Nouveau collaborateur sans TMA ni absence (écran 8, Bastien Marchand) : le filtre et la couverture sont masqués ; l'état vide « Votre planning est vide » / « Vous n'avez encore ni absence ni TMA. Dès que votre responsable vous affecte à une TMA, vos astreintes apparaissent ici. Vos absences, elles, peuvent déjà être déclarées. » propose « Déclarer une absence » (UC-10).
- 8a. Responsable ou Admin : il exporte la période filtrée en CSV (UC-33, pas encore maquetté).
- 8b. Clic sur une absence : détail de l'absence (UC-24, pas encore maquetté).

**Règles métier**
- Lecture de la grille (§5.2) : lettre du type et teinte (bleu absence, sarcelle mission interne, orange mission externe) ; demande en attente hachurée ; jour sans astreinte et TMA fermée grisés.
- Bande « Couverture d'astreinte » : hauteur = nombre de disponibles ; ambre = une seule personne ; rose pleine hauteur = trou ; hachures roses = trou si validé (§4.1, §4.2).
- Critères d'acceptation : §5.2.

**Données du canvas** : trous RH le 20 oct. (2 ½ j), Portail Client le 28 oct. après-midi (1 ½ j), Paie le 17 nov. (2 ½ j) ; trou si validé Logistique les 29 et 30 oct. (demandes de TBE et EVI).

> **Écart canvas** : la plage est bornée à octobre et novembre 2026 ; en vue « 2 mois », les deux flèches sont désactivées. La ligne de Claire Lefèvre et celle de BMA disparaissent dès qu'un filtre TMA est posé.

---

### UC-08 · Savoir qui appeler sur chaque TMA

| | |
| --- | --- |
| **Acteur principal** | Tout utilisateur connecté |
| **Écran** | 11 · Astreintes (`Astreintes.dc.html`) |
| **Lot** | 1 |
| **Maquette** | Câblé |
| **Déclencheur** | Un incident survient, ou l'utilisateur prépare la semaine |
| **Fréquence** | Quotidienne pour l'encadrement, ponctuelle pour les autres |

**Objectif** : répondre à « qui appeler maintenant ? », TMA par TMA, dans l'ordre d'escalade.

**Garanties en cas de succès** : pour chaque TMA, l'utilisateur voit la première personne à appeler, les suivantes, les absents barrés et l'état de la TMA.

**Scénario nominal**
1. L'utilisateur clique « Astreintes » dans la barre latérale.
2. L'écran s'ouvre en vue « Jour », le matin du jour courant : « lun. 19 oct. (aujourd'hui) ».
3. La ligne d'état résume : « Lun. 19 oct., matin · 13 TMA d'astreinte · 11 avec au moins 2 personnes · 2 avec une seule personne · aucun trou ».
4. Le tableau « Ordre d'escalade par TMA » liste chaque TMA avec :
   - son état : « N disponibles », « Une seule personne », « Trou », « Pas d'astreinte », « Fermée » ;
   - son responsable et son calendrier (« Resp. Claire Lefèvre · lun.–ven. ») ;
   - l'ordre d'appel : la première personne disponible mise en avant, puis 2, 3… ; les absents barrés avec leur type ; les renforts en fin de liste avec la note « renfort » ; les notes « congés en attente », « aussi renfort RH ».
5. L'utilisateur appelle la première personne disponible de la TMA concernée.

**Extensions**
- 2a. Il bascule « Matin » / « Après-midi », ou change de jour avec « Jour précédent » / « Jour suivant ». « Maintenant » revient au jour courant.
- 2b. Il passe en vue « Semaine » : grille TMA × 14 demi-journées. Chaque case montre le premier à appeler et le suivant (« +N », « seul », « renfort », « trou / aucun », « fermé »). Un clic sur une case ouvre la vue Jour sur cette demi-journée.
- 4a. La TMA est en « Trou » : la ligne passe sur fond rouge. Un Responsable de la TMA ou l'Admin clique « Ajouter un renfort » (UC-27).

**Règles métier** : ordre d'appel du §4.7. Une demande en attente ne retire pas la personne (§4.1). Critères d'acceptation : §5.5.

**Données du canvas** : le 19 oct. matin, RH n'a que HFA (renfort), LGA et NPE barrés ; le 28 oct. après-midi, Portail Client est en trou ; le samedi 31 oct., seules Portail Client et Logistique ont une astreinte.

> **Écart spec** : « Maintenant » revient toujours au matin. La spec prévoit la demi-journée en cours (§5.5), avec un début à 8 h et 14 h à confirmer (§10).

> **Écart canvas** : le lien « Ajouter un renfort » s'affiche aussi pour un Collaborateur ; il doit être masqué (§3).

---

### UC-09 · Consulter et trier ses notifications

| | |
| --- | --- |
| **Acteur principal** | Tout utilisateur connecté |
| **Écran** | 12 · Notifications (`Notifications.dc.html`), panneau ouvert depuis la cloche |
| **Lot** | 2 (les e-mails partent dès le lot 1) |
| **Maquette** | Câblé (filtres, lu / non lu). Le contenu n'existe que pour l'encadrement |
| **Déclencheur** | La cloche de l'en-tête affiche des notifications non lues |
| **Fréquence** | Quotidienne |

**Objectif** : voir les événements qui le concernent et agir dessus.

**Préconditions** : un événement du §7 a l'utilisateur pour destinataire.

**Garanties en cas de succès** : les notifications lues sont marquées ; un clic mène à l'écran concerné.

**Scénario nominal**
1. L'utilisateur clique la cloche de l'en-tête, annoncée « Notifications, 4 non lues ».
2. Le panneau « Notifications » s'ouvre par-dessus l'écran, avec le compteur « 4 non lues ».
3. Les notifications sont groupées « Aujourd'hui · lun. 19 oct. » puis « Plus tôt », de la plus récente à la plus ancienne. Une non lue a un fond accent et un titre en gras.
4. Il filtre avec les puces « Toutes » 9, « Non lues » 4, « Demandes » 4, « Couverture » 5.
5. Il clique l'action d'une notification :
   - « Ajouter un renfort » sur un trou → Renforts (UC-27) ;
   - « Voir les demandes » sur un trou si validé → À valider (UC-19) ;
   - « Examiner » sur une nouvelle demande → À valider.
6. Il marque une notification comme lue ou non lue avec la pastille à droite, ou clique « Tout marquer comme lu ». Le compteur passe à « tout est lu ».
7. Il ferme avec le X « Fermer les notifications » ou en cliquant hors du panneau.

**Extensions**
- 4a. Filtre « Non lues » sans résultat : « Tout est lu » / « Les nouvelles demandes et les nouveaux trous apparaîtront ici. » « Voir toutes les notifications » revient au filtre « Toutes ».
- 5a. Collaborateur : notifications de décision sur ses demandes, d'absence saisie pour lui, d'ajout ou retrait dans une escalade, de renfort proposé (§7). Un renfort proposé porte directement « Accepter » et « Refuser » (UC-15).

**Règles métier** : liste des événements et destinataires au §7 ; l'auteur d'une action n'est jamais notifié de sa propre action. Les notifications couvrent 30 jours. Critères d'acceptation : §6.2.

**Données du canvas** : « Trou si validé : Logistique », « Absence validée : Camille Martin », « Trou : RH sans astreinte », « Renfort aujourd'hui : Hugo Fabre sur RH », « Nouvelle demande : Emma Vincent »…

> **Écart canvas** : le panneau se ferme toujours sur le Planning, quelle que soit la page d'origine ; cliquer une action ne marque pas la notification comme lue ; le contenu Collaborateur n'est pas maquetté (la cloche de Mon espace ouvre le panneau de l'Admin).

---

## C. Collaborateur

Ces use cases valent aussi pour le Responsable de TMA et l'Admin, pour leurs propres absences et astreintes.

### UC-10 · Déclarer une absence pour soi

| | |
| --- | --- |
| **Acteur principal** | Collaborateur |
| **Acteurs secondaires** | Responsables des TMA du collaborateur (valident, reçoivent l'e-mail) |
| **Écran** | 3 · Déclarer une absence (`Absence.dc.html`), panneau ouvert par-dessus le Planning |
| **Lot** | 1 |
| **Maquette** | Partiellement câblé : type, demi-journées et envoi fonctionnent ; collaborateur, dates et commentaire sont figés |
| **Déclencheur** | Le collaborateur prévoit des congés, une RTT ou une mission |
| **Fréquence** | Quelques fois par mois |

**Objectif** : poser une demande d'absence en voyant, avant l'envoi, son effet sur l'astreinte de ses TMA.

**Préconditions** : l'utilisateur est connecté. Il peut ne faire partie d'aucune TMA (écran 8).

**Garanties minimales** : une demande refusée à la saisie n'est pas enregistrée et le message dit pourquoi.

**Garanties en cas de succès** : la demande est « En attente », hachurée sur le Planning, et ses responsables reçoivent l'e-mail « Nouvelle demande » (§7).

**Scénario nominal**
1. Le collaborateur clique « Déclarer une absence » dans l'en-tête (ou « Absences » dans la barre latérale, ou le bouton de l'état vide du Planning).
2. Le panneau « Déclarer une absence » s'ouvre par-dessus le Planning : « Elle part en validation chez la responsable de la TMA. En attendant, elle apparaît hachurée sur le planning. »
3. Le champ « Collaborateur » affiche son propre nom.
4. Il choisit le « Type d'absence » parmi les puces « C Congés » (défaut), « R RTT », « A Absence », « I Mission interne », « E Mission externe ».
5. Dans « Période », il choisit la date « Du » et la date « Au », puis la demi-journée de début (« Matin » / « Après-midi ») et celle de fin.
6. Le compteur se met à jour, par exemple « 5 jours ouvrés · 10 ½ j ».
7. L'encadré « Validation par » nomme les responsables de ses TMA.
8. « Vérifications » confirme « Aucun chevauchement avec une autre absence de TBE ».
9. « Impact sur l'astreinte » montre, pour chaque TMA, son niveau d'escalade, des barres jour par jour et un verdict « Couverte », « Une seule personne » ou « Trou », avec une note (ex. « Une seule personne : EVI seul jeu. 29 et ven. 30 oct. (YBL en mission externe). »).
10. Il saisit un « Commentaire (facultatif) », par exemple « Vacances de la Toussaint ».
11. Il clique « Envoyer pour validation ».
12. L'écran « Demande envoyée » s'affiche : « Demande envoyée à Claire Lefèvre », « Elle apparaît hachurée sur le planning jusqu'à sa décision. », puis le récapitulatif (collaborateur, type, période, commentaire, astreinte).

**Extensions**
- 1a. Le collaborateur ouvre la saisie depuis le Planning vide (écran 8), sans TMA : l'impact sur l'astreinte est vide et la validation revient à l'Admin (§10, demandes sans valideur).
- 5a. Il choisit une date passée : l'envoi est impossible (§4.4).
- 8a. La période chevauche une de ses absences en attente ou validée : « Chevauche une absence de TBE déjà validée : <type>, <dates> » en rouge ; l'envoi est impossible (§4.4). Exception : les demi-journées de temps partiel n'entrent pas dans ce contrôle.
- 8b. Le délai de prévenance du type n'est pas respecté (ex. congés dans 3 jours) : la vérification affiche « Hors délai », l'envoi reste possible (§4.4).
- 9a. La demande laisserait zéro disponible sur une demi-journée : le verdict affiche « Trou » avant l'envoi ; l'envoi reste possible.
- 11a. Il clique « Annuler » ou le X « Fermer et revenir au planning » : rien n'est enregistré.
- 12a. Il clique « Déclarer une autre absence » : le formulaire revient à ses valeurs par défaut.

**Règles métier** : types, lettres et délais au §4.4 ; un collaborateur ne voit ni « Maladie » ni « Temps partiel » (§9) ; cycle de vie au §4.5 ; critères d'acceptation au §5.3.

**Données du canvas** : congés de Thomas Bernard du 26 au 30 oct. ; Finance « Couverte », Logistique « Une seule personne », et « Trou si la demande d'EVI est aussi validée : jeu. 29 et ven. 30 oct. (4 ½ j). »

> **Écart canvas** : le canvas montre la saisie faite par l'Admin pour Thomas Bernard (UC-23), avec six types : Maladie et Temps partiel compris, mais sans « A Absence ». Les dates sont en lecture seule (pas de sélecteur), le commentaire n'est pas enregistré, et « Envoyer pour validation » reste actif même sans jour choisi. Le compteur annonce « 5 jours ouvrés » même quand la période commence ou finit par une demi-journée.

---

### UC-11 · Suivre ses absences

| | |
| --- | --- |
| **Acteur principal** | Collaborateur |
| **Écran** | 13 · Mon espace, onglet « Mes absences » (`Collaborateur.dc.html`) |
| **Lot** | 2 |
| **Maquette** | Câblé |
| **Déclencheur** | Le collaborateur veut savoir où en sont ses demandes |
| **Fréquence** | Hebdomadaire |

**Objectif** : voir le statut de ses demandes et ses absences sur un calendrier.

**Garanties en cas de succès** : le collaborateur voit chaque absence avec son statut et, s'il y a lieu, le motif de refus.

**Scénario nominal**
1. Le collaborateur clique « Mon espace » dans la barre latérale (ou « Mes absences » dans le menu du profil).
2. L'écran « Bonjour Thomas » s'ouvre sur l'onglet « Mes absences ». L'en-tête rappelle ses TMA et sa position : « Finance (3e dans l'ordre d'escalade) · Logistique (3e dans l'ordre d'escalade) · responsable : Claire Lefèvre ».
3. Une demande en attente est mise en avant : « Votre demande de congés attend la validation de Claire Lefèvre », « Du lun. 26 au ven. 30 oct. Tant qu'elle n'est pas validée, vous restez dans l'ordre d'escalade de vos TMA. », avec le risque : « Si elle est validée avec une autre demande en attente, Logistique serait sans astreinte jeu. 29 – ven. 30 oct. Claire Lefèvre le voit avant de décider. »
4. La carte « Mes absences » liste chaque absence : lettre, type et dates, durée et origine, statut (« En attente », « Validée », « Refusée » avec motif, « Annulée »). Les absences passées sont en bas.
5. La carte « Mon calendrier » affiche ses absences (hachurées si en attente), un contour les jours où il peut être appelé, et aujourd'hui en surbrillance.
6. Il choisit la durée affichée « 1 mois », « 2 mois » (défaut) ou « 3 mois », et navigue avec « Mois précédent » / « Mois suivant ».

**Extensions**
- 4a. Il veut retirer une demande en attente : UC-12.
- 4b. Il veut annuler une absence déjà validée : UC-13.

**Règles métier** : « Une absence validée ne peut plus être modifiée ici. Demandez à Claire Lefèvre si elle doit changer. » Critères d'acceptation : §6.3.

**Données du canvas** : congés du 26 au 30 oct. « En attente » (« saisie par Claire Lefèvre le 19 oct. ») ; mission externe des 9 et 10 nov. « Validée » ; RTT du 9 oct. « Validée », passée.

> **Écart canvas** : aucune absence « Refusée » n'est dessinée ; la légende du calendrier n'a pas d'entrée pour la mission interne ni le temps partiel ; la navigation du calendrier n'est pas bornée (mois vides hors octobre et novembre).

---

### UC-12 · Annuler sa demande en attente

| | |
| --- | --- |
| **Acteur principal** | Collaborateur |
| **Acteurs secondaires** | Responsables (notifiés dans le panneau) |
| **Écran** | 13 · Mon espace, onglet « Mes absences » |
| **Lot** | 2 (au lot 1 : depuis le détail d'une absence, UC-24) |
| **Maquette** | Câblé |
| **Déclencheur** | Le collaborateur ne prend finalement pas son absence |
| **Fréquence** | Rare |

**Objectif** : retirer une demande qui n'a pas encore reçu de décision.

**Préconditions** : la demande est « En attente ».

**Garanties en cas de succès** : la demande disparaît du Planning et de « À valider » ; les responsables sont prévenus (§7, panneau seulement).

**Scénario nominal**
1. Dans la carte « Mes absences », le collaborateur clique « Annuler la demande » sur la ligne « En attente ».
2. La demande est annulée immédiatement. La ligne est barrée, statut « Annulée », détail « Demande annulée par vous aujourd'hui ».
3. Le bandeau d'attente et le badge de l'onglet disparaissent ; les hachures du calendrier sont retirées.
4. Un toast confirme « Demande annulée : congés du lun. 26 au ven. 30 oct. ».

**Extensions**
- 4a. Il s'est trompé : il clique « Annuler » dans le toast. La demande revient « En attente ».
- 4b. Il ferme le toast avec le X.

**Règles métier** : annulation libre tant que la demande est en attente (§4.5). Critères d'acceptation : §6.3.

---

### UC-13 · Demander l'annulation d'une absence validée

| | |
| --- | --- |
| **Acteur principal** | Collaborateur |
| **Acteurs secondaires** | Responsables (décident, reçoivent l'e-mail) |
| **Écran** | Détail d'une absence (Planning, À valider) ; Mon espace au lot 2 |
| **Lot** | 1 |
| **Maquette** | Pas encore maquetté (§9 « Demande d'annulation ») |
| **Déclencheur** | Une absence validée n'a plus lieu d'être |
| **Fréquence** | Rare |

**Objectif** : obtenir l'annulation d'une absence déjà validée.

**Préconditions** : l'absence est « Validée ».

**Garanties en cas de succès** : l'absence passe en « Annulation demandée » (elle compte toujours comme validée) et entre dans la file « À valider ».

**Scénario nominal**
1. Le collaborateur ouvre le détail de l'absence validée (clic sur l'absence dans le Planning, ou ligne de « Mes absences »).
2. Il clique « Demander l'annulation ».
3. L'absence passe en « Annulation demandée ». Ses responsables reçoivent l'e-mail (§7).
4. Un responsable décide (UC-25). Le collaborateur est notifié de l'acceptation ou du refus.

**Règles métier** : « annulation demandée » compte comme validée tant qu'elle n'est pas acceptée (§8). L'Admin n'a pas besoin de ce use case : il annule directement (§3, UC-24).

---

### UC-14 · Savoir quand on peut être appelé

| | |
| --- | --- |
| **Acteur principal** | Collaborateur |
| **Écran** | 13 · Mon espace, onglet « Mes astreintes » |
| **Lot** | 2 |
| **Maquette** | Câblé (lecture seule) |
| **Déclencheur** | Le collaborateur organise ses semaines |
| **Fréquence** | Hebdomadaire |

**Objectif** : connaître sa place dans l'escalade de chaque TMA et les demi-journées où il sera 1er ou 2e à appeler.

**Scénario nominal**
1. Dans Mon espace, le collaborateur clique l'onglet « Mes astreintes ».
2. Une carte par TMA montre l'ordre d'escalade et sa position : « Finance », « du lundi au vendredi » : 1 Antoine Desmarais, 2 Marie Dubois, 3 « Vous ».
3. Le tableau « Quand vous serez appelé · 30 prochains jours » liste les demi-journées où il est 1er ou 2e : « Jour », « TMA », « Demi-journée », « Position », « Avant vous » (qui est absent et pourquoi).
4. Une note orange signale les lignes qui tombent pendant une demande en attente : « Pendant vos congés demandés : vous ne serez plus appelé s'ils sont validés. »

**Extensions**
- 3a. Il n'est jamais 1er sur la période : l'introduction le dit (« Vous n'êtes jamais le premier à appeler sur cette période. »).
- 3b. Des renforts lui sont proposés : ils s'affichent ici avec « Accepter » et « Refuser » (UC-15, pas encore maquetté).

**Données du canvas** : 2e à appeler les 29 et 30 oct. sur Logistique (YBL en mission externe), le 6 nov. sur Finance (ADS en RTT), les 12 et 13 nov. sur Logistique (YBL en congés).

---

### UC-15 · Accepter ou refuser un renfort proposé

| | |
| --- | --- |
| **Acteur principal** | Collaborateur (toute personne à qui un renfort est proposé) |
| **Acteurs secondaires** | Responsables de la TMA (reçoivent la réponse) |
| **Écran** | Page ouverte depuis l'e-mail (lot 1) ; Notifications et Mes astreintes (lot 2) |
| **Lot** | 1 |
| **Maquette** | Pas encore maquetté (§9 « Acceptation d'un renfort ») |
| **Déclencheur** | Un responsable propose un renfort à la personne (UC-27) |
| **Fréquence** | Ponctuelle |

**Objectif** : répondre à une proposition de renfort.

**Préconditions** : un renfort est « Proposé » à la personne, et la demi-journée n'a pas commencé.

**Garanties en cas de succès** : un renfort accepté compte dans la couverture ; un renfort refusé laisse le trou et prévient les responsables.

**Scénario nominal**
1. La personne reçoit l'e-mail « Renfort proposé », avec les liens « Accepter » et « Refuser » (§7).
2. Elle clique « Accepter ». La page confirme le renfort (TMA, jour, demi-journées).
3. Le renfort passe « Accepté » : il compte dans la couverture, et le trou disparaît de Couverture et du Planning.
4. Les responsables de la TMA sont prévenus.

**Extensions**
- 2a. Elle clique « Refuser » et saisit un motif facultatif. Le renfort passe « Refusé », le trou reste compté, les responsables sont prévenus.
- 2b. Lot 2 : elle répond depuis le panneau Notifications ou l'onglet « Mes astreintes ».
- 2c. Pas de réponse au début de la demi-journée : le renfort passe « Expiré », la personne et les responsables sont prévenus.
- 3a. Le renfort accepté devient absent : il cesse de compter, le trou réapparaît avec alerte (§4.6).

**Règles métier** : cycle de vie d'un renfort au §4.6 (proposé, accepté, refusé, expiré, retiré).

---

### UC-16 · Consulter son profil et changer son mot de passe

| | |
| --- | --- |
| **Acteur principal** | Collaborateur |
| **Écran** | 13 · Mon espace, onglet « Mon compte » |
| **Lot** | 2 |
| **Maquette** | Partiellement câblé : le bouton affiche toujours le succès, sans contrôle des champs |
| **Déclencheur** | Le collaborateur veut vérifier ses informations ou changer de mot de passe |
| **Fréquence** | Rare |

**Objectif** : voir son profil et changer son mot de passe sans passer par l'Admin.

**Scénario nominal**
1. Le collaborateur clique « Mon compte » dans le menu du profil, ou l'onglet « Mon compte » de Mon espace.
2. La carte « Profil » affiche, en lecture seule : Nom, Identifiant, Rôle, TMA (« Finance (3e), Logistique (3e) »), Responsable, Dernière connexion. Mention : « Votre profil et vos TMA sont gérés par votre responsable. »
3. Dans la carte « Mot de passe » (« Modifié pour la dernière fois le 2 mars 2026. »), il saisit « Mot de passe actuel », « Nouveau mot de passe » et « Confirmer le nouveau mot de passe ».
4. Il clique « Mettre à jour le mot de passe ».
5. Le message « Mot de passe mis à jour. Il servira à votre prochaine connexion. » s'affiche.

**Extensions**
- 4a. Mot de passe actuel faux : le changement est refusé, avec un message sur ce champ (§6.3).
- 4b. Nouveau mot de passe de moins de 12 caractères, identique à l'un des 3 derniers, ou confirmation différente : le changement est refusé, avec un message sur le champ fautif.

**Règles métier** : règles affichées « 12 caractères au moins », « différent de vos 3 derniers mots de passe » (à confirmer, §10).

> **Écart canvas** : aucune erreur n'est dessinée ; le succès s'affiche même avec des champs vides.

---

## D. Responsable de TMA

Le Responsable agit sur les TMA dont il est responsable. L'Admin fait les mêmes actions sur toutes les TMA : il est acteur secondaire de chaque fiche de cette section.

### UC-17 · Piloter ses TMA depuis l'accueil

| | |
| --- | --- |
| **Acteur principal** | Responsable de TMA |
| **Acteurs secondaires** | Admin (toutes les TMA) |
| **Écran** | 10 · Accueil responsable (`Accueil.dc.html`) |
| **Lot** | 2 |
| **Maquette** | Câblé (liens génériques, sans contexte) |
| **Déclencheur** | Arrivée dans Planastre, ou clic sur « Accueil » |
| **Fréquence** | Quotidienne |

**Objectif** : voir d'un coup d'œil ce qui demande une action aujourd'hui.

**Garanties en cas de succès** : le responsable voit les trous, les demandes à valider et la personne à appeler pour chacune de ses TMA.

**Scénario nominal**
1. Le responsable se connecte (UC-01) ou clique « Accueil ».
2. L'écran affiche « Bonjour Claire », « Lundi 19 octobre 2026 · matin » et la synthèse « 3 trous et 1 trou si validé dans les 30 prochains jours · 4 demandes à valider ».
3. La section « Couverture des 30 prochains jours » montre une ligne par TMA, une case par jour (barres matin et après-midi), et une colonne « État » : « 1 trou », « Trou si validé », « Couverte ». « Ouvrir la couverture → » mène à l'écran Couverture (UC-26).
4. La carte « À traiter » liste les trous et trous si validé, chacun avec sa TMA, sa durée (« Trou (2 ½ j) »), sa période et sa raison (« Léa Garnier : mission interne · Nicolas Petit : congés »).
5. Sur un trou, il clique « Ajouter un renfort » (UC-27). Sur un trou si validé, il clique « Voir les demandes » (UC-19).
6. La carte « Demandes à valider » liste les demandes avec leur impact (UC-18). « Toutes les demandes → » ouvre À valider.
7. La carte « À appeler maintenant » donne, pour chaque TMA, la première personne disponible de la demi-journée en cours, avec « +N », « seul » ou « renfort ». « Ordre d'escalade complet → » ouvre Astreintes (UC-08).

**Extensions**
- 4a. Aucun trou : « Aucun trou dans les 30 prochains jours. »
- 6a. Aucune demande : « Aucune demande en attente » / « Les nouvelles demandes de vos 5 TMA arriveront ici. »

**Règles métier** : un responsable voit ses TMA, l'Admin toutes (§6.1). Critères d'acceptation : §6.1.

> **Écart canvas** : l'écran montre les 13 TMA alors que la persona est responsable de 5 ; « Ajouter un renfort », « Voir les demandes » et « Examiner » ouvrent l'écran cible sans la TMA, la date ni la demande ; « À appeler maintenant » reste figé sur le matin.

---

### UC-18 · Valider une demande depuis l'accueil

| | |
| --- | --- |
| **Acteur principal** | Responsable de TMA |
| **Acteurs secondaires** | Collaborateur (notifié), Admin (toutes les TMA) |
| **Écran** | 10 · Accueil, carte « Demandes à valider » |
| **Lot** | 2 |
| **Maquette** | Câblé |
| **Déclencheur** | Une demande arrive dans la carte |
| **Fréquence** | Quotidienne |

**Objectif** : décider vite d'une demande sans quitter l'accueil, en voyant son effet.

**Préconditions** : la demande est en attente et concerne un membre d'une TMA du responsable. Ce n'est pas sa propre demande.

**Garanties en cas de succès** : la demande est « Validée », les compteurs et la couverture sont recalculés.

**Scénario nominal**
1. Dans la carte « Demandes à valider », le responsable lit la demande : avatar, nom, « Congés · lun. 26 – ven. 30 oct. · saisie le 16 oct. ».
2. La ligne d'impact dit ce que la validation change : « Valider crée un trou : TMA, période » (rouge), « Trou si validé avec Y : TMA, période » (hachuré) ou « Sans effet sur la couverture ».
3. Il clique « Valider ».
4. Un toast confirme : « Absence validée : Thomas Bernard, congés du lun. 26 au ven. 30 oct. ». Le compteur de la carte baisse de 1 ; les impacts des autres demandes sont recalculés.

**Extensions**
- 2a. Il veut plus de détails, ou refuser : il clique « Examiner », qui ouvre la demande dans À valider (UC-19, UC-20).
- 4a. La validation crée un trou : le toast passe en style danger, par exemple « Absence validée : Emma Vincent, congés du lun. 26 au ven. 30 oct. Logistique est désormais sans astreinte jeu. 29 – ven. 30 oct. ». La synthèse et le badge « Couverture » augmentent.
- 4b. Il s'est trompé : « Annuler » dans le toast (UC-21).

**Règles métier** : valider n'est jamais bloqué, même si cela crée un trou (§4.5). L'e-mail de décision part à la fermeture du toast. Critères d'acceptation : §6.1.

**Données du canvas** : valider TBE puis EVI fait passer Logistique de « Trou si validé » à « Trou (4 ½ j) » et le badge Couverture à 4.

---

### UC-19 · Valider des demandes d'absence

| | |
| --- | --- |
| **Acteur principal** | Responsable de TMA |
| **Acteurs secondaires** | Collaborateur (notifié), Admin (toutes les demandes) |
| **Écran** | 4 · À valider (`Validation.dc.html`) |
| **Lot** | 1 |
| **Maquette** | Câblé |
| **Déclencheur** | Le badge « À valider » indique des demandes, ou un e-mail « Nouvelle demande » arrive |
| **Fréquence** | Quotidienne |

**Objectif** : décider de chaque demande en connaissant son effet sur l'astreinte, une par une ou par lot.

**Préconditions** : des demandes en attente concernent des membres de ses TMA (toutes pour l'Admin).

**Garanties minimales** : personne ne valide sa propre demande.

**Garanties en cas de succès** : les demandes passent « Validées » et rejoignent l'onglet « Validées » ; la couverture est recalculée ; le collaborateur reçoit l'e-mail de décision.

**Scénario nominal**
1. Le responsable clique « À valider » dans la barre latérale.
2. L'écran affiche « 4 demandes d'absence attendent votre décision. Chacune indique son effet sur l'astreinte avant que vous validiez. » et l'onglet « En attente 4 ».
3. Le tableau liste chaque demande : « Collaborateur » (avec « Saisie le 16 oct. » ou « Saisie par CLE le 19 oct. »), « Type », « Période » et durée, « Astreinte » (pire verdict, ex. « Une seule personne · TMA Logistique : EVI seul jeu. 29 et ven. 30 oct. », puce « Trou si validé avec la demande d'EVI, 4 ½ j »).
4. Il clique le chevron « Détails de la demande de … » pour déplier la ligne. Pour chaque TMA concernée, il voit :
   - les barres « Actuellement », « Si validé » et, si le cumul crée un trou, « Si EVI aussi validée » ;
   - la note d'impact ;
   - l'« Ordre d'escalade » avant et après (« 1 YBL Mission externe… », « 2 EVI Congés en attente… », « 3 TBE Cette demande ») ;
   - le lien « Prévoir un renfort pour les 29 et 30 octobre » (UC-27).
5. Il clique « Valider » sur la ligne.
6. La demande quitte la file. Un toast confirme « Absence validée : <Nom>, <période> ». Les impacts des demandes restantes sont recalculés (ex. EVI passe à « Trou » une fois TBE validée).

**Extensions**
- 5a. Validation par lot : il coche plusieurs lignes (ou « Tout sélectionner »). La barre groupée affiche « 2 demandes sélectionnées » et l'effet combiné, par exemple « Valider les deux crée un trou sur la TMA Logistique les 29 et 30 octobre. » Il clique « Valider la sélection ». Toast : « 2 absences validées : Thomas Bernard et Emma Vincent ».
- 5b. Il refuse : UC-20.
- 5c. Un autre responsable a déjà décidé : il voit « Déjà traitée par X » et rien ne change (§4.5).
- 6a. Il s'est trompé : « Annuler » dans le toast (UC-21).
- 2a. File vide : « Aucune demande en attente » / « Toutes les demandes ont reçu une décision. Les nouvelles demandes apparaîtront ici avec leur effet sur l'astreinte. »

**Règles métier**
- Un seul responsable d'une des TMA du collaborateur suffit ; la première décision l'emporte (§4.5).
- La demande d'un responsable est validée par un autre responsable d'une de ses TMA ou par l'Admin (§3).
- Valider une demande qui crée un trou affiche l'avertissement mais n'est jamais bloqué (§4.5).
- Marqueur « Hors délai » si la demande ne respecte pas le délai de prévenance (§4.4).
- Critères d'acceptation : §5.4.

**Données du canvas** : TBE et EVI, congés du 26 au 30 oct. (chacune « Trou si validé » avec l'autre) ; PGI, RTT le 2 nov. ; SRO, temps partiel les mercredis après-midi de novembre.

> **Écart spec** : la demande de temps partiel de SRO ne devrait pas figurer dans la file, le temps partiel étant validé d'office (§9).

> **Écart canvas** : le badge « À valider » ne baisse pas après une validation ; le lien « Prévoir un renfort » ouvre Renforts sans contexte.

---

### UC-20 · Refuser des demandes d'absence

| | |
| --- | --- |
| **Acteur principal** | Responsable de TMA |
| **Acteurs secondaires** | Collaborateur (reçoit le motif), Admin (toutes les demandes) |
| **Écran** | 4 · À valider, modale de refus |
| **Lot** | 1 |
| **Maquette** | Partiellement câblé : le commentaire de refus n'est pas conservé |
| **Déclencheur** | Une demande met la couverture en danger ou tombe sur une période chargée |
| **Fréquence** | Hebdomadaire |

**Objectif** : refuser une ou plusieurs demandes en donnant un motif au collaborateur.

**Préconditions** : comme UC-19.

**Garanties minimales** : un refus sans motif est impossible.

**Garanties en cas de succès** : la demande passe « Refusée » avec son motif ; le collaborateur est notifié et peut saisir une nouvelle demande.

**Scénario nominal**
1. Dans À valider, le responsable clique « Refuser » sur la ligne (ou coche plusieurs lignes et clique « Refuser » dans la barre groupée).
2. La modale « Refuser la demande de Paul Girard » (ou « Refuser 2 demandes ») s'ouvre, avec le rappel de la demande et « Le collaborateur reçoit le motif choisi. »
3. Il choisit un « Motif » : « Couverture insuffisante », « Période chargée » ou « Autre ». Aucun n'est présélectionné.
4. Il ajoute un « Commentaire (facultatif, transmis au collaborateur) », par exemple « Possible la semaine suivante ».
5. Il clique « Refuser la demande » (ou « Refuser les 2 demandes »).
6. La demande quitte la file et rejoint l'onglet « Refusées ». Toast : « Demande refusée : <Nom>, <période> ».

**Extensions**
- 3a. Aucun motif choisi : le bouton de confirmation reste désactivé.
- 5a. Il renonce : « Annuler » ou le X « Fermer ».
- 6a. Il s'est trompé : « Annuler » dans le toast (UC-21).
- 1a. Depuis l'Accueil, « Examiner » ouvre la demande dans À valider pour saisir le motif (§6.1).

**Règles métier** : motif obligatoire, transmis au collaborateur (§4.5). Un refus groupé applique le même motif à toutes les demandes. Critères d'acceptation : §5.4.

> **Écart canvas** : le commentaire n'est ni enregistré ni repris dans l'historique.

---

### UC-21 · Annuler sa dernière décision

| | |
| --- | --- |
| **Acteur principal** | Responsable de TMA |
| **Acteurs secondaires** | Admin |
| **Écran** | 4 · À valider ; 10 · Accueil (toast) |
| **Lot** | 1 |
| **Maquette** | Câblé |
| **Déclencheur** | Le responsable a validé ou refusé par erreur |
| **Fréquence** | Rare |

**Objectif** : revenir sur une décision qu'on vient de prendre.

**Préconditions** : le toast de la décision est encore affiché.

**Garanties en cas de succès** : la demande revient « En attente », les compteurs reprennent leur valeur, aucun e-mail de décision n'est parti.

**Scénario nominal**
1. Après une validation ou un refus, le toast s'affiche (« Absence validée : Camille Martin, ven. 23 oct. après-midi »).
2. Le responsable clique « Annuler » dans le toast.
3. La demande revient dans l'onglet « En attente » ; le motif éventuel est effacé ; les compteurs et la couverture reprennent leur valeur.

**Extensions**
- 2a. Il ferme le toast avec le X : la décision est définitive et l'e-mail de décision part (§4.5).

**Règles métier** : l'e-mail de décision part à la fermeture du toast (§4.5). Critères d'acceptation : §6.1.

> **Point ouvert** : la durée d'affichage du toast n'est pas fixée ; dans le canvas, il ne se ferme pas tout seul.

---

### UC-22 · Consulter l'historique des décisions

| | |
| --- | --- |
| **Acteur principal** | Responsable de TMA |
| **Acteurs secondaires** | Admin |
| **Écran** | 4 · À valider, onglets « Validées » et « Refusées » |
| **Lot** | 1 |
| **Maquette** | Câblé |
| **Déclencheur** | Le responsable veut retrouver une décision passée |
| **Fréquence** | Ponctuelle |

**Objectif** : retrouver qui a décidé quoi, quand, et avec quel motif.

**Scénario nominal**
1. Dans À valider, le responsable clique l'onglet « Validées 3 » ou « Refusées 0 ».
2. Le tableau liste « Collaborateur », « Type », « Période », « Décision », de la plus récente à la plus ancienne. Exemple : « Validée le 19 oct. par CLE ».
3. Pour un refus, la colonne « Décision » ajoute « Motif : <motif> ».

**Extensions**
- 2a. Onglet vide : « Aucune demande validée » / « Les demandes que vous validez apparaissent ici. », ou « Aucune demande refusée » / « Les demandes que vous refusez apparaissent ici avec leur motif. Le collaborateur est prévenu et peut en saisir une nouvelle. »

**Règles métier** : chaque absence garde ses événements (création, décision, annulation) avec auteur, date et motif (§9, Historique).

---

### UC-23 · Déclarer une absence pour un collaborateur

| | |
| --- | --- |
| **Acteur principal** | Responsable de TMA |
| **Acteurs secondaires** | Collaborateur concerné (notifié), Admin (pour tous) |
| **Écran** | 3 · Déclarer une absence |
| **Lot** | 1 |
| **Maquette** | Partiellement câblé : le choix du collaborateur et des dates n'est pas câblé |
| **Déclencheur** | Un collaborateur est malade, ou une absence doit être régularisée |
| **Fréquence** | Hebdomadaire |

**Objectif** : saisir l'absence d'un membre de ses TMA, maladie et dates passées comprises.

**Préconditions** : le collaborateur est membre d'une TMA du responsable (n'importe qui pour l'Admin).

**Garanties en cas de succès** : l'absence est enregistrée ; une maladie est validée d'office ; le collaborateur est notifié dans le panneau (§7).

**Scénario nominal**
1. Le responsable clique « Déclarer une absence » dans l'en-tête.
2. Dans le champ « Collaborateur », il cherche et choisit la personne, par exemple « Thomas Bernard · TBE », « Finance · Logistique ». L'aide indique le droit utilisé : « Vous pouvez déclarer pour un collaborateur parce que vous êtes administratrice. »
3. Il choisit le type parmi « C Congés », « R RTT », « M Maladie », « I Mission interne », « E Mission externe ».
4. Il choisit les dates et demi-journées (dates passées permises), relit l'impact sur l'astreinte, ajoute un commentaire.
5. Il clique « Envoyer pour validation ».
6. L'écran « Demande envoyée » s'affiche avec le récapitulatif ; « Voir dans À valider » ouvre la file (UC-19).

**Extensions**
- 3a. Type « Maladie » : l'absence est enregistrée « Validée » directement (§4.4, §5.3).
- 5a. Il est responsable du collaborateur : la demande arrive dans sa propre file À valider. Il peut la valider (UC-19), puisque ce n'est pas sa propre absence.
- 5b. Chevauchement, hors délai, trou : comme UC-10, extensions 8a, 8b et 9a.

**Règles métier** : saisie pour autrui réservée aux membres de ses TMA (Responsable) ou à tous (Admin), maladie et dates passées comprises (§3). Critères d'acceptation : §5.3.

**Données du canvas** : Claire Lefèvre saisit les congés de Thomas Bernard du 26 au 30 oct. ; « Validation par Claire Lefèvre (responsable Finance et Logistique) » ; la demande apparaît ensuite dans À valider avec « Saisie par CLE le 19 oct. ».

> **Écart canvas** : le champ « Collaborateur » ne s'ouvre pas (aucune liste ni recherche) et les dates sont en lecture seule.

---

### UC-24 · Consulter le détail d'une absence et l'annuler

| | |
| --- | --- |
| **Acteur principal** | Responsable de TMA |
| **Acteurs secondaires** | Collaborateur (selon ses droits : « Annuler la demande », « Demander l'annulation »), Admin |
| **Écran** | Panneau ouvert depuis le Planning (clic sur une absence) ou À valider |
| **Lot** | 1 |
| **Maquette** | Pas encore maquetté (§9 « Détail d'une absence ») |
| **Déclencheur** | Le responsable clique une absence dans la grille |
| **Fréquence** | Ponctuelle |

**Objectif** : voir le statut et l'historique d'une absence, et l'annuler si besoin.

**Préconditions** : l'absence concerne un membre de ses TMA (toutes pour l'Admin).

**Garanties en cas de succès** : une absence annulée disparaît du Planning ; la couverture est recalculée ; le collaborateur est notifié.

**Scénario nominal**
1. Dans le Planning, le responsable clique une absence.
2. Le panneau de détail affiche le statut, l'historique (qui a fait quoi, quand, avec quel motif) et les actions permises par ses droits.
3. Il clique « Annuler l'absence ».
4. L'absence passe « Annulée » ; la couverture est recalculée ; le collaborateur est notifié.

**Extensions**
- 3a. Le collaborateur ouvre le détail de sa propre absence : il voit « Annuler la demande » (en attente, UC-12) ou « Demander l'annulation » (validée, UC-13).

**Règles métier** : annuler une absence validée est réservé au Responsable (ses TMA) et à l'Admin (§3).

---

### UC-25 · Traiter une demande d'annulation

| | |
| --- | --- |
| **Acteur principal** | Responsable de TMA |
| **Acteurs secondaires** | Collaborateur (notifié), Admin |
| **Écran** | 4 · À valider |
| **Lot** | 1 |
| **Maquette** | Pas encore maquetté (§9 « Demande d'annulation ») |
| **Déclencheur** | Un collaborateur demande l'annulation d'une absence validée (UC-13) |
| **Fréquence** | Rare |

**Objectif** : accepter ou refuser l'annulation d'une absence validée.

**Scénario nominal**
1. La demande d'annulation apparaît dans À valider, comme un nouveau type d'élément.
2. Le responsable lit l'absence concernée et l'effet de son annulation (la personne redevient disponible).
3. Il clique « Valider » : l'absence passe « Annulée », la couverture est recalculée, le collaborateur reçoit l'e-mail.

**Extensions**
- 3a. Il refuse avec un motif : l'absence reste « Validée », le collaborateur est notifié.

**Règles métier** : décidée comme une demande d'absence (§9) ; e-mail « Annulation acceptée ou refusée » au collaborateur (§7).

---

### UC-26 · Analyser la couverture d'astreinte

| | |
| --- | --- |
| **Acteur principal** | Responsable de TMA |
| **Acteurs secondaires** | Admin. La consultation est ouverte à tous les rôles (§3) |
| **Écran** | 5 · Couverture (`Couverture.dc.html`) |
| **Lot** | 1 |
| **Maquette** | Câblé |
| **Déclencheur** | Le badge « Couverture » signale des trous, ou le responsable prépare les semaines à venir |
| **Fréquence** | Hebdomadaire |

**Objectif** : lister les trous et les risques à venir, puis lancer un renfort.

**Garanties en cas de succès** : le responsable sait quelles TMA ont un trou, quand, et pourquoi.

**Scénario nominal**
1. Le responsable clique « Couverture » dans la barre latérale.
2. L'écran « Couverture d'astreinte » s'affiche : « Qui répond pour chaque TMA, demi-journée par demi-journée, dans l'ordre d'escalade. »
3. La section des cartes titre « 3 trous · 1 trou si validé · 19 oct. → 17 nov. 2026 ». Chaque carte donne la TMA, le type (« Trou », « Trou si validé »), la période et sa durée (« mar. 20 oct., toute la journée · 2 ½ j ») et le motif (« LGA : mission interne · NPE : congés »).
4. Le tableau « Couverture par TMA » montre, pour chaque TMA, son escalade (« ADS → MDU → TBE ») et, par demi-journée, le premier à appeler avec « +N », « seul », « renfort », ou « — trou », « — si validé », « — fermée ».
5. Il clique « Ajouter un renfort → » sur une carte de trou (UC-27).

**Extensions**
- 3a. Il change d'échelle : « Jour », « Semaine », « 30 jours » (défaut), « Mois », « 2 mois ». Il navigue avec « Période précédente » / « Période suivante », ou ouvre le calendrier « Choisir la date » pour choisir un jour.
- 3b. Il filtre les TMA avec le bouton « Toutes les TMA » (cases, « Toutes », « Avec trou »).
- 3c. Il filtre le « Type d'anomalie » : « Toutes », « Trous » (5 ½ j), « Une seule personne » (17 ½ j), « Trous si validé » (4 ½ j). Seules les TMA concernées restent ; les autres cellules s'estompent.
- 3d. Il active « Inclure les demandes en attente » : les trous si validé apparaissent dans le tableau.
- 3e. Filtres sans résultat : « Aucune anomalie de ce type sur la période » / « Changez de période, de TMA ou de type d'anomalie. » « Réinitialiser les filtres » rétablit TMA et type d'anomalie.
- 3f. Un trou a déjà un renfort proposé : la carte affiche « Renfort proposé à X » (§5.6, pas encore maquetté).
- 5a. Il exporte la période en CSV (UC-33).

**Règles métier** : état d'une demi-journée selon le §4.1 (pas d'astreinte, fermée, disponibles, trou, trou si validé, seul, couvert). Critères d'acceptation : §5.6.

**Données du canvas** : trous RH (20 oct.), Portail Client (28 oct. après-midi), Paie (17 nov.) ; trou si validé Logistique (29 oct. matin → 30 oct. après-midi, 4 ½ j).

> **Écart canvas** : « Ajouter un renfort → » ouvre Renforts sans la TMA ni la date ; les cases du tableau ne sont pas cliquables ; un renfort ajouté sur l'écran Renforts n'apparaît pas ici.

---

### UC-27 · Ajouter un renfort sur un trou

| | |
| --- | --- |
| **Acteur principal** | Responsable de TMA |
| **Acteurs secondaires** | Personne proposée en renfort (UC-15), Admin (toutes les TMA) |
| **Écran** | 6 · Renforts (`Attributions.dc.html`) |
| **Lot** | 1 |
| **Maquette** | Câblé (le commentaire n'est pas conservé) |
| **Déclencheur** | Un trou ou une demi-journée fragile sur une de ses TMA |
| **Fréquence** | Hebdomadaire |

**Objectif** : combler un trou en ajoutant une personne hors de l'escalade de la TMA, sur une ou deux demi-journées.

**Préconditions** : la TMA est une des siennes (toutes pour l'Admin).

**Garanties minimales** : on ne propose pas un membre de l'escalade de la TMA, un absent, ni une personne déjà en renfort ailleurs sur la même demi-journée.

**Garanties en cas de succès** : le renfort est enregistré sur chaque demi-journée cochée ; le bandeau passe au trou suivant.

**Scénario nominal**
1. Le responsable clique « Renforts » dans la barre latérale (ou « Ajouter un renfort » depuis Planning, Couverture, Astreintes, Accueil ou Notifications).
2. L'écran affiche la semaine courante, « Semaine du 19 au 25 oct. », et un bandeau rouge sur le premier trou à venir : « TMA RH sans astreinte — mar. 20 oct., toute la journée (LGA : mission interne · NPE : congés) ».
3. Il clique « Sélectionner ce trou ». La grille se place sur la semaine du trou et sélectionne la TMA, le jour et les demi-journées.
4. Le panneau « Ajouter un renfort » s'ouvre à droite : « TMA RH · mardi 20 octobre », encadré « Trou toute la journée. Aucun disponible (LGA : mission interne · NPE : congés). ».
5. Dans « Demi-journées », il garde ou décoche « Matin » et « Après-midi ».
6. Dans « Collaborateur · 48 disponibles », il choisit une personne. La liste est triée du moins risqué au plus risqué ; chaque candidat affiche son origine (« Portail Client · niveau 2 ») et une note éventuelle : « Crée un trou sur RH (matin). », « Une seule personne restera sur Paie (matin). », « Demande d'absence en attente ce jour-là. », « Déjà en renfort sur RH cette semaine. ».
7. Il saisit un « Commentaire (facultatif) », par exemple « Renfort pendant la mission interne de LGA et les congés de NPE ».
8. Il clique « Ajouter le renfort ».
9. Un toast confirme « Renfort ajouté : HFA sur TMA RH, mar. 20 oct., toute la journée. ». La cellule affiche « + HFA » ; le bandeau passe au trou suivant (« TMA Portail Client sans astreinte — mer. 28 oct., après-midi »).

**Extensions**
- 2a. Il navigue avec « Semaine précédente » / « Semaine suivante » et « Cette semaine ».
- 3a. Il clique directement une cellule de la grille (ex. « Ajouter un renfort, TMA RH, mardi 20 octobre, matin : trou »). Un clic sur l'autre moitié du même jour l'ajoute à la sélection.
- 3b. Il renforce une demi-journée fragile (« seul ») ou couverte : l'encadré l'indique (« Une seule personne, matin : LGA. », « Couverte : 3 disponibles au minimum. Un renfort reste possible. »).
- 5a. Aucune demi-journée cochée : « Aucune demi-journée cochée. Cochez le matin, l'après-midi ou les deux. » ; le bouton est désactivé.
- 6a. Il veut voir plus de candidats : « Afficher les 43 autres », puis « Afficher moins ».
- 6b. Aucun candidat : « Aucun collaborateur hors de la chaîne n'est disponible sur ces demi-journées. »
- 8a. Il renonce : « Annuler » remet la sélection et le candidat par défaut.
- 9a. Il s'est trompé : « Annuler » dans le toast retire le renfort (UC-28).
- 9b. Tous les trous sont comblés : bandeau vert « Plus aucun trou d'ici au 30 novembre. ».

**Règles métier** : une personne n'est renfort que sur une TMA par demi-journée ; un renfort compte comme disponible (§4.1, §4.6). Critères d'acceptation : §5.7.

> **Écart spec** : dans le canvas, le renfort compte dès l'ajout. La spec (§4.6, §9) prévoit un renfort **proposé** : le bouton devient « Proposer le renfort », le toast « Renfort proposé : … », le trou reste compté jusqu'à l'acceptation de la personne (UC-15), et Couverture affiche « Renfort proposé à X ». Les candidats viennent de la liste des renforts possibles de la TMA (UC-32), pas de tout le personnel ; la grille montre les états proposé, accepté, refusé, expiré.

> **Point ouvert (§10)** : un renfort reste-t-il compté dans sa TMA d'origine ? L'écran Astreintes dit oui ; la note « Crée un trou sur RH » de cet écran dit non.

---

### UC-28 · Retirer un renfort

| | |
| --- | --- |
| **Acteur principal** | Responsable de TMA |
| **Acteurs secondaires** | Personne retirée (notifiée), Admin |
| **Écran** | 6 · Renforts |
| **Lot** | 1 |
| **Maquette** | Partiellement câblé : seul le toast « Annuler » retire le renfort qu'on vient d'ajouter |
| **Déclencheur** | Le renfort n'est plus nécessaire (absence annulée, fermeture) |
| **Fréquence** | Rare |

**Objectif** : retirer un renfort existant.

**Scénario nominal**
1. Dans la grille de Renforts, le responsable clique la pastille du renfort, par exemple « + HFA ».
2. Il clique « Retirer le renfort ».
3. Le renfort passe « Retiré » ; la couverture est recalculée ; la personne reçoit l'e-mail « Renfort retiré » (§7).

**Extensions**
- 1a. Juste après l'ajout : il clique « Annuler » dans le toast « Renfort ajouté… ».

**Règles métier** : le responsable peut retirer un renfort à tout moment ; la personne est prévenue (§4.6).

> **Écart canvas** : les pastilles de renfort ne sont pas cliquables ; seul le toast permet de retirer le dernier renfort ajouté.

---

### UC-29 · Régler l'ordre d'escalade d'une TMA

| | |
| --- | --- |
| **Acteur principal** | Responsable de TMA |
| **Acteurs secondaires** | Membres ajoutés ou retirés (notifiés), Admin (toutes les TMA) |
| **Écran** | 9 · TMA et calendriers (`TMA.dc.html`), onglet « Escalade » |
| **Lot** | 1 |
| **Maquette** | Câblé (le glisser-déposer n'est pas câblé, les flèches le sont) |
| **Déclencheur** | Arrivée ou départ d'un membre, changement d'organisation |
| **Fréquence** | Mensuelle |

**Objectif** : choisir qui est appelé, et dans quel ordre, en voyant l'effet sur la couverture avant d'enregistrer.

**Préconditions** : la TMA est une des siennes (toutes pour l'Admin).

**Garanties minimales** : rien n'est appliqué avant « Enregistrer ».

**Garanties en cas de succès** : l'ordre est enregistré, la couverture recalculée, l'enregistrement entre au journal de paramétrage ; les membres ajoutés ou retirés sont notifiés.

**Scénario nominal**
1. Le responsable clique « TMA et calendriers » dans la barre latérale.
2. La colonne « TMA » liste ses TMA : nom, pastille rouge s'il y a un trou à 30 jours, « N personnes · resp. CLE », badge de calendrier. Il clique une TMA, par exemple « Portail Client ».
3. L'en-tête affiche « Responsable : CLE · Claire Lefèvre », « 3 personnes · 7j/7 · fériés maintenus » et le statut (« 1 trou dans les 30 prochains jours » ou « Astreinte assurée sur 30 jours »).
4. L'onglet « Escalade » liste l'« Ordre d'escalade » : niveau, nom (badge « premier appel » au niveau 1), autres TMA de la personne et absences à venir (« Aussi sur Logistique · 4 ½ j d'absence d'ici le 17 nov. »).
5. Il réordonne avec « Monter X au niveau N » / « Descendre X au niveau N ».
6. Il clique « Ajouter une personne » : le panneau « Ajouter en niveau N+1 » liste les comptes existants, groupés « Sans TMA » et « Déjà sur d'autres TMA ». Un clic ajoute la personne en fin d'escalade.
7. Il clique « Retirer » sur une ligne pour retirer une personne.
8. Le bandeau « Aperçu de la couverture » (« en direct ») montre les 30 prochains jours avec les modifications, et la barre « Modifications non enregistrées » résume l'effet : « +9 ½ j avec une seule personne », « crée 1 trou dans les 30 prochains jours », « change l'ordre d'appel, sans effet sur la couverture ».
9. Il clique « Enregistrer ». Toast : « TMA Portail Client enregistrée ».

**Extensions**
- 8a. Il renonce : « Annuler » remet la TMA à son état enregistré.
- 7a. Il retire la dernière personne : « Aucune personne affectée : chaque demi-journée d'astreinte devient un trou. »
- 2a. Il change de TMA avant d'enregistrer : la TMA quittée garde le badge « modifiée ».
- 9a. Il quitte l'écran avec des modifications non enregistrées : une confirmation est demandée (§5.9).
- 1a. Depuis Utilisateurs et droits, l'Admin clique « Gérer les affectations → » sur un utilisateur : l'écran TMA et calendriers s'ouvre (UC-38).

**Règles métier** : rang unique et continu par TMA (§8) ; l'astreinte revient à la première personne disponible ; absences validées et fermetures déduites, demandes en attente non. Critères d'acceptation : §5.9.

**Données du canvas** : retirer HFA de Portail Client donne « +9 ½ j avec une seule personne » ; retirer ADS de Finance donne « +4 ½ j avec une seule personne ».

> **Écart canvas** : la matrice « Rôles et droits » du canvas indique « Gérer les TMA et calendriers : Responsable non ». La spec (§3) donne au responsable le calendrier, les fériés, les fermetures et l'ordre d'escalade de ses TMA. Le canvas n'affiche que la vue Admin (13 TMA).

---

### UC-30 · Régler le calendrier d'astreinte et les jours fériés

| | |
| --- | --- |
| **Acteur principal** | Responsable de TMA |
| **Acteurs secondaires** | Admin (toutes les TMA) |
| **Écran** | 9 · TMA et calendriers, onglet « Calendrier » |
| **Lot** | 1 |
| **Maquette** | Câblé |
| **Déclencheur** | Le client change ses jours ouvrés, ou un férié approche |
| **Fréquence** | Annuelle, ou ponctuelle |

**Objectif** : fixer les jours où la TMA doit avoir quelqu'un d'astreinte, fériés compris.

**Scénario nominal**
1. Dans TMA et calendriers, le responsable choisit la TMA puis l'onglet « Calendrier ».
2. Dans la carte « Jours d'astreinte », il coche ou décoche les jours L M M J V S D, ou applique un modèle : « Lun.–ven. », « Lun.–sam. », « 7j/7 ».
3. Dans la carte « Jours fériés 2026 », il bascule chaque férié entre « Astreinte maintenue » et « Sans astreinte », ou clique « Tout maintenir » / « Aucun ».
4. La carte « Calendrier résultant » montre octobre et novembre (jours d'astreinte, fériés, fermetures, trous) et un résumé (« 60 jours d'astreinte en octobre et novembre 2026 »).
5. L'aperçu de la couverture et la barre « Modifications non enregistrées » se mettent à jour (« ajoute N ½ j d'astreinte »).
6. Il clique « Enregistrer ».

**Extensions**
- 2a. Aucun jour coché : « Aucun jour d'astreinte : la TMA n'est jamais couverte. »
- 3a. Un férié tombe un jour sans astreinte : son interrupteur est désactivé, avec la note « Tombe un dimanche, jour déjà sans astreinte ».
- 6a. « Annuler » : comme UC-29.

**Règles métier** : par défaut lundi à vendredi, aucun férié maintenu ; les 11 fériés de métropole sont calculés automatiquement chaque année (§4.3).

**Données du canvas** : Portail Client travaille 7j/7 et maintient les fériés ; Logistique du lundi au samedi ; les autres du lundi au vendredi.

---

### UC-31 · Gérer les fermetures d'une TMA

| | |
| --- | --- |
| **Acteur principal** | Responsable de TMA |
| **Acteurs secondaires** | Admin (toutes les TMA) |
| **Écran** | 9 · TMA et calendriers, onglet « Fermetures » |
| **Lot** | 1 |
| **Maquette** | Câblé (pas de sélecteur de date ni de motif libre) |
| **Déclencheur** | Le client ferme un jour (maintenance, inventaire, pont) |
| **Fréquence** | Ponctuelle |

**Objectif** : suspendre l'astreinte d'une TMA certains jours, pour qu'ils ne comptent pas comme des trous.

**Scénario nominal**
1. Dans TMA et calendriers, le responsable choisit la TMA puis l'onglet « Fermetures ». L'aide rappelle : « Une fermeture suspend l'astreinte de la TMA : ces jours-là ne comptent pas comme des trous. »
2. Il clique « Ajouter une fermeture ». Le formulaire « Nouvelle fermeture » s'ouvre.
3. Il règle « Du » et « Au » avec les flèches jour précédent / jour suivant.
4. Il choisit un « Motif » : « Maintenance planifiée », « Inventaire », « Séminaire d'équipe » ou « Pont ».
5. Le résumé indique l'effet : « 1 jour · 1 jour d'astreinte suspendu ».
6. Il clique « Ajouter la fermeture ». La fermeture rejoint la liste, triée par date, avec le badge « nouvelle ».
7. Il clique « Enregistrer ».

**Extensions**
- 2a. Il supprime une fermeture avec « Supprimer » sur sa ligne.
- 6a. Il renonce : « Annuler » ferme le formulaire.
- 5a. Une fermeture posée sur un jour de trou : l'aperçu ne compte plus ce trou, avant même l'enregistrement (§5.9).

**Règles métier** : une fermeture par TMA et par date, journée entière, motif facultatif (§4.3, §8). Les fermetures passées sont grisées (« passée »).

**Données du canvas** : Portail Client fermée le 2 oct. (« Migration de l'hébergement ») ; Paie fermée le 30 oct. (« Clôture de la paie »).

> **Écart spec** : le motif est facultatif et libre dans la spec ; le canvas impose une puce parmi quatre.

---

### UC-32 · Gérer la liste des renforts possibles

| | |
| --- | --- |
| **Acteur principal** | Responsable de TMA |
| **Acteurs secondaires** | Admin (toutes les TMA) |
| **Écran** | 9 · TMA et calendriers, nouvelle section « Renforts possibles » |
| **Lot** | 1 |
| **Maquette** | Pas encore maquetté (§9 « Renforts possibles ») |
| **Déclencheur** | Le responsable prépare les renforts de sa TMA |
| **Fréquence** | Rare |

**Objectif** : définir qui peut être proposé en renfort sur la TMA.

**Scénario nominal**
1. Dans TMA et calendriers, le responsable choisit la TMA puis la section « Renforts possibles ».
2. Il ajoute des personnes, hors de l'escalade de la TMA.
3. Il en retire.
4. Il clique « Enregistrer ».

**Extensions**
- 2a. Une personne de l'escalade ne peut pas être ajoutée (§4.6).
- 4a. Liste vide : l'écran Renforts l'indique et renvoie ici (§5.7).

**Règles métier** : l'écran Renforts ne propose que les personnes de cette liste (§9).

---

### UC-33 · Exporter en CSV

| | |
| --- | --- |
| **Acteur principal** | Responsable de TMA |
| **Acteurs secondaires** | Admin |
| **Écran** | 2 · Planning ; 5 · Couverture |
| **Lot** | 1 |
| **Maquette** | Pas encore maquetté (§9 « Export CSV ») |
| **Déclencheur** | Besoin de partager ou d'analyser les données dans Excel |
| **Fréquence** | Mensuelle |

**Objectif** : obtenir un fichier CSV de la période et des filtres affichés.

**Scénario nominal**
1. Sur le Planning ou la Couverture, le responsable règle la période et les filtres.
2. Il clique « Exporter ».
3. Un fichier CSV (UTF-8, séparateur point-virgule) est téléchargé :
   - Planning : une ligne par collaborateur et demi-journée absente (date, demi-journée, identifiant, nom, TMA, type, statut) ;
   - Couverture : une ligne par TMA et demi-journée, avec l'état et les disponibles dans l'ordre.

**Règles métier** : réservé aux responsables et à l'Admin (§3) ; fichier ouvrable tel quel dans Excel (§9, Exports).

---

## E. Admin

L'Admin a aussi tous les use cases des sections B, C et D, sur toutes les TMA.

### UC-34 · Désigner les responsables d'une TMA

| | |
| --- | --- |
| **Acteur principal** | Admin |
| **Écran** | 9 · TMA et calendriers, onglet « Responsables » |
| **Lot** | 1 |
| **Maquette** | Câblé |
| **Déclencheur** | Création d'une TMA, changement d'encadrement |
| **Fréquence** | Rare |

**Objectif** : choisir qui valide les absences de la TMA et peut y ajouter des renforts.

**Garanties minimales** : une TMA garde toujours au moins un responsable.

**Scénario nominal**
1. Dans TMA et calendriers, l'Admin choisit la TMA puis l'onglet « Responsables ». L'aide rappelle : « Un responsable valide les absences des personnes de la TMA et peut ajouter des renforts sur ses demi-journées. Il n'a pas besoin d'en faire partie. »
2. La liste montre chaque responsable : nom et « Administratrice · responsable de 5 TMA » ou « Responsable · responsable de 2 TMA · membre de l'escalade ».
3. Il clique « Ajouter un responsable » et choisit une personne dans « Responsables existants » ou « Membres de la TMA ».
4. Il retire un responsable avec « Retirer ».
5. Il clique « Enregistrer ».

**Extensions**
- 4a. Il ne reste qu'un responsable : « Retirer » est désactivé (« Une TMA garde au moins un responsable »).
- 3a. Le futur responsable n'est ni responsable ailleurs ni membre de la TMA : l'Admin doit pouvoir choisir n'importe quel compte (§3 : le responsable peut ne pas être membre de l'escalade).

**Règles métier** : plusieurs responsables par TMA, aux droits identiques (§3, §8). « Responsable » est une désignation par TMA, pas un rôle de compte (§9).

> **Écart canvas** : le panneau n'offre qu'une liste figée de responsables existants et les membres de la TMA. Un responsable ne doit pas voir cet onglet en modification (§5.9).

---

### UC-35 · Créer une TMA

| | |
| --- | --- |
| **Acteur principal** | Admin |
| **Écran** | 9 · TMA et calendriers, bouton « Nouvelle TMA » |
| **Lot** | 1 |
| **Maquette** | Non câblé |
| **Déclencheur** | Un nouveau client ou une nouvelle application à maintenir |
| **Fréquence** | Rare |

**Objectif** : ajouter une TMA à Planastre.

**Garanties en cas de succès** : la TMA existe, avec au moins un responsable, et apparaît dans tous les écrans.

**Scénario nominal**
1. En bas de la colonne « TMA », l'Admin clique « Nouvelle TMA ».
2. Il saisit le nom de la TMA.
3. Il nomme au moins un responsable (UC-34).
4. Il règle l'escalade (UC-29) et le calendrier (UC-30) ; par défaut lundi à vendredi, aucun férié maintenu.
5. Il clique « Enregistrer ». La TMA rejoint la liste.

**Extensions**
- 4a. Il enregistre sans membre : l'aperçu montre un trou sur chaque demi-journée travaillée (§5.9).

**Règles métier** : une TMA a au moins un responsable (§8). Réservé à l'Admin (§3).

---

### UC-36 · Rechercher et filtrer les utilisateurs

| | |
| --- | --- |
| **Acteur principal** | Admin |
| **Écran** | 7 · Utilisateurs et droits (`Utilisateurs.dc.html`), onglet « Utilisateurs » |
| **Lot** | 1 |
| **Maquette** | Partiellement câblé : filtre par rôle et pagination câblés, recherche non câblée |
| **Déclencheur** | L'Admin cherche un compte |
| **Fréquence** | Hebdomadaire |

**Objectif** : retrouver un compte et voir son rôle, ses affectations et son statut du jour.

**Scénario nominal**
1. L'Admin clique « Utilisateurs et droits » dans la barre latérale.
2. L'onglet « Utilisateurs (54) » s'affiche. Le tableau a les colonnes « Collaborateur », « Rôle », « Affectations · niveau » (« Finance 1 »), « Responsable de », « Statut le 19 oct. ».
3. Il tape un nom ou un identifiant dans « Rechercher un collaborateur » (« Nom ou identifiant ») : la liste se filtre.
4. Il filtre par rôle : « Tous 54 », « Admin 1 », « Responsable 4 », « Utilisateur 48 ». Le filtre revient à la page 1.
5. Il pagine avec « Page précédente » / « Page suivante » (« 1–13 sur 54 », « Page 1 / 5 »).
6. Il ouvre le menu d'actions « ⋯ » d'une ligne : UC-38 à UC-40.

**Règles métier** : statut du jour : disponible, d'astreinte, renfort, absent (§5.8). « Les identifiants servent aussi de code dans le planning. »

**Données du canvas** : BMA, Bastien Marchand, badge « Nouveau », « Aucune TMA pour l'instant », statut « À affecter à une TMA » ; ADS « D'astreinte · Finance » ; HFA « Renfort · TMA RH ».

> **Écart canvas** : la recherche ne filtre pas ; le filtre « Visiteur 1 » et le compte JRO sont à retirer (annexe B).

---

### UC-37 · Créer un compte utilisateur

| | |
| --- | --- |
| **Acteur principal** | Admin |
| **Écran** | 7 · Utilisateurs et droits, bouton « Ajouter un utilisateur » |
| **Lot** | 1 |
| **Maquette** | Non câblé |
| **Déclencheur** | Arrivée d'un collaborateur |
| **Fréquence** | Mensuelle |

**Objectif** : donner accès à Planastre à une nouvelle personne.

**Garanties minimales** : un identifiant déjà pris ou qui n'a pas trois lettres est refusé.

**Garanties en cas de succès** : le compte existe et la personne peut se connecter.

**Scénario nominal**
1. L'Admin clique « + Ajouter un utilisateur ».
2. Il saisit l'identifiant (trois lettres, unique), le nom, l'e-mail et le rôle (Collaborateur ou Admin).
3. Il valide. Le compte apparaît dans la liste avec le badge « Nouveau » et le statut « À affecter à une TMA ».
4. Il affecte la personne à une ou plusieurs TMA (UC-29), via « Gérer les affectations → ».

**Extensions**
- 3a. Identifiant déjà pris ou mal formé : la création est refusée avec un message (§5.8).

**Règles métier** : identifiant unique de trois lettres, qui sert de code dans le planning (§8). Rôle de compte : Collaborateur ou Admin ; « Responsable » est une désignation par TMA (§8, §9).

---

### UC-38 · Modifier le profil et le rôle d'un utilisateur

| | |
| --- | --- |
| **Acteur principal** | Admin |
| **Écran** | 7 · Utilisateurs et droits, menu « ⋯ » d'une ligne |
| **Lot** | 1 |
| **Maquette** | Non câblé (« Modifier le profil ») ; « Gérer les affectations → » est câblé |
| **Déclencheur** | Changement de nom, d'e-mail ou de rôle |
| **Fréquence** | Rare |

**Objectif** : mettre à jour un compte.

**Scénario nominal**
1. L'Admin clique « ⋯ » (« Actions pour Antoine Desmarais ») sur la ligne.
2. Le menu propose « Modifier le profil », « Gérer les affectations → », « Réinitialiser le mot de passe », et la désactivation (UC-40).
3. Il clique « Modifier le profil », change le nom, l'e-mail ou le rôle, puis enregistre.

**Extensions**
- 3a. Il clique « Gérer les affectations → » : l'écran TMA et calendriers s'ouvre pour régler les escalades (UC-29).

**Règles métier** : « Les droits sont fixés par rôle. Pour changer ce qu'un collaborateur peut faire, changez son rôle dans l'onglet Utilisateurs. » (onglet « Rôles et droits »).

> **Écart canvas** : aucun contrôle ne permet de changer le rôle, alors que l'onglet « Rôles et droits » y renvoie.

---

### UC-39 · Réinitialiser le mot de passe d'un utilisateur

| | |
| --- | --- |
| **Acteur principal** | Admin |
| **Acteurs secondaires** | Utilisateur (reçoit le lien) |
| **Écran** | 7 · Utilisateurs et droits, menu « ⋯ » |
| **Lot** | 1 |
| **Maquette** | Non câblé |
| **Déclencheur** | Un utilisateur a oublié son mot de passe (UC-02) |
| **Fréquence** | Rare |

**Objectif** : permettre à l'utilisateur de choisir un nouveau mot de passe.

**Scénario nominal**
1. L'Admin clique « ⋯ » sur la ligne, puis « Réinitialiser le mot de passe ».
2. Planastre envoie à l'utilisateur l'e-mail « Réinitialisation du mot de passe », avec un lien à durée limitée (§7).
3. L'utilisateur suit le lien (UC-02, étape 5).

---

### UC-40 · Désactiver un compte

| | |
| --- | --- |
| **Acteur principal** | Admin |
| **Écran** | 7 · Utilisateurs et droits, menu « ⋯ » |
| **Lot** | 1 |
| **Maquette** | Non câblé (le canvas propose « Supprimer l'utilisateur ») |
| **Déclencheur** | Départ d'un collaborateur |
| **Fréquence** | Rare |

**Objectif** : retirer l'accès d'une personne sans perdre son historique.

**Garanties en cas de succès** : le compte ne peut plus se connecter, sort des escalades, et son historique reste consultable.

**Scénario nominal**
1. L'Admin clique « ⋯ » sur la ligne, puis « Désactiver ».
2. Il confirme.
3. Le compte est désactivé : connexion impossible (UC-01, extension 5a), retrait des escalades (l'aperçu de couverture des TMA concernées est recalculé), historique conservé.

**Règles métier** : désactiver plutôt que supprimer (§8, §9). Critères d'acceptation : §5.8.

> **Écart spec** : le canvas affiche « Supprimer l'utilisateur », en rouge, sans confirmation. La spec le remplace par « Désactiver » (§9).

---

### UC-41 · Consulter la matrice des rôles et droits

| | |
| --- | --- |
| **Acteur principal** | Admin |
| **Écran** | 7 · Utilisateurs et droits, onglet « Rôles et droits » |
| **Lot** | 1 |
| **Maquette** | Câblé (lecture seule) |
| **Déclencheur** | L'Admin vérifie ce qu'un rôle permet |
| **Fréquence** | Rare |

**Objectif** : savoir ce que chaque rôle peut faire.

**Scénario nominal**
1. Dans Utilisateurs et droits, l'Admin clique l'onglet « Rôles et droits ».
2. La matrice affiche, en lecture seule, chaque droit (« Voir le planning », « Déclarer pour soi », « Déclarer pour un autre », « Valider les absences de ses TMA », « Ajouter des renforts », « Gérer les TMA et calendriers », « Gérer les utilisateurs ») et, par rôle, « oui » avec sa portée (« ses TMA », « toutes les TMA ») ou « non ».

**Règles métier** : la matrice affichée doit être celle du §3.

> **Écart canvas** : la matrice du canvas a une colonne Visiteur (à retirer) et indique « Gérer les TMA et calendriers : Responsable non », alors que la spec donne au responsable le paramétrage de ses TMA, sauf la liste des responsables (§3).

---

### UC-42 · Saisir un temps partiel

| | |
| --- | --- |
| **Acteur principal** | Admin |
| **Acteurs secondaires** | Collaborateur concerné |
| **Écran** | 3 · Déclarer une absence, type « T Temps partiel » |
| **Lot** | 1 |
| **Maquette** | Partiellement câblé : les jours à répéter sont câblés, les dates sont figées |
| **Déclencheur** | Un collaborateur passe à temps partiel |
| **Fréquence** | Rare |

**Objectif** : enregistrer des demi-journées récurrentes d'absence sur une période.

**Garanties en cas de succès** : le temps partiel est validé d'office et ses demi-journées comptent comme une absence validée.

**Scénario nominal**
1. L'Admin clique « Déclarer une absence » et choisit le collaborateur (UC-23).
2. Il choisit le type « T Temps partiel ». Le bloc « Période » devient « À partir du » et un sous-bloc de répétition apparaît.
3. Dans « Répéter chaque », il active les jours (L M M J V) et, pour chacun, la demi-journée (« Matin » / « Après-midi »).
4. Il fixe la « Date de fin de la répétition ».
5. Le compteur affiche par exemple « 1 jour la première semaine · 2 ½ j, puis chaque semaine jusqu'au 30 nov. » ; l'impact sur l'astreinte est calculé.
6. Il clique « Envoyer pour validation » : le temps partiel est enregistré « Validé ».

**Extensions**
- 3a. Aucun jour choisi : « Aucun jour choisi » ; « Choisissez au moins un jour à répéter pour calculer l'impact. » L'envoi doit être impossible.

**Règles métier** : saisi par l'Admin seulement, validé d'office (§4.4) ; ses demi-journées sont exclues du contrôle de chevauchement (§4.4).

**Données du canvas** : Sophie Roux, les mercredis après-midi du 4 au 25 nov.

> **Écart canvas** : l'impact n'est calculé que sur la première semaine ; le récapitulatif reste possible avec 0 jour (« chaque , du 26 oct. au 30 nov. · 0 ½ j ») ; les champs « Au » et « Date de fin de la répétition » coexistent sans sens défini. Le temps partiel de SRO apparaît « en attente » dans À valider, alors qu'il est validé d'office.

---

### UC-43 · Régler les types d'absence et les délais de prévenance

| | |
| --- | --- |
| **Acteur principal** | Admin |
| **Écran** | 7 · Utilisateurs et droits, nouvel onglet « Types d'absence » |
| **Lot** | 1 |
| **Maquette** | Pas encore maquetté (§9) |
| **Déclencheur** | La politique de prévenance change |
| **Fréquence** | Rare |

**Objectif** : fixer le délai de prévenance de chaque type d'absence.

**Scénario nominal**
1. Dans Utilisateurs et droits, l'Admin ouvre l'onglet « Types d'absence ».
2. La liste montre les 7 types (libellé, lettre, teinte, validation requise, délai).
3. Il change le délai d'un type, par exemple Congés 7 jours, RTT 2 jours.
4. Il enregistre. Les nouvelles demandes hors délai portent le marqueur « Hors délai » (§4.4).

---

### UC-44 · Consulter le journal de paramétrage

| | |
| --- | --- |
| **Acteur principal** | Admin |
| **Écran** | 7 · Utilisateurs et droits, nouvel onglet « Journal » |
| **Lot** | 1 |
| **Maquette** | Pas encore maquetté (§9) |
| **Déclencheur** | L'Admin cherche qui a changé un paramétrage |
| **Fréquence** | Ponctuelle |

**Objectif** : retrouver l'avant et l'après de chaque enregistrement fait dans TMA et calendriers et dans Utilisateurs et droits.

**Scénario nominal**
1. L'Admin ouvre l'onglet « Journal ».
2. La liste montre, en lecture seule : auteur, date, objet, action, avant, après.
3. Il filtre par TMA et par auteur.

**Règles métier** : chaque enregistrement entre au journal (§5.9, §9 Historique).

---

## Annexe A — Éléments sans use case

Ces éléments sont dessinés dans le canvas mais n'ont de cible ni dans le canvas ni dans la spec. Ils restent à définir ou à retirer.

| Élément | Où | État |
| --- | --- | --- |
| Bouton « Rechercher » (Ctrl K) | Barre latérale de tous les écrans | Non câblé ; aucune cible dans la spec |
| Champ « Rechercher une TMA » | 9 · TMA et calendriers | Non câblé |
| Poignée « Glisser pour réordonner » | 9 · onglet Escalade | Décorative ; les flèches suffisent (UC-29) |
| Pastille rouge de la cloche | En-tête | Toujours affichée, même sans notification non lue |
| Illustration de la colonne droite | 1 · Connexion | Décorative ; elle ne doit pas montrer de données réelles avant connexion |
| Cases de la grille du Planning, de la Couverture, du calendrier de Mon espace | 2, 5, 13 | Non cliquables ; le clic sur une absence ouvrira son détail (UC-24) |

## Annexe B — Corrections à apporter au canvas

Le canvas n'est pas modifié par ce document. Corrections relevées :

1. **Rôle Visiteur** (écran 7) : retirer le rôle « Visiteur », le compte JRO (Julie Robert, « Consultation seule »), le filtre « Visiteur 1 » et la colonne Visiteur de la matrice « Rôles et droits ». Planastre a trois rôles ; une personne qui n'a pas de compte ne voit que l'écran Connexion.
2. **Matrice des droits** (écran 7) : aligner « Gérer les TMA et calendriers » sur le §3 (Responsable : ses TMA, sauf la liste des responsables).
3. **Renforts proposés** (écrans 5, 6, 11) : remplacer « Ajouter le renfort » par « Proposer le renfort », et afficher les états proposé, accepté, refusé, expiré (§4.6).
4. **Supprimer l'utilisateur** (écran 7) : remplacer par « Désactiver », avec confirmation.
5. **Types proposés au collaborateur** (écran 3) : ni Maladie ni Temps partiel pour un collaborateur ; ajouter « A Absence » (§4.4).
6. **Temps partiel** (écran 4) : retirer la demande de SRO de la file, le temps partiel étant validé d'office.
7. **Navigation par rôle** : afficher la navigation Collaborateur sur les écrans vus par un collaborateur, et masquer « Ajouter un renfort » pour lui (écran 11).
8. **Liens contextuels** : « Ajouter un renfort », « Prévoir un renfort », « Examiner » et « Voir les demandes » doivent ouvrir l'écran cible sur la TMA, la date ou la demande concernée.
9. **Badges** : calculer « À valider » et « Couverture » sur tous les écrans, comme sur l'Accueil.

## Annexe C — E-mails et notifications

Les e-mails partent dès le lot 1, sans action à l'écran : ils sont déclenchés par les use cases ci-dessus. Tableau complet au §7 de la spec.

| Événement | Use case déclencheur |
| --- | --- |
| Nouvelle demande | UC-10, UC-23 |
| Demande validée, refusée | UC-18, UC-19, UC-20 |
| Demande en attente annulée | UC-12 |
| Annulation demandée, acceptée ou refusée | UC-13, UC-25 |
| Absence saisie pour vous | UC-23 |
| Renfort proposé, accepté, refusé, expiré, retiré | UC-27, UC-15, UC-28 |
| Trou apparu, trou résorbé | Recalcul après tout use case qui change absences, escalades, calendriers ou renforts |
| Ajout ou retrait dans une escalade | UC-29 |
| Réinitialisation du mot de passe | UC-39 |
