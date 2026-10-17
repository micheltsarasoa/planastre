# Planastre v2 — Spécification fonctionnelle

Oct 17, 2026 · @Michel Tsarasoa

## 1. Contexte et périmètre

Planastre v2 remplace la v1.5 pour planifier les absences et garantir qu'au moins une personne est d'astreinte sur chaque TMA, chaque demi-journée travaillée. Le comportement est décrit ici ; l'apparence de référence est le [canvas Claude Design](https://claude.ai/artifact/6ca93k6maigUh7bZBC8zos), écrans 1 à 13, en thème sombre et clair.

- **Source de vérité** : le canvas. Le code PHP v1.5 n'est pas une référence fonctionnelle.
- **Nature** : spec fonctionnelle, sans stack imposée. Lecteurs : l'équipe SPC et Claude Code. Chaque écran porte des critères d'acceptation testables (Étant donné / Quand / Alors).
- **Données du canvas** : fictives. Elles servent d'exemples dans les critères (aujourd'hui = lundi 19 octobre 2026).
- **Prérequis** : import ponctuel des données v1.5 (utilisateurs, TMA, affectations, absences futures), spécifié à part.

| Lot | Écrans du canvas | Objectif |
| --- | --- | --- |
| Lot 1 | 1 Connexion · 2 Planning · 3 Déclarer une absence · 4 À valider · 5 Couverture · 6 Renforts · 7 Utilisateurs et droits · 8 Planning vide · 9 TMA et calendriers · 11 Astreintes · e-mails | Remplacer la v1.5 |
| Lot 2 | 10 Accueil responsable · 12 Notifications · 13 Espace collaborateur | Pilotage et libre-service |
| Hors lot | Avant / après · Identité Planastre | Illustration et charte, rien à développer |

## 2. Glossaire

Ces termes sont imposés dans l'interface, les e-mails et les messages d'erreur. « Personne d'astreinte », « aucune astreinte » et « attribution » sont interdits à l'écran.

| Terme | Définition | Libellés à l'écran |
| --- | --- | --- |
| TMA | Équipe de maintenance d'une application client. Elle a un calendrier, des membres ordonnés et un ou plusieurs responsables. | « TMA Finance » |
| Demi-journée | Unité de planification : matin ou après-midi. | « matin », « après-midi » ; en-têtes étroits « MAT », « APM » |
| Ordre d'escalade | Ordre dans lequel on appelle les membres d'une TMA : 1er, 2e, 3e… | « 1er », « 2e » |
| Disponible | Membre ou renfort accepté, non absent, sur une demi-journée travaillée et non fermée de la TMA. | — |
| Trou | Demi-journée travaillée où une TMA n'a aucun disponible. Des demi-journées consécutives forment un seul trou. | « Trou » ; titre « TMA X sans astreinte » ; légende « Trou : aucun disponible » |
| Trou si validé | Trou qui apparaîtrait si les demandes en attente étaient validées. | « Trou si validé » ; sous-libellé « si validé » |
| Seul | Une seule personne disponible sur la demi-journée. | « une seule personne » ; sous-libellé « seul » |
| Renfort | Personne hors de l'escalade d'une TMA, ajoutée sur une demi-journée précise. Ne compte qu'une fois accepté. | « Renfort », écran « Renforts » |
| Fermeture | Jour où une TMA ne demande pas d'astreinte (client fermé). | « Fermé » |
| Jour sans astreinte | Jour non travaillé par la TMA (week-end ou férié selon son calendrier). | « Pas d'astreinte ce jour (week-end, férié) » |
| Demande | Absence en attente de validation. | « En attente » |

Compteurs : « n ½ j » pour les demi-journées. Un trou compté dans un titre est une période continue.

## 3. Rôles et droits

Trois rôles. Le Responsable de TMA n'est pas un compte à part : c'est un collaborateur que l'admin nomme responsable d'une ou plusieurs TMA, membre ou non de leur escalade. Ses droits étendus valent uniquement sur ces TMA. Une TMA peut avoir plusieurs responsables, aux droits identiques.

| Action | Collaborateur | Responsable de TMA | Admin |
| --- | --- | --- | --- |
| Voir Planning, Astreintes, Couverture, Renforts | toutes les TMA | toutes les TMA | toutes les TMA |
| Voir le type d'absence, y compris maladie | oui (voir §10) | oui | oui |
| Demander une absence pour soi | oui | oui | oui |
| Annuler sa demande en attente | oui | oui | oui |
| Demander l'annulation de son absence validée | oui | oui | — |
| Saisir une absence pour un autre, maladie et dates passées comprises | non | membres de ses TMA | tous |
| Saisir un temps partiel | non | non | oui |
| Valider ou refuser une demande (motif obligatoire au refus) | non | membres de ses TMA | toutes |
| Annuler une absence validée | non | membres de ses TMA | toutes |
| Gérer la liste des renforts possibles | non | ses TMA | toutes |
| Proposer un renfort | non | ses TMA | toutes |
| Accepter ou refuser un renfort proposé | pour soi | pour soi | pour soi |
| Calendrier, fériés travaillés, fermetures, ordre d'escalade | non | ses TMA | toutes |
| Ajouter ou retirer des membres (comptes existants) | non | ses TMA | toutes |
| Créer une TMA, nommer ses responsables | non | non | oui |
| Créer ou désactiver un compte, réinitialiser un mot de passe | non | non | oui |
| Régler les délais de prévenance | non | non | oui |
| Exporter en CSV (Planning, Couverture) | non | oui | oui |
| Consulter le journal de paramétrage | non | non | oui |

Règles transverses :

- Personne ne valide sa propre demande. Celle d'un responsable est validée par un autre responsable d'une de ses TMA ou par l'admin.
- Un droit refusé masque l'action à l'écran et est refusé côté serveur.
- Le canvas montre aussi un rôle Visiteur (lecture seule) : non retenu, voir §10.

## 4. Règles métier

Une TMA est couverte sur une demi-journée dès qu'une personne y est disponible. Trous, alertes, impact des validations et ordre d'appel découlent tous du calcul 4.1, recalculé immédiatement après chaque modification.

### 4.1 Disponibles d'une TMA sur une demi-journée

1. Jour non travaillé par la TMA (hors de ses jours, ou férié si elle ne travaille pas les fériés) : « pas d'astreinte », exclu de tous les calculs.
2. Jour de fermeture de la TMA : « fermé », exclu de tous les calculs.
3. Disponibles = les membres dans l'ordre d'escalade, moins ceux qui ont une absence validée ou en annulation demandée sur cette demi-journée, puis les renforts acceptés de cette demi-journée non absents.
4. Zéro disponible = trou ; un seul = « seul » ; deux ou plus = couvert.

- Une absence porte sur une ou plusieurs demi-journées ; une journée entière couvre matin et après-midi.
- L'absence d'un collaborateur compte sur toutes ses TMA.
- Une demande en attente ne retire personne, sauf dans le calcul « trou si validé ».
- Un renfort proposé mais pas encore accepté ne compte pas.

### 4.2 Trous et trous si validé

- Un trou est une suite de demi-journées travaillées consécutives sans disponible pour une TMA. Les jours non travaillés et fermés ne coupent pas la suite : vendredi après-midi puis lundi matin forment un seul trou de 2 ½ j.
- Un trou si validé est une suite de demi-journées couvertes aujourd'hui qui deviendraient des trous si toutes les demandes en attente étaient validées.
- Pour chaque demande, l'écran À valider affiche son impact seule : « Valider crée un trou », « Trou si validé avec la demande de X » ou « Sans effet ».
- Le badge du menu Couverture compte les trous des 30 prochains jours, aujourd'hui compris.

### 4.3 Calendriers, fériés et fermetures

- Chaque TMA a ses jours travaillés (lundi à dimanche, cochables) et, pour chaque jour férié de l'année, le choix de maintenir ou non l'astreinte (raccourcis « Tout maintenir » et « Aucun »). Par défaut : lundi à vendredi, aucun férié maintenu.
- Les 11 jours fériés légaux de métropole sont calculés automatiquement, Pâques, Ascension et Pentecôte comprises. Aucune saisie annuelle.
- Une fermeture est une date par TMA, journée entière, avec un motif facultatif.
- Exemples du canvas : Portail Client travaille 7 j/7 et les fériés ; Logistique du lundi au samedi ; les autres du lundi au vendredi.

### 4.4 Demandes d'absence

| Type | Lettre | Saisi par | Validation | Délai de prévenance par défaut |
| --- | --- | --- | --- | --- |
| Congés | C | le collaborateur | oui | 7 jours |
| RTT | R | le collaborateur | oui | 2 jours |
| Absence (autre) | A | le collaborateur | oui | 0 |
| Mission interne | I | le collaborateur | oui | 0 |
| Mission externe | E | le collaborateur | oui | 0 |
| Maladie | M | un responsable ou l'admin | validée d'office | non applicable |
| Temps partiel | T | l'admin, récurrent (jour et demi-journée de la semaine, sur une période) | validé d'office | non applicable |

- Unité : la demi-journée. Une demande va d'une date et demi-journée de début à une date et demi-journée de fin.
- Une demande qui chevauche une absence existante du même collaborateur, en attente ou validée, est refusée à la saisie avec un message qui nomme l'absence en conflit. Les demi-journées de temps partiel sont exclues de ce contrôle : une demande peut les englober et elles restent comptées comme temps partiel.
- Le collaborateur ne peut pas saisir de date passée. Un responsable ou l'admin le peut, pour régulariser.
- Le délai de prévenance se compte en jours calendaires entre la saisie et le début. Une demande hors délai est enregistrée et porte le marqueur « Hors délai » dans À valider et dans l'e-mail au responsable. L'admin règle le délai par type.

### 4.5 Cycle de vie d'une absence

&#91;embedded content: cycle de vie d'une absence · 5 états\]

Le collaborateur annule librement tant que la demande est en attente ; une fois validée, il ne peut que demander l'annulation. Maladie et temps partiel entrent directement en « Validée ».

- Un seul responsable d'une des TMA du collaborateur suffit pour décider. La première décision l'emporte ; un second décideur simultané voit « Déjà traitée par X ».
- Valider une demande qui crée un trou affiche l'avertissement d'impact mais n'est jamais bloqué.
- Le refus exige un motif, transmis au collaborateur.
- Après une validation, le toast propose « Annuler » ; la demande revient alors en attente. L'e-mail de décision part à la fermeture du toast.

### 4.6 Renforts

&#91;embedded content: cycle de vie d'un renfort · 5 états\]

Tant que la personne n'a pas accepté, le trou reste compté ; refus, expiration et retrait préviennent le responsable ou la personne (§7).

- Chaque TMA a une liste de renforts possibles tenue par ses responsables. Une personne de l'escalade de la TMA ne peut pas y figurer. Une personne n'est renfort que sur une TMA par demi-journée.
  - Un renfort reste compté dans ses propres TMA pendant son renfort, comme sur l'écran Astreintes (« aussi renfort RH »). L'écran Renforts du canvas suggère l'inverse : à trancher, §10.
- Le responsable propose un renfort de la liste sur une ou plusieurs demi-journées. Les personnes absentes sur ces demi-journées sont grisées.
- Tant que la proposition n'est pas acceptée, le trou reste compté et Couverture affiche « Renfort proposé à X ».
- Sans réponse au début de la demi-journée, la proposition expire et le responsable est alerté. Début par défaut : 8 h le matin, 14 h l'après-midi (à confirmer, §10).
- Si un renfort accepté devient absent, il cesse de compter et le trou réapparaît, avec alerte.
- Le responsable peut retirer un renfort à tout moment ; la personne est prévenue.

### 4.7 Ordre d'appel

Pour une TMA et une demi-journée, on appelle les disponibles dans l'ordre : membres selon l'escalade (1er, 2e…), puis renforts acceptés. Les membres absents restent listés, barrés, avec le type d'absence.

## 5. Écrans du lot 1

Chaque écran reprend la maquette du canvas indiquée entre parenthèses, en thème sombre et clair. Les critères utilisent les données du canvas, aujourd'hui = lundi 19 octobre 2026.

### 5.0 Cadre commun (tous les écrans)

Chaque écran connecté partage la même barre latérale et le même en-tête. Ils sont livrés au lot 1, sauf les entrées qui mènent à un écran du lot 2.

- Barre latérale : navigation selon le rôle (collaborateur : Mon espace, Planning, Astreintes, Absences ; responsable et admin : Planification puis Paramètres), badges « À valider » et « Couverture ». Bouton « Replier le menu » / « Déplier le menu » : 232 px dépliée, 64 px repliée, icônes seules.
- Pied de la barre latérale : avatar, nom, rôle et identifiant. Un clic ouvre le « Menu du profil » : « Mon compte », « Mes absences », « Préférences de notifications ». Au lot 1, ces trois entrées sont masquées (écrans du lot 2).
- Bouton « Se déconnecter » à côté du profil, visible barre dépliée ou repliée : il ferme la session et ramène à Connexion (écran 1).
- En-tête : fil d'Ariane, « Déclarer une absence », cloche des notifications (lot 2) et bouton de thème. Le bouton bascule entre sombre et clair ; son libellé dit le thème actuel et l'action (« Thème sombre (passer au thème clair) »). Le choix est conservé pour les visites suivantes.

Critères d'acceptation :

- Étant donné un utilisateur connecté, quand il clique « Se déconnecter », alors il revient sur Connexion et « Retour » ne rouvre aucun écran connecté.
- Étant donné le thème sombre, quand il clique le bouton de thème, alors l'écran passe en clair sans perdre la page ni les filtres, et reste en clair à la connexion suivante.
- Étant donné le menu du profil ouvert, quand il clique ailleurs ou appuie sur Échap, alors le menu se ferme.

### 5.1 Connexion (écran 1)

Permet d'entrer dans l'application avec son identifiant SPC à trois lettres.

- Champs : identifiant, mot de passe, case « Rester connecté sur cet ordinateur ». Bouton « Se connecter ».
- « Mot de passe oublié ? » indique que l'admin envoie un lien de réinitialisation. En lot 1, ce lien est le seul moyen de changer son mot de passe ; le changement libre arrive avec Mon compte (lot 2).
- Après connexion : Planning en lot 1 ; en lot 2, Accueil pour un responsable ou l'admin, Mon espace pour un collaborateur.

Critères d'acceptation :

- Étant donné un compte actif TBE, quand il saisit son identifiant et son mot de passe, alors il arrive sur sa page d'accueil.
- Étant donné un mot de passe faux ou un compte désactivé, quand il se connecte, alors il voit « Identifiant ou mot de passe incorrect », sans préciser lequel.

### 5.2 Planning (écrans 2 et 8)

Montre les absences de chacun et la couverture de chaque TMA sur deux mois, demi-journée par demi-journée.

- Une ligne par collaborateur, groupée par TMA ; une colonne par demi-journée. En-têtes et première colonne restent fixes au défilement.
- Filtres : TMA (sélection multiple, « Toutes »), « Avec trou ». Navigation par période, « Aujourd'hui », vue Semaine.
- Cellule d'absence : lettre du type (§4.4) et teinte (absence, mission interne, mission externe). Une demande en attente est hachurée. Jours sans astreinte et TMA fermée sont grisés.
- Bande « Couverture d'astreinte » sous chaque TMA : hauteur = nombre de disponibles ; ambre = une seule personne ; rose pleine hauteur = trou ; marque « Trou si validé ».
- Actions : « Déclarer une absence » (en-tête), « Ajouter un renfort » sur un trou (responsable de la TMA), export CSV de la période filtrée (responsable, admin).
- États : aucune TMA sélectionnée ; aucun trou sur la période ; planning vide pour un nouveau collaborateur sans TMA ni absence (écran 8), qui peut déjà déclarer une absence.

Critères d'acceptation :

- Étant donné la demande en attente de TBE du 26 au 30 oct., alors ses cellules sont hachurées et la bande Logistique marque « Trou si validé » les 29 et 30 oct.
- Étant donné le filtre « Avec trou », alors seules les TMA ayant au moins un trou sur la période s'affichent.
- Étant donné l'export CSV, alors il contient une ligne par collaborateur et demi-journée absente : date, demi-journée, identifiant, nom, TMA, type, statut.

### 5.3 Déclarer une absence (écran 3)

Panneau de saisie d'une demande, avec son impact sur l'astreinte avant l'envoi.

- Champs : collaborateur (soi, ou un autre selon les droits, avec la mention du droit), type, début et fin avec demi-journée, commentaire facultatif. Pour le temps partiel (admin) : « Répéter chaque » jour et demi-journée, date de fin de la répétition.
- « Validation par » nomme les responsables des TMA du collaborateur.
- Vérifications en direct : chevauchement ; délai de prévenance (« Hors délai », sans blocage) ; impact sur chaque TMA du collaborateur si la demande est validée (couverte, une seule personne, trou).
- « Envoyer pour validation » confirme « Demande envoyée à X » ; la demande apparaît hachurée sur le planning. Une maladie saisie par un responsable est enregistrée validée.

Critères d'acceptation :

- Étant donné une demande qui chevauche une absence de TBE déjà validée, alors l'envoi est impossible et le message nomme l'absence en conflit. En revanche, SRO peut demander des congés du lundi au vendredi malgré son temps partiel du mercredi après-midi.
- Étant donné des congés qui commencent dans 3 jours, alors la vérification affiche « Hors délai » et l'envoi reste possible.
- Étant donné un collaborateur, quand il choisit une date passée, alors l'envoi est impossible.
- Étant donné une demande qui laisserait zéro disponible sur une demi-journée d'une de ses TMA, alors l'impact affiche « Trou » pour cette demi-journée avant l'envoi.

### 5.4 À valider (écran 4)

File de décision du responsable : chaque demande montre son effet sur l'astreinte.

- Onglets En attente, Validées, Refusées. Périmètre : membres des TMA du responsable ; tout pour l'admin.
- Par demande : collaborateur, type, période, saisie par et le, commentaire, marqueur « Hors délai », impact (« Actuellement » et « Si validé »), lien « Trou si validé avec la demande de X ».
- Détails : ordre d'escalade de chaque TMA concernée, avant et après.
- Actions : Valider, Refuser, sélection multiple « Valider la sélection ». Refuser ouvre un motif obligatoire (« Couverture insuffisante », « Période chargée » ou autre) et un commentaire facultatif transmis au collaborateur.
- Toast « Absence validée : … » avec « Annuler » (§4.5). État vide : « Aucune demande n'attend votre décision. »

Critères d'acceptation :

- Étant donné les demandes de TBE et EVI du 26 au 30 oct., alors chacune affiche « Trou si validé avec la demande » de l'autre.
- Étant donné un refus sans motif, alors le bouton de confirmation reste désactivé.
- Étant donné deux responsables sur la même demande, quand le second décide après le premier, alors il voit « Déjà traitée par X » et rien ne change.
- Étant donné une validation, alors le badge « À valider » baisse de 1 et Couverture est recalculée.

### 5.5 Astreintes (écran 11)

Répond à « qui appeler maintenant ? », TMA par TMA, dans l'ordre d'escalade.

- Vue Jour : une ligne par TMA avec son état (couverte, une seule personne, trou, fermée, pas d'astreinte) et l'ordre d'appel de la demi-journée (§4.7). Notes par personne : « renfort », « aussi renfort X », « congés en attente » ; absents barrés avec leur type.
- Bascule Matin / Après-midi, navigation par jour, bouton « Maintenant » (demi-journée en cours).
- Vue Semaine : grille TMA × 14 demi-journées ; chaque case montre le premier à appeler et le suivant. Un clic ouvre la vue Jour.
- Sur un trou : « Ajouter un renfort » pour un responsable de la TMA.

Critères d'acceptation :

- Étant donné RH le lundi 19 oct., NPE en congés et LGA en mission, alors la ligne RH montre les deux barrés et HFA en renfort.
- Étant donné RH le mardi 20 oct., alors la ligne affiche « Trou » et « Ajouter un renfort ».
- Étant donné un samedi, alors seules Portail Client et Logistique ont une astreinte.

### 5.6 Couverture (écran 5)

Liste les trous et les risques à venir, et mène au renfort.

- Synthèse : trous et trous si validé regroupés en périodes par TMA, avec durée en ½ j et « Ajouter un renfort → ». Un trou qui a un renfort proposé affiche « Renfort proposé à X ».
- Grille TMA × demi-journées ; première colonne = escalade (premier à appeler, « +n personnes derrière lui »). Case : premier disponible, « seul », « trou », « si validé », fermée, pas d'astreinte.
- Filtres : période (semaine, mois, choisir un jour), TMA, type d'anomalie, « Inclure les demandes en attente », « Réinitialiser les filtres ».
- Export CSV : une ligne par TMA et demi-journée de la période, avec état et disponibles dans l'ordre.

Critères d'acceptation :

- Étant donné les données du canvas, alors le badge vaut 3 : RH mar. 20 oct. toute la journée, Portail Client mer. 28 oct. après-midi, Paie mar. 17 nov. toute la journée.
- Étant donné « Inclure les demandes en attente », alors Logistique jeu. 29 – ven. 30 oct. apparaît en trou si validé (4 ½ j).
- Étant donné des filtres sans résultat, alors l'écran affiche « Aucune anomalie de ce type sur la période » et « Réinitialiser les filtres ».

### 5.7 Renforts (écran 6)

Permet au responsable de proposer un renfort sur un trou ou une demi-journée fragile.

- Grille de la semaine : TMA × demi-journées avec escalade ; les trous sont sélectionnables. Navigation par semaine, « Cette semaine ».
- Panneau : TMA, jour, demi-journées cochées, candidats = liste des renforts possibles de la TMA, disponibles sur ces demi-journées. Notes par candidat : « Demande d'absence en attente ce jour-là », « Déjà en renfort sur X cette semaine », et l'effet sur sa TMA d'origine (§10).
- Commentaire facultatif. Le bouton devient « Proposer le renfort » (canvas : « Ajouter le renfort ») ; toast « Renfort proposé : … ».
- États d'un renfort dans la grille : proposé, accepté, refusé, expiré.

Critères d'acceptation :

- Étant donné un trou sélectionné, alors aucun candidat n'est dans l'escalade de la TMA ni absent sur les demi-journées cochées.
- Étant donné une proposition envoyée, alors le trou reste compté jusqu'à l'acceptation.
- Étant donné une liste de renforts possibles vide, alors le panneau l'indique et renvoie vers TMA et calendriers.

### 5.8 Utilisateurs et droits (écran 7)

Gère les comptes. Réservé à l'admin.

- Liste paginée avec recherche et filtre par rôle : identifiant, nom, rôle, affectations et niveau, « Responsable de », statut du jour (disponible, d'astreinte, renfort, absent).
- Actions : « Ajouter un utilisateur » (identifiant unique de trois lettres, nom, e-mail, rôle), « Modifier le profil », « Gérer les affectations » (vers TMA et calendriers), « Réinitialiser le mot de passe » (lien par e-mail), « Désactiver ».
- Onglet « Rôles et droits » : la matrice du §3, en lecture seule.

Critères d'acceptation :

- Étant donné un identifiant déjà pris ou qui n'a pas trois lettres, alors la création est refusée avec un message.
- Étant donné un compte désactivé, alors il ne peut plus se connecter, sort des escalades et son historique reste consultable.

### 5.9 TMA et calendriers (écran 9)

Paramètre une TMA et montre en direct l'effet sur sa couverture.

- Liste des TMA ; « Nouvelle TMA » (admin). Pour la TMA choisie :
  - Ordre d'escalade : réordonner, retirer, « Ajouter une personne » parmi les comptes existants ;
  - Jours d'astreinte : cases par jour, modèles ; jours fériés de l'année, maintenus ou non ; calendrier résultant ;
  - Fermetures : date et motif, ajout et suppression, fermetures passées grisées ;
  - Responsables (admin seulement) ;
  - Renforts possibles : liste tenue par les responsables (nouveau, §9).
- « Aperçu de la couverture » sur 30 jours, en direct, avec les modifications non enregistrées. Barre « Modifications non enregistrées · Enregistrer ».
- Droits : un responsable modifie ses TMA, sauf la liste des responsables ; l'admin modifie tout. Chaque enregistrement entre au journal de paramétrage.

Critères d'acceptation :

- Étant donné une TMA sans personne affectée, alors l'aperçu montre un trou sur chaque demi-journée travaillée.
- Étant donné une fermeture ajoutée sur un jour de trou, alors l'aperçu ne compte plus ce trou avant même l'enregistrement.
- Étant donné des modifications non enregistrées, quand on quitte l'écran, alors une confirmation est demandée.

## 6. Écrans du lot 2

Le lot 2 ajoute le pilotage pour les responsables et le libre-service pour les collaborateurs. Il réutilise les calculs du lot 1, sans nouvelle règle métier.

### 6.1 Accueil responsable (écran 10)

Page d'arrivée d'un responsable ou de l'admin : ce qui demande une action aujourd'hui.

- Bandeau : une ligne par TMA du responsable (toutes pour l'admin) sur 30 jours, une case par jour, nombre de trous à droite.
- « À traiter » : trous et trous si validé, chacun avec TMA, « Trou (n ½ j) » et période, raison (qui est absent) et action (« Ajouter un renfort », « Voir la demande »).
- « Demandes à valider » : impact de chaque demande (« Valider crée un trou… », « Trou si validé avec… », « Sans effet »), bouton Valider, toast avec « Annuler ». Refuser ouvre la demande dans À valider pour saisir le motif.
- « À appeler maintenant » : premier disponible de chaque TMA pour la demi-journée en cours.

Critères d'acceptation :

- Étant donné les demandes de TBE et EVI, quand les deux sont validées depuis l'Accueil, alors Logistique 29 – 30 oct. passe de « Trou si validé » à « Trou » et le badge Couverture passe à 4.
- Étant donné « Annuler » dans le toast, alors la demande revient en attente et les compteurs reprennent leur valeur.

### 6.2 Notifications (écran 12)

Panneau ouvert depuis la cloche de l'en-tête, qui affiche le nombre de non lues.

- Contenu : les événements du §7 dont l'utilisateur est destinataire, du plus récent au plus ancien, groupés par jour. Un clic mène à l'écran concerné.
- Filtres : Toutes, Non lues, Demandes, Couverture. Actions : marquer lu ou non lu, « Tout marquer comme lu ». État vide par filtre.
- Un renfort proposé porte directement « Accepter » et « Refuser » (nouveau, §9).

Critères d'acceptation :

- Étant donné 4 notifications non lues, alors la cloche annonce « Notifications, 4 non lues ».
- Étant donné « Tout marquer comme lu », alors le compteur passe à 0 et le filtre Non lues affiche son état vide.

### 6.3 Espace collaborateur (écran 13)

Page d'arrivée d'un collaborateur, en trois onglets. Utilisable sur téléphone (§9).

- Mes absences : demande en attente mise en avant avec son risque pour l'astreinte ; liste avec statut et motif de refus ; « Annuler la demande » (en attente) avec toast « Annuler » ; « Demander l'annulation » (validée) ; « Mon calendrier », durée affichée au choix 1, 2 ou 3 mois (2 par défaut, à partir du mois en cours), « Mois précédent » / « Mois suivant » ; chaque jour montre ses absences (hachurées si en attente), un contour quand il peut être appelé, et aujourd'hui en surbrillance.
- Mes astreintes : pour chaque TMA, l'escalade et sa position ; les demi-journées où il est 1er ou 2e à appeler ; les renforts proposés à accepter ou refuser.
- Mon compte : profil en lecture, changement de mot de passe (actuel, nouveau, confirmation ; 12 caractères au moins, différent des 3 derniers).

Critères d'acceptation :

- Étant donné TBE et ses congés en attente du 26 au 30 oct., alors la demande est mise en avant avec le risque sur Logistique.
- Étant donné « Mon calendrier » sur 2 mois, quand TBE choisit « 3 mois » puis « Mois suivant », alors novembre 2026 – janvier 2027 s'affiche et le libellé de période suit.
- Étant donné « Annuler la demande », alors elle disparaît du Planning et de À valider, et les responsables sont prévenus.
- Étant donné un mot de passe actuel faux, alors le changement est refusé avec un message sur ce champ.

## 7. Notifications et e-mails

Les e-mails partent dès le lot 1 ; le panneau Notifications arrive au lot 2. L'auteur d'une action n'est jamais notifié de sa propre action.

| Événement | Destinataires | E-mail (lot 1) | Panneau (lot 2) |
| --- | --- | --- | --- |
| Nouvelle demande, avec « Hors délai » si besoin | responsables des TMA du collaborateur | oui | oui |
| Demande validée | le collaborateur | oui, à la fermeture du toast | oui |
| Demande refusée, avec motif | le collaborateur | oui | oui |
| Demande en attente annulée par le collaborateur | responsables | non | oui |
| Annulation demandée sur une absence validée | responsables | oui | oui |
| Annulation acceptée ou refusée | le collaborateur | oui | oui |
| Absence saisie pour vous par un responsable | le collaborateur | non | oui |
| Renfort proposé, avec liens Accepter et Refuser | la personne | oui | oui, avec boutons |
| Renfort accepté ou refusé | responsables de la TMA | oui | oui |
| Renfort expiré sans réponse | responsables de la TMA et la personne | oui | oui |
| Renfort retiré | la personne | oui | oui |
| Trou apparu dans les 30 prochains jours | responsables de la TMA | oui, immédiat | oui |
| Trou résorbé | responsables de la TMA | non | oui |
| Ajout ou retrait dans une escalade | le collaborateur | non | oui |
| Réinitialisation du mot de passe | l'utilisateur | oui, lien à durée limitée | non |

- Un trou déclenche un seul e-mail par période continue, pas un par demi-journée. Une période qui s'allonge met à jour le panneau sans nouvel e-mail.
- Chaque e-mail nomme la TMA, la période avec les libellés du glossaire, et un lien vers l'écran concerné.

## 8. Modèle de données fonctionnel

Douze entités stockées. Disponibles, trous et trous si validé ne sont jamais stockés : ils sont calculés (§4), un cache étant permis s'il est invalidé à chaque modification.

| Entité | Champs | Règles |
| --- | --- | --- |
| Utilisateur | identifiant, nom, e-mail, rôle (Collaborateur ou Admin), actif, mot de passe haché | identifiant unique, trois lettres ; désactiver plutôt que supprimer |
| TMA | nom, jours travaillés (lundi → dimanche), fériés maintenus par année, active | au moins un responsable |
| Affectation | TMA, utilisateur, rang | rang unique et continu par TMA (1, 2, 3…) |
| Responsable | TMA, utilisateur | plusieurs par TMA ; membre ou non |
| Renfort possible | TMA, utilisateur | hors de l'escalade de la TMA |
| Fermeture | TMA, date, motif | une par TMA et par date |
| Type d'absence | libellé, lettre, teinte, validation requise, délai de prévenance en jours | les 7 types du §4.4 ; délai réglable par l'admin |
| Absence | utilisateur, type, début (date, demi-journée), fin (date, demi-journée), statut, commentaire, saisie par et le, hors délai, décidée par et le, motif de refus | statuts : en attente, validée, refusée, annulation demandée, annulée ; pas de chevauchement actif pour un même utilisateur, hors demi-journées de temps partiel ; « annulation demandée » compte comme validée |
| Temps partiel | utilisateur, jours et demi-journées de la semaine, début, fin | règle récurrente ; ses demi-journées comptent comme une absence validée |
| Renfort | TMA, utilisateur, date, demi-journée, statut, proposé par, commentaire | statuts : proposé, accepté, refusé, expiré, retiré ; un seul renfort actif par personne et demi-journée |
| Notification | destinataire, événement, objet lié, lue, date | événements du §7 |
| Journal | auteur, date, objet, action, avant, après | historique des absences et renforts, et journal de paramétrage |

Paramètres globaux : heures de début du matin et de l'après-midi (8 h et 14 h, §10), horizon des alertes (30 jours).

## 9. Écarts au canvas

Les décisions prises après le canvas ajoutent ou modifient les éléments ci-dessous. Ils sont décrits ici en texte ; les maquettes viendront après relecture.

| Élément | Où | Lot | Ce qui change |
| --- | --- | --- | --- |
| Détail d'une absence | Planning (clic sur une absence), À valider | 1 | Panneau : statut, historique (qui, quand, motif), actions selon les droits : « Annuler la demande », « Demander l'annulation », « Annuler l'absence » |
| Demande d'annulation | Détail d'une absence, À valider, Espace collaborateur | 1 | Nouveau type d'élément dans À valider, décidé comme une demande |
| Acceptation d'un renfort | page ouverte depuis l'e-mail (lot 1), Notifications et Mes astreintes (lot 2) | 1 | « Accepter », « Refuser » avec motif facultatif |
| Renforts possibles | TMA et calendriers, nouvelle section | 1 | Liste par TMA ; Renforts ne propose qu'elle |
| États d'un renfort | Renforts, Couverture, Astreintes | 1 | « Renfort proposé à X » ; seul un renfort accepté compte |
| « Hors délai » | Déclarer une absence, À valider, e-mail | 1 | Marqueur, sans blocage |
| Types d'absence et délais | Utilisateurs et droits, nouvel onglet « Types d'absence » | 1 | L'admin règle le délai de prévenance par type |
| Journal de paramétrage | Utilisateurs et droits, nouvel onglet « Journal » | 1 | Lecture seule, filtrable par TMA et auteur |
| Types proposés au collaborateur | Déclarer une absence | 1 | Ni maladie ni temps partiel |
| Temps partiel | À valider | 1 | Validé d'office : l'exemple du canvas (SRO en attente) disparaît de la file |
| Rôles | Utilisateurs et droits | 1 | Visiteur retiré ; « Responsable » devient une désignation par TMA ; matrice du §3 |
| Supprimer un utilisateur | Utilisateurs et droits | 1 | Devient « Désactiver » |
| Export CSV | Planning, Couverture | 1 | Bouton « Exporter » pour responsables et admin |

### Mobile

- Sur téléphone : Espace collaborateur, Déclarer une absence, acceptation d'un renfort, Astreintes en vue Jour (« à appeler maintenant »).
- Sous 640 px de large : une colonne, menu en tiroir, grilles remplacées par des listes.
- Les autres écrans restent conçus pour le bureau (référence 1440 px du canvas).

### Exports

CSV en UTF-8, séparateur point-virgule, ouvrable tel quel dans Excel. Le fichier reprend la période et les filtres affichés.

### Historique

Chaque absence et chaque renfort gardent leurs événements : création, décision, annulation, avec auteur, date et motif. Le journal de paramétrage garde l'avant et l'après de chaque enregistrement dans TMA et calendriers et dans Utilisateurs et droits.

## 10. Points à valider et hors périmètre

Sept points restent ouverts avant le développement ; le premier est réglementaire.

- [ ] **RGPD, à valider par la RH ou le DPO.** Le type « maladie » visible par tous est une donnée de santé (RGPD art. 9). Alternative prête : les collaborateurs voient « Absent » pour une maladie, les responsables et l'admin voient le type.
- [ ] **Renfort et TMA d'origine.** Un renfort compte-t-il encore dans ses propres TMA pendant son renfort ? L'écran Astreintes du canvas dit oui ; le panneau de l'écran Renforts (« Crée un trou sur X ») dit non.
- [ ] **Début des demi-journées.** 8 h et 14 h proposés, pour l'expiration des renforts et le bouton « Maintenant ».
- [ ] **Rôle Visiteur.** Le canvas a un compte en lecture seule ; la décision retient trois rôles sans lui.
- [ ] **Sécurité de connexion.** Règles de mot de passe (le canvas propose 12 caractères au moins, différent des 3 derniers), verrouillage après plusieurs échecs, durée de « Rester connecté ».
- [ ] **Demandes sans valideur.** L'admin CLE n'est membre d'aucune TMA : personne ne peut valider ses propres demandes. Un collaborateur sans TMA (BMA) ne peut être validé que par l'admin. Proposition : valider d'office la demande d'une personne membre d'aucune TMA, puisqu'elle n'a pas d'effet sur la couverture.
- [ ] **Préférences de notifications.** Le menu du profil y mène, mais le canvas n'a pas d'écran pour elles : il ouvre le panneau Notifications. À décider : choix par événement du §7 (e-mail, panneau) ou retrait de l'entrée.

Hors périmètre :

- Soldes de congés (droits acquis, pris, restants) : gérés par la paie et la RH.
- Mapping champ par champ de l'import v1.5 : spécification à part.
- Choix de la stack et de l'hébergement.
- Maquettes des écarts du §9 et des vues mobiles.
- Application mobile native.
