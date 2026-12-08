# Planastre : migration du serveur et évolutions de décembre 2026

*Note d'analyse, 8 décembre 2026. Les charges sont des estimations en jours de travail d'un développeur, à confirmer après validation des règles métier.*

---

## 1. Contexte

Planastre sert à planifier les absences des collaborateurs et à calculer les astreintes de chaque TMA. Une liste de 6 demandes a été remontée en décembre 2026 (anomalies et améliorations). Mais le serveur qui héberge l'application n'est plus maintenu, et son système s'arrête le 12/01/2027.

Cette note chiffre donc, dans l'ordre :

1. la mise en place de bonnes pratiques de travail ;
2. la migration de l'application vers un serveur à jour ;
3. les correctifs ;
4. les évolutions.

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
| Plateforme obsolète | 🟠 Moyenne | Plus aucun correctif n'est publié. Une panne ou un changement imposé pourrait empêcher l'application de démarrer, sans solution rapide. **Traité par la phase 2.** |
| Échéance serrée | 🟠 Moyenne | Les phases 1 et 2 doivent être terminées avant le 12/01/2027, fêtes de fin d'année comprises (voir section 4). |
| Modifications fragiles | 🟠 Moyenne | Toutes les pages reposent sur un seul gros fichier de code commun. Modifier une fonction pour un écran peut en casser un autre. |
| Erreurs silencieuses | 🟠 Moyenne | Quand une action échoue, l'application n'affiche rien (c'est le cas des besoins 1 et 4). L'utilisateur croit que c'est fait alors que non. |
| Pas d'environnement de test isolé | 🟠 Moyenne | L'instance de test semble être sur le même serveur que la production. Une erreur pendant un test pourrait toucher les données réelles. **Traité par la phase 1.** |
| Aucun test automatique | 🟠 Moyenne | Chaque livraison doit être revérifiée à la main, écran par écran. **Traité par la phase 1.** |
| Sécurité | 🟢 Faible | Il y a des faiblesses techniques (mots de passe peu protégés, informations du serveur visibles), mais l'application n'est pas exposée sur Internet. La migration en corrige une partie. |

## 4. Vue d'ensemble : phases et charge

| Phase | Contenu | Charge estimée | Échéance |
|---|---|---|---|
| **1. Bonnes pratiques** | Environnement de test, tests automatiques, livraison automatisée | 6 à 10 j | Avant le 12/01/2027 |
| **2. Migration** | Nouveau serveur, PHP et MySQL à jour, adaptation du code | 8,5 à 13,5 j | Avant le 12/01/2027 |
| **3. Correctifs** | Besoins 1 et 2 | 2,5 à 4 j | Après la migration |
| **4. Évolutions** | Besoins 5, 3, 6, puis 4 | 5,25 à 9 j | Après les correctifs |
| | Analyse, fiches de test, recette et mise en production des phases 3 et 4 | 4 à 6 j | |
| | **Total** | **26 à 42,5 j** | |

Option : passage de l'application en UTF-8 pendant la migration, + 1 à 2 j (voir section 6).

**Tenir l'échéance.** Entre le 9 décembre 2026 et le 11 janvier 2027, il y a **22 jours ouvrés**. Les phases 1 et 2 représentent **14,5 à 23,5 j**. Un seul développeur à temps plein, sans congés, ne tient que l'estimation basse. Pour tenir le 12/01, il faut :

- un **second développeur** sur la période ;
- **ou** que le service informatique prolonge la protection de l'ancien serveur de quelques semaines.

## 5. Phase 1 : bonnes pratiques

L'application actuelle a été développée sans ces outils. Ils sont mis en place **avant** la migration : les tests sont écrits sur la version actuelle, puis rejoués sur la nouvelle. C'est ce qui prouve que la migration n'a rien cassé.

| Pratique | À quoi ça sert | Charge |
|---|---|---|
| **Environnement de test isolé** | Faire tourner une copie de l'application et des données, sans aucun risque pour la production. | 1 à 2 j |
| **Tests automatiques** des parcours clés (connexion, saisie d'absence, planning, astreintes) | Vérifier en quelques minutes, à chaque livraison, que rien n'est cassé. | 3 à 5 j |
| **Livraison automatisée (CI/CD)** | Mettre en production en un clic, avec sauvegarde préalable et retour arrière possible. Plus de copie de fichiers à la main. | 2 à 3 j |
| **Suivi des versions du code** | Savoir ce qui a changé, quand et pourquoi. C'est déjà en place dans notre dépôt de code. | – |
| | **Total** | **6 à 10 j** |

Ensuite, prévoir environ **20 % de temps en plus** sur chaque évolution pour écrire ou mettre à jour les tests correspondants.

## 6. Phase 2 : migration vers un serveur à jour

### La cible

| Brique | Aujourd'hui | Demain | Mises à jour de l'éditeur |
|---|---|---|---|
| Serveur | Windows Server 2016 | Nouvelle machine virtuelle Windows Server 2022 ou 2025, fournie par le service informatique | Jusqu'en 2031 au moins |
| Installation | WampServer 3.0.6 | **Docker** (déjà utilisé sur un autre de nos serveurs) | – |
| Langage (PHP) | 7.0 | 8.4 ou plus récent | Jusqu'à fin 2028 au moins |
| Base de données (MySQL) | 5.7 | 8.4 (version longue durée) | Jusqu'en 2032 |

**Pourquoi Docker.** L'application et sa base sont livrées dans des « conteneurs » : des paquets qui contiennent les versions exactes de tout ce dont elles ont besoin.

- **Le test et la production sont identiques** : ce qui marche en test marche en production.
- **Mettre à jour PHP ou MySQL** revient à changer un numéro de version et relancer, avec un retour arrière immédiat.
- **Plus rien ne dépend de la machine** : changer de serveur demain prendra quelques heures, pas des jours.

### Les étapes

| Étape | Ce qu'on fait | Charge |
|---|---|---|
| Préparer les conteneurs | Construire les conteneurs de l'application et de la base, avec une sauvegarde automatique de la base. | 1 à 1,5 j |
| Adapter le code à PHP 8 | Remplacer le module de chiffrement utilisé à chaque page : il a été supprimé de PHP, donc sans cette réécriture **aucune page ne s'ouvre**. Corriger ce que PHP 8 refuse désormais, et faire afficher les erreurs au lieu de les taire. | 3,5 à 6 j |
| Migrer la base | Copier les données de MySQL 5.7 vers 8.4, régler la compatibilité, vérifier les requêtes. | 1 à 2 j |
| Vérifier | Rejouer les tests automatiques, puis faire une recette manuelle de tous les écrans. | 2 à 3 j |
| Basculer | Faire une répétition générale sur une copie. Le jour J : bloquer les saisies, faire la copie finale des données, ouvrir le nouveau serveur. L'ancien reste disponible en cas de retour arrière. | 1 j |
| | **Total** | **8,5 à 13,5 j** |

### Option : l'encodage des caractères

Aujourd'hui, les fichiers et la base utilisent un ancien encodage des accents (latin1).

| Option | Avantage | Inconvénient | Charge |
|---|---|---|---|
| **Garder latin1** | Moins de risque d'accents cassés pendant la migration. | Ancien format, à convertir un jour. | Incluse |
| **Passer en UTF-8** | Standard actuel, plus de surprises par la suite. | Il faut convertir tous les fichiers et les données, et vérifier chaque écran. | + 1 à 2 j |

Recommandation : **garder latin1** pour la migration, vu l'échéance, et passer en UTF-8 plus tard, quand les tests automatiques seront en place.

### Prérequis du service informatique

- Une machine virtuelle Windows Server 2022 ou 2025, avec la **virtualisation imbriquée activée**. Docker en a besoin.
- Docker installé comme sur notre autre serveur, et capable de **redémarrer seul** après un redémarrage de la machine.
- La sauvegarde de la machine virtuelle.

**À valider** :

- Les utilisateurs gardent-ils la même adresse (10.20.1.9) ou passent-ils à une nouvelle ?
- Pendant combien de temps garde-t-on l'ancien serveur après la bascule ?

**Point d'attention.** Docker Desktop n'est pas officiellement pris en charge par son éditeur sur Windows Server, mais c'est la configuration de notre autre serveur et elle fonctionne. Sa licence est gratuite pour notre taille d'entreprise (moins de 250 salariés et moins de 10 M de chiffre d'affaires). Solution de repli en cas de problème : Docker Engine installé dans WSL2, la couche Linux de Windows.

## 7. Phases 3 et 4 : synthèse des besoins

| # | Besoin | Type | Faisable | Effort | Charge estimée | Ordre |
|---|---|---|---|---|---|---|
| 1 | Supprimer une TMA et ses données | Correctif | ✅ Oui | Moyen | 2 à 3 j | Phase 3 |
| 2 | Retirer le scroll des entêtes de tableau | Correctif | ✅ Oui | Faible | 0,5 à 1 j | Phase 3 |
| 5 | Date de fin = date de début par défaut | Évolution | ✅ Oui | Très faible | 0,25 j | Phase 4 |
| 3 | Choisir les dates dans un calendrier | Évolution | ✅ Oui | Faible | 1 à 2 j | Phase 4 |
| 6 | Calendrier prolongé automatiquement | Évolution | ✅ Oui | Faible à moyen | 1 à 2 j | Phase 4 |
| 4 | Saisir une absence sur une période déjà occupée | Évolution | ⚠️ En partie | Élevé | 3 à 5 j | Phase 4, à cadrer |
| | **Total développement** | | | | **7,75 à 13,25 j** | |
| | Analyse, fiches de test, recette, mise en production | | | | + 4 à 6 j | |

Ces besoins sont développés **sur la nouvelle version**, après la migration, pour ne pas les faire deux fois.

## 8. Les besoins, vus par le développeur

### Besoin 1 : supprimer une TMA

**Ce que j'ai compris.** Un administrateur veut supprimer une TMA qui n'existe plus, même si des personnes y ont été affectées. Il doit être prévenu de ce qui sera supprimé avec elle, et confirmer.

**Pourquoi ça ne marche pas aujourd'hui.** La base de données protège les liens : elle refuse de supprimer une TMA tant que des affectations, fermetures, attributions ou responsables y font référence. Le refus n'est jamais affiché, donc le bouton semble « ne rien faire ».

**La difficulté.** Une TMA peut avoir plusieurs logiciels : il faut définir si l'on supprime un logiciel ou la TMA entière. Supprimer, c'est aussi perdre l'historique (affectations, astreintes passées). Le message de confirmation indiquera ce qui va disparaître, par exemple « 12 affectations, 30 attributions », et tout sera supprimé en une seule opération ou rien du tout. Nous vérifierons aussi quels rôles ont ce droit.

**À valider** : supprimer un logiciel ou toute la TMA ? Faut-il un export de l'historique avant suppression ?

### Besoin 2 : scroll dans les entêtes de tableau

**Ce que j'ai compris.** Quand la souris est sur l'entête d'un tableau, la molette fait défiler l'entête au lieu de la page, et l'affichage se décale.

**Pourquoi.** L'entête et le contenu sont deux blocs séparés. Une barre de défilement a été ajoutée à l'entête pour que ses colonnes restent alignées avec celles du contenu.

**La difficulté.** Si on retire simplement cette barre, les colonnes se décalent légèrement. Il faut compenser cet écart, puis vérifier sur les navigateurs utilisés.

### Besoin 3 : choisir les dates dans un calendrier

**Ce que j'ai compris.** Au lieu de trois listes (jour, mois, année), l'utilisateur clique sur un petit calendrier pour choisir sa date.

**La difficulté.** Ces trois listes sont fabriquées par un même morceau de code, utilisé sur beaucoup d'écrans (filtres, création, modification, calendrier). Pour ne rien casser ailleurs, le calendrier remplira les trois champs existants, qui seront conservés mais masqués : seul l'affichage change, le reste de l'application ne voit pas la différence.

**À valider** : sur quels écrans le calendrier doit apparaître (saisie d'absence seulement, ou partout) ? Quel navigateur utilisent les collaborateurs ?

### Besoin 4 : saisir une absence sur une période déjà occupée

**Ce que j'ai compris.** Si je pose une absence du 1er au 10 alors que j'ai déjà un congé le 5, l'application doit me demander si je veux **écraser** l'absence existante ou **compléter** seulement les jours libres.

**Pourquoi ça ne marche pas aujourd'hui.** La période est enregistrée en un seul bloc. Si un seul jour est déjà pris, tout le bloc est refusé, sans message.

**La difficulté.**

- L'application ne garde qu'**un seul type d'absence par jour**, matin et après-midi compris. On ne peut donc pas avoir « congé le matin et mission l'après-midi » le même jour. Proposer « écraser » ou « compléter » à la journée est faisable. À la demi-journée, il faudrait revoir la façon dont les absences sont stockées, ce qui coûte nettement plus.
- Remplacer une absence a des conséquences : elle peut être déjà validée par un responsable, et le calcul des astreintes en dépend.

**À valider** : un collaborateur peut-il écraser une absence déjà validée ? Le remplacement doit-il être revalidé ? Le cas de la demi-journée est-il indispensable ?

### Besoin 5 : date de fin proposée

**Ce que j'ai compris.** Quand je choisis la date de début, la date de fin prend automatiquement la même valeur. Je n'ai plus qu'à la modifier si l'absence dure plusieurs jours.

**La difficulté.** Aucune. C'est une petite modification, à faire en même temps que le besoin 3.

### Besoin 6 : prolonger le calendrier automatiquement

**Ce que j'ai compris.** Aujourd'hui, quelqu'un doit penser à ajouter les jours à venir dans le calendrier. S'il oublie, les plannings et les astreintes s'arrêtent à la dernière date saisie.

**La solution.** L'application vérifiera elle-même, à chaque connexion, que le calendrier couvre au moins les 12 à 18 prochains mois, et le complétera si besoin. Les jours fériés français, y compris ceux qui changent chaque année comme le lundi de Pâques, l'Ascension ou la Pentecôte, seront calculés automatiquement. Cette vérification se fait dans l'application, donc elle ne dépend pas d'une tâche programmée sur le serveur.

**À valider** : faut-il gérer des jours fériés régionaux (Alsace-Moselle) ? Sur quelle durée le calendrier doit-il être prolongé ?

## 9. Démarche proposée

1. Valider cette note : les points « À valider », l'option d'encodage, et le renfort ou le report d'échéance (section 4).
2. Demander au service informatique la nouvelle machine virtuelle (section 6).
3. **Phase 1** : environnement de test, tests automatiques sur la version actuelle, livraison automatisée.
4. **Phase 2** : migration, vérification par les tests, recette, puis bascule avant le 12/01/2027, avec l'ancien serveur gardé en secours.
5. **Phase 3** : correctifs (besoins 1 et 2), avec fiches de test validées puis recette.
6. **Phase 4** : évolutions (besoins 5, 3, 6, puis 4 une fois ses règles cadrées), même démarche.
