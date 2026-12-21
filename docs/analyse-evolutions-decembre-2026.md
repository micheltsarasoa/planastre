# Planastre : migration du serveur et évolutions de décembre 2026

*Note d'analyse, 8 décembre 2026. Les charges sont des estimations en jours de travail d'un développeur assisté par l'IA, à confirmer après validation des règles métier.*

---

## 1. Contexte

Planastre sert à planifier les absences des collaborateurs et à calculer les astreintes de chaque TMA. Une liste de 6 demandes a été remontée en décembre 2026 (anomalies et améliorations). Mais le serveur qui héberge l'application n'est plus maintenu, et son système s'arrête le 12/01/2027.

Cette note compare deux voies, **pas encore tranchées** :

- **A. Moderniser la v1.5.** Mettre en place les bonnes pratiques, migrer l'application vers un serveur à jour, puis livrer les correctifs et les évolutions.
- **B. Sécuriser la v1.5, construire la v2.** Déplacer la v1.5 telle quelle sur un serveur à jour, puis construire une v2 à partir de la maquette « Planastre — Refonte UI », qui intègre déjà les 6 demandes.

## 2. Situation actuelle

- **Version en service** : Planastre v1.5, dont la dernière évolution date de 2021. Le développeur de l'époque n'intervient plus.
- **Hébergement** : un serveur interne (10.20.1.9), accessible uniquement depuis le réseau de l'entreprise.
- **Logiciels du serveur** : ils datent tous de 2016 et ne sont plus mis à jour par leurs éditeurs.

| Brique | Version installée | Mise à jour par l'éditeur |
|---|---|---|
| Système (Windows Server) | 2016 | S'arrête le 12/01/2027 |
| Langage de l'application (PHP) | 7.0 | Arrêtée depuis 2019 |
| Base de données (MySQL) | 5.7 | Arrêtée depuis 2023 |

## 3. Problèmes et risques

| Risque | Gravité | Explication |
|---|---|---|
| Plateforme obsolète | 🟠 Moyenne | Plus aucun correctif n'est publié. Une panne ou un changement imposé pourrait empêcher l'application de démarrer, sans solution rapide. |
| Échéance serrée | 🟠 Moyenne | Le serveur doit être remplacé avant le 12/01/2027, fêtes de fin d'année comprises (voir section 6.4). |
| Modifications fragiles | 🟠 Moyenne | Toutes les pages reposent sur un seul gros fichier de code commun. Modifier une fonction pour un écran peut en casser un autre. |
| Erreurs silencieuses | 🟠 Moyenne | Quand une action échoue, l'application n'affiche rien (c'est le cas des besoins 1 et 4). L'utilisateur croit que c'est fait alors que non. |
| Pas d'environnement de test isolé | 🟠 Moyenne | L'instance de test semble être sur le même serveur que la production. Une erreur pendant un test pourrait toucher les données réelles. |
| Aucun test automatique | 🟠 Moyenne | Chaque livraison doit être revérifiée à la main, écran par écran. |
| Sécurité | 🟢 Faible | Il y a des faiblesses techniques (mots de passe peu protégés, informations du serveur visibles), mais l'application n'est pas exposée sur Internet. |

## 4. Comparaison des deux voies

Mêmes ressources dans les deux cas : un serveur Windows à jour, Docker, un développeur assisté par l'IA, et le choix libre des technologies.

| | **A. Moderniser la v1.5** | **B. Sécuriser la v1.5, construire la v2** |
|---|---|---|
| Mise en sécurité du serveur | Comprise dans la migration | 3 à 3,5 j |
| Bonnes pratiques (test, tests automatiques, livraison automatisée) | 6 à 10 j | Comprises dans la v2 |
| Migration du code vers PHP 8 et MySQL 8.4 | 8,5 à 13,5 j | – |
| Les 6 besoins, puis recette | 8,25 à 14,25 j | Compris dans la v2 |
| Construction de la v2 | – | Environ 30 j (1 mois et demi) |
| **Total** | **23 à 38 j** | **Environ 33 à 34 j** |
| Options | UTF-8 : + 1 j · restructuration du code : + 5 à 10 j | UTF-8 et code structuré inclus |
| Échéance du 12/01/2027 | Serrée : 14,5 à 23,5 j à faire avant (section 6.4) | Tenue : 3 à 3,5 j à faire avant |
| Résultat | Application actuelle, à jour et corrigée. Ancienne interface. | Nouvelle application avec l'interface de la maquette |
| Points forts | Pas de changement pour les utilisateurs. Gains visibles dès les premières semaines. | Code neuf et maintenable. Absences par demi-journée. Tests dès le départ. |
| Risque principal | Régressions dans le gros fichier commun. La dette technique reste. | Règles métier cachées dans l'ancien code. Le périmètre peut grossir. |

**Avis du développeur, à ce stade.** Les coûts sont proches. B donne plus pour un effort comparable, et tient mieux l'échéance. A reste pertinente si l'on veut éviter tout changement d'interface pour les utilisateurs, ou si la v2 n'est pas prévue en 2027. Dans ce cas, le travail fait sur la v1.5 n'est pas perdu.

**À noter.** La mise en sécurité de la voie B (section 7.1) peut aussi servir de première étape à la voie A, pour gagner du temps sur l'échéance.

## 5. Serveur cible (commun aux deux voies)

- Nouvelle machine virtuelle **Windows Server 2022 ou 2025**, fournie par le service informatique, avec la **virtualisation imbriquée activée**. Docker en a besoin.
- **Docker Engine dans WSL2**, la couche Linux de Windows, configuré pour **redémarrer seul** après un redémarrage de la machine.
- Sauvegarde de la machine virtuelle, assurée par le service informatique.
- Nouvelle adresse : **`planastre.groupe-spc.local`**.
- L'ancien serveur (10.20.1.9) reste disponible jusqu'à ce que la nouvelle adresse soit fiable.

**Pourquoi Docker.** L'application et sa base sont livrées dans des « conteneurs » : des paquets qui contiennent les versions exactes de tout ce dont elles ont besoin.

- **Le test et la production sont identiques** : ce qui marche en test marche en production.
- **Mettre à jour PHP ou MySQL** revient à changer un numéro de version et relancer, avec un retour arrière immédiat.
- **Plus rien ne dépend de la machine** : changer de serveur demain prendra quelques heures, pas des jours.

## 6. Voie A : moderniser la v1.5

Ordre : bonnes pratiques, puis migration, puis correctifs, puis évolutions.

### 6.1 Phase 1 : bonnes pratiques

L'application actuelle a été développée sans ces outils. Ils sont mis en place **avant** la migration : les tests sont écrits sur la version actuelle, puis rejoués sur la nouvelle. C'est ce qui prouve que la migration n'a rien cassé.

| Pratique | À quoi ça sert | Charge |
|---|---|---|
| **Environnement de test isolé** | Faire tourner une copie de l'application et des données, sans aucun risque pour la production. | 1 à 2 j |
| **Tests automatiques** des parcours clés (connexion, saisie d'absence, planning, astreintes) | Vérifier en quelques minutes, à chaque livraison, que rien n'est cassé. | 3 à 5 j |
| **Livraison automatisée (CI/CD)** | Mettre en production en un clic, avec sauvegarde préalable et retour arrière possible. Plus de copie de fichiers à la main. | 2 à 3 j |
| **Suivi des versions du code** | Savoir ce qui a changé, quand et pourquoi. C'est déjà en place dans notre dépôt de code. | – |
| | **Total** | **6 à 10 j** |

Ensuite, prévoir environ **20 % de temps en plus** sur chaque évolution pour écrire ou mettre à jour les tests correspondants.

### 6.2 Phase 2 : migration vers un serveur à jour

| Brique | Aujourd'hui | Demain | Mises à jour de l'éditeur |
|---|---|---|---|
| Serveur | Windows Server 2016 | Windows Server 2022 ou 2025 (section 5) | Jusqu'en 2031 au moins |
| Installation | WampServer 3.0.6 | Docker Engine dans WSL2 | – |
| Langage (PHP) | 7.0 | 8.4 ou plus récent | Jusqu'à fin 2028 au moins |
| Base de données (MySQL) | 5.7 | 8.4 (version longue durée) | Jusqu'en 2032 |

| Étape | Ce qu'on fait | Charge |
|---|---|---|
| Préparer les conteneurs | Construire les conteneurs de l'application et de la base, avec une sauvegarde automatique de la base. | 1 à 1,5 j |
| Adapter le code à PHP 8 | Remplacer le module de chiffrement utilisé à chaque page : il a été supprimé de PHP, donc sans cette réécriture **aucune page ne s'ouvre**. Corriger ce que PHP 8 refuse désormais, et faire afficher les erreurs au lieu de les taire. | 3,5 à 6 j |
| Migrer la base | Copier les données de MySQL 5.7 vers 8.4, régler la compatibilité, vérifier les requêtes. | 1 à 2 j |
| Vérifier | Rejouer les tests automatiques, puis faire une recette manuelle de tous les écrans. | 2 à 3 j |
| Basculer | Faire une répétition générale sur une copie. Le jour J : bloquer les saisies, faire la copie finale des données, ouvrir `planastre.groupe-spc.local`. L'ancien serveur reste disponible en cas de retour arrière. | 1 j |
| | **Total** | **8,5 à 13,5 j** |

**Option : restructurer le code.** Relire le code et le réorganiser en objets selon les bonnes pratiques, en découpant le gros fichier commun. Cela réduit le risque « Modifications fragiles », mais c'est un chantier à part entière : **+ 5 à 10 j**, à faire une fois les tests automatiques en place.

**Option : l'encodage des caractères.** Aujourd'hui, les fichiers et la base utilisent un ancien encodage des accents (latin1).

| Option | Avantage | Inconvénient | Charge |
|---|---|---|---|
| **Garder latin1** | Moins de risque d'accents cassés pendant la migration. | Ancien format, à convertir un jour. | Incluse |
| **Passer en UTF-8** | Standard actuel, plus de surprises par la suite. | Il faut convertir tous les fichiers et les données, et vérifier chaque écran. | + 1 j |

Recommandation : **garder latin1** pour la migration, vu l'échéance, et passer en UTF-8 ensuite, quand les tests automatiques seront en place.

### 6.3 Phases 3 et 4 : correctifs et évolutions

| # | Besoin | Type | Faisable | Effort | Charge estimée | Ordre | Statut au 21/12/2026 |
|---|---|---|---|---|---|---|---|
| 1 | Supprimer une TMA et ses données | Correctif | ✅ Oui | Moyen | 1 à 2 j | Phase 3 | ✅ Déployé en test (v1.51) |
| 2 | Retirer le scroll des entêtes de tableau | Correctif | ✅ Oui | Faible | 0,5 à 1 j | Phase 3 | ✅ Déployé en test (v1.51) |
| 5 | Date de fin = date de début par défaut | Évolution | ✅ Oui | Très faible | 0,25 j | Phase 4 | ✅ Déployé en test (v1.52) |
| 3 | Choisir les dates dans un calendrier | Évolution | ✅ Oui | Faible | 0,5 à 1 j | Phase 4 | ✅ Déployé en test (v1.52) |
| 6 | Calendrier prolongé automatiquement | Évolution | ✅ Oui | Faible à moyen | 1 à 2 j | Phase 4 | ✅ Déployé en test (v1.53) |
| 4 | Saisir une absence sur une période déjà occupée | Évolution | ⚠️ En partie | Élevé | 2 à 4 j | Phase 4 | ⏳ Pas commencé |
| | **Total développement** | | | | **5,25 à 10,25 j** | | |
| | Analyse, fiches de test, recette, mise en production | | | | + 3 à 4 j | | |

**Où en est-on (21/12/2026).** Les besoins 1, 2, 3, 5 et 6 sont déployés sur le **site de test** (`planastre-dev.groupe-spc.local`), dans la version en place, la v1.54. Ils **ne sont pas encore en production**. Le détail de chaque version est dans le [journal des versions](CHANGELOG.md). Le besoin 4 attend une décision sur la validation automatique (section 8).

Ces besoins sont développés **sur la version migrée**, pour ne pas les faire deux fois.

### 6.4 Tenir l'échéance

Entre le 9 décembre 2026 et le 11 janvier 2027, il y a **22 jours ouvrés**. Les phases 1 et 2 représentent **14,5 à 23,5 j**. Un seul développeur à temps plein, sans congés, ne tient que l'estimation basse. Trois solutions :

- un **second développeur** sur la période ;
- que le service informatique **prolonge la protection** de l'ancien serveur de quelques semaines ;
- faire d'abord la **mise en sécurité** de la section 7.1 (3 à 3,5 j), puis la voie A sans contrainte de date.

## 7. Voie B : sécuriser la v1.5, construire la v2

### 7.1 Étape 1 : mettre la v1.5 en sécurité (avant le 12/01/2027)

**Le principe.** On déplace la v1.5 telle quelle sur le nouveau serveur (section 5), dans des conteneurs Docker qui reprennent ses versions actuelles de PHP et MySQL. **Aucune ligne de code n'est modifiée**, donc il n'y a pas de risque de régression. Le système, lui, redevient à jour. PHP 7.0 et MySQL 5.7 restent sans correctifs, mais seulement pour 2 à 3 mois, sur une application non exposée sur Internet.

| Étape | Ce qu'on fait | Charge |
|---|---|---|
| Préparer les conteneurs | Reproduire l'environnement actuel (PHP 7.0, MySQL 5.7), avec une sauvegarde automatique de la base. | 1 j |
| Copier et vérifier | Copier les fichiers et les données, puis vérifier les parcours clés à la main. | 1 à 1,5 j |
| Basculer | Répétition sur une copie. Le jour J : bloquer les saisies, faire la copie finale, ouvrir `planastre.groupe-spc.local`. | 0,5 j |
| Documenter | Procédure de sauvegarde, de redémarrage et de retour arrière. | 0,5 j |
| | **Total** | **3 à 3,5 j** |

### 7.2 Étape 2 : construire la v2 (environ 1 mois et demi)

**La base.**

- La maquette « Planastre — Refonte UI » et ses écrans.
- La [spécification fonctionnelle](specs/specification-fonctionnelle.md) et les [cas d'utilisation](specs/use-cases.md).
- Le code de la v1.5 comme référence des règles de calcul.

**Ce qui est inclus.**

- **Les bonnes pratiques dès le départ** : environnement de test isolé, tests automatiques, livraison automatisée (CI/CD), suivi des versions.
- **Une technologie à jour**, choisie au cadrage et livrée en conteneurs sur le même serveur.
- **L'encodage moderne des accents (UTF-8)** dès le départ.
- **La reprise des données de la v1.5** : utilisateurs, TMA, affectations, absences, calendrier.
- **Une vérification croisée des astreintes** : sur les mêmes données, la v2 doit donner les mêmes résultats que la v1.5. C'est la parade au risque des règles cachées.
- **Une bascule** sur `planastre.groupe-spc.local`, avec la v1.5 gardée en lecture en cas de retour arrière.

**Les 6 besoins dans la v2.**

| # | Besoin | Dans la v2 |
|---|---|---|
| 1 | Supprimer une TMA | Prévu dans la maquette : réservé à l'administrateur, liste des données supprimées, export de l'historique, confirmation par saisie du nom. |
| 2 | Scroll des entêtes | Disparaît : les tableaux sont reconstruits avec des entêtes fixes. |
| 3 | Calendrier de saisie | Prévu dans la maquette, week-ends et fériés grisés. |
| 4 | Absence sur une période occupée | Prévu dans la maquette (choix « Remplacer » ou « Compléter »). La v2 enregistre les absences **par demi-journée** : la limite actuelle d'une absence par jour disparaît. |
| 5 | Date de fin = date de début | Prévu dans la maquette. |
| 6 | Calendrier prolongé automatiquement | Prévu dans la maquette. |

## 8. Les besoins, vus par le développeur

Ces explications valent pour les deux voies. Les différences sont signalées.

### Besoin 1 : supprimer une TMA

**Ce que j'ai compris.** Un administrateur veut supprimer une TMA qui n'existe plus, même si des personnes y ont été affectées. Il doit être prévenu de ce qui sera supprimé avec elle, et confirmer.

**Pourquoi ça ne marche pas aujourd'hui.** La base de données protège les liens : elle refuse de supprimer une TMA tant que des affectations, fermetures, attributions ou responsables y font référence. Le refus n'est jamais affiché, donc le bouton semble « ne rien faire ».

**La difficulté.** Une TMA peut avoir plusieurs logiciels : il faut définir si l'on supprime un logiciel ou la TMA entière. Supprimer, c'est aussi perdre l'historique (affectations, astreintes passées). Le message de confirmation indiquera ce qui va disparaître, par exemple « 12 affectations, 30 attributions », et tout sera supprimé en une seule opération ou rien du tout.

**Réponse du métier** : non précisé par le client. **Proposition** : supprimer toute la TMA, et proposer l'export de l'historique, coché par défaut, comme dans la maquette. À confirmer.

*à valider* :
    - Supprimer toute la TMA et ses données en un clic ? Sinon, archiver seulement.
    - Un export de l’historique avant la suppression est-il nécessaire ? Sinon, suppression avec données relatives.

### Besoin 2 : scroll dans les entêtes de tableau

**Ce que j'ai compris.** Quand la souris est sur l'entête d'un tableau, la molette fait défiler l'entête au lieu de la page, et l'affichage se décale.

**Pourquoi.** L'entête et le contenu sont deux blocs séparés. Une barre de défilement a été ajoutée à l'entête pour que ses colonnes restent alignées avec celles du contenu.

**La difficulté.** Si on retire simplement cette barre, les colonnes se décalent légèrement. Il faut compenser cet écart, puis vérifier sur Firefox, Edge et Chrome. Dans la voie B, le problème disparaît avec les nouveaux tableaux.

### Besoin 3 : choisir les dates dans un calendrier

**Ce que j'ai compris.** Au lieu de trois listes (jour, mois, année), l'utilisateur clique sur un petit calendrier pour choisir sa date.

**La difficulté.** Dans la voie A, ces trois listes sont fabriquées par un même morceau de code, utilisé sur beaucoup d'écrans. Pour ne rien casser ailleurs, le calendrier remplira les trois champs existants, qui seront conservés mais masqués : seul l'affichage change.

**Réponse du métier** : les collaborateurs utilisent Firefox, Edge et Chrome, tous à jour. Le calendrier intégré à ces navigateurs peut donc être utilisé, ce qui limite le travail.

### Besoin 4 : saisir une absence sur une période déjà occupée

**Ce que j'ai compris.** Si je pose une absence du 1er au 10 alors que j'ai déjà un congé le 5, l'application doit me demander si je veux **écraser** l'absence existante ou **compléter** seulement les jours libres.

**Pourquoi ça ne marche pas aujourd'hui.** La période est enregistrée en un seul bloc. Si un seul jour est déjà pris, tout le bloc est refusé, sans message.

**La difficulté.**

- Dans la voie A, l'application ne garde qu'**un seul type d'absence par jour**, matin et après-midi compris. On ne peut donc pas avoir « congé le matin et mission l'après-midi » le même jour. Proposer « écraser » ou « compléter » à la journée est faisable. À la demi-journée, il faudrait revoir la façon dont les absences sont stockées. Dans la voie B, la v2 enregistre directement par demi-journée.
- Remplacer une absence a des conséquences : elle peut être déjà validée par un responsable, et le calcul des astreintes en dépend.

**Réponse du métier** : le collaborateur peut écraser une absence, après confirmation, et la nouvelle absence passe en validation. Si l'absence remplacée était déjà validée, la nouvelle (avec un nouveau motif) serait validée automatiquement.

**Avis du développeur sur ce dernier point.** La validation automatique ouvre un contournement : poser une absence courte, la faire valider, puis l'écraser par une autre plus avantageuse, qui serait validée sans contrôle. Proposition :

- toute absence qui en remplace une autre repasse en validation ;
- la validation automatique est réservée aux remplacements faits par un responsable ou un administrateur.

À trancher.

### Besoin 5 : date de fin proposée

**Ce que j'ai compris.** Quand je choisis la date de début, la date de fin prend automatiquement la même valeur. Je n'ai plus qu'à la modifier si l'absence dure plusieurs jours.

**La difficulté.** Aucune. C'est une petite modification, à faire en même temps que le besoin 3.

### Besoin 6 : prolonger le calendrier automatiquement

**Ce que j'ai compris.** Aujourd'hui, quelqu'un doit penser à ajouter les jours à venir dans le calendrier. S'il oublie, les plannings et les astreintes s'arrêtent à la dernière date saisie.

**La solution.** L'application vérifiera elle-même, à chaque connexion, que le calendrier couvre les 24 prochains mois, et le complétera si besoin. Les jours fériés nationaux, y compris ceux qui changent chaque année comme le lundi de Pâques, l'Ascension ou la Pentecôte, seront calculés automatiquement. Cette vérification se fait dans l'application, donc elle ne dépend pas d'une tâche programmée sur le serveur.

**Réponse du métier** : pas de jours fériés régionaux. Le calendrier doit couvrir au moins 12 mois ; 24 mois conviennent.

## 9. Démarche proposée

1. Valider cette note, **choisir entre la voie A et la voie B**, et trancher les points ouverts : besoin 1, et validation automatique au besoin 4.
2. Demander au service informatique la nouvelle machine virtuelle et l'adresse `planastre.groupe-spc.local`.
3. Selon la voie choisie :
   - **Voie A** : bonnes pratiques, puis migration avant le 12/01/2027 (avec l'une des solutions de la section 6.4), puis correctifs (besoins 1 et 2), puis évolutions (besoins 5, 3, 6, puis 4).
   - **Voie B** : mise en sécurité de la v1.5 avant le 12/01/2027, puis construction de la v2 écran par écran, recette avec les utilisateurs et comparaison des astreintes avec la v1.5, puis bascule.
4. Dans les deux cas, chaque livraison passe par l'environnement de test, des fiches de test validées et une recette.


Laravel + Filament + SQLite ou PostgreSQL, déployé avec Docker sur une VM interne derrière Caddy, avec SSO sur l'annuaire de l'entreprise.