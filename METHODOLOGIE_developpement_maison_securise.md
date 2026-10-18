# Développer un outil interne sans exposer l'IT

*Méthode proposée pour reconstruire Planastre (option B du rapport comparatif). SPC Consultants, 15 octobre 2026.*

Ce document complète la **section 4 du rapport comparatif** (`RAPPORT_comparatif_remplacement_planastre.md`), qui fixe les neuf conditions de réception d'un outil interne par l'IT. Il détaille, pour chaque condition : comment on la remplit, qui intervient, et ce que l'IT peut contrôler concrètement avant de signer.

---

## Synthèse

1. **Aucune personne n'est irremplaçable.** Deux personnes de l'IT sont formées, et un exercice annuel vérifie qu'elles savent intervenir sans le développeur.
2. **Rien ne part en production sans preuve** : tests, analyses de sécurité, relecture par une deuxième personne, recette signée par les utilisateurs.
3. **La sécurité est vérifiée automatiquement à chaque modification**, selon les référentiels OWASP. Une faille critique bloque la mise en production.
4. **Le manuel de dépannage et la fiche d'entretien sont remis et relus par l'IT** avant la réception.
5. **Un retour en arrière reste toujours possible** : la version précédente se réinstalle en quelques minutes, et la restauration des sauvegardes est testée chaque trimestre.
6. **La charge de l'IT est chiffrée et vérifiable** : environ 3 à 4 h par mois d'exploitation, plus la maintenance applicative si l'IT la reprend.
7. **Une panne est détectée rapidement** : une alerte automatique est envoyée dès que le site ne répond plus.

---

## 1. Ce que cette méthode garantit — et ce qu'elle ne garantit pas

La demande initiale évoque une « fiabilité à 1000 % ». Aucun projet informatique, qu'il soit développé en interne ou vendu par un éditeur, ne peut s'engager à ce niveau. Un document qui le promettrait ne serait pas crédible. Ce que cette méthode propose est plus honnête et vérifiable :

| Cette méthode **ne garantit pas**… | Cette méthode **garantit**… |
|---|---|
| l'absence totale de bugs | que les règles importantes (calcul de couverture, droits) sont testées automatiquement à chaque modification |
| l'absence totale de failles de sécurité | que chaque modification passe des contrôles reconnus (OWASP), et qu'une faille critique connue bloque la mise en production |
| l'absence totale de pannes | qu'une panne déclenche une alerte en quelques minutes, et qu'un manuel décrit la marche à suivre |
| qu'aucune donnée ne sera jamais perdue | que les sauvegardes existent en 3 copies et que leur restauration est **testée** régulièrement, pas simplement supposée |
| que le développeur restera | que deux personnes de l'IT savent faire fonctionner, réparer et réinstaller l'outil |

En résumé : le risque est **réduit**, **mesuré**, chaque contrôle est **prouvé** par un document ou un rapport, et il est toujours possible de **revenir en arrière**.

---

## 2. Vue d'ensemble : de la demande à la production

```text
 DEMANDE ──► G0 Cadrage ──► G1 Maquettes ──► Itérations (1 à 2 semaines) ──► G3 Recette ──► G4 Réception IT ──► G5 Mise en prod ──► G6 Fin de surveillance
              (besoin,        (écrans           │  à chaque modification :      (utilisateurs     (dossier de        (fenêtre            (4 à 6 semaines
              hors            validés           │  relecture + contrôles         testent avec      preuves            planifiée,          sans incident
              périmètre)      avant code)       │  automatiques                  une grille)       complet)           retour arrière      majeur)
                                                │  à chaque fin d'itération :                                         prêt)
                                                └► G2 Démonstration à de vrais utilisateurs
```

| Porte | Question posée | Ce qui doit exister | Qui signe |
|---|---|---|---|
| **G0 Cadrage** | Sait-on ce qu'on construit, et ce qu'on ne construit pas ? | Liste des besoins, hors périmètre, choix techniques validés par l'IT | Direction + responsable IT |
| **G1 Maquettes** | Les écrans conviennent-ils aux utilisateurs ? | Maquettes des écrans clés, dont les 2 plannings, sur ordinateur et téléphone | Référent métier + 2 utilisateurs |
| **G2 Démonstration** (à chaque itération) | Ce qui a été livré fonctionne-t-il réellement ? | Démonstration sur l'environnement de test, avec des données fictives | Référent métier |
| **G3 Recette** | Les utilisateurs acceptent-ils l'outil ? | Grille de scénarios jouée, anomalies bloquantes corrigées | Référent métier |
| **G4 Réception IT** | L'IT peut-elle exploiter et réparer l'outil seule ? | Tout le dossier de preuves (section 13.1) | Responsable IT + référent sécurité |
| **G5 Mise en production** | Est-on prêt à basculer, et à revenir en arrière ? | Plan de bascule, sauvegarde de l'ancien Planastre, retour arrière répété en préproduction | Direction + responsable IT |
| **G6 Fin de surveillance renforcée** | L'outil est-il stable ? | 4 à 6 semaines sans incident majeur, manuel mis à jour avec les incidents constatés | Responsable IT |

---

## 3. Décrire le besoin pour qu'il soit testable

**Pourquoi.** Un besoin mal formulé donne un outil qu'on ne peut ni tester ni réceptionner. Un besoin écrit avec ses critères d'acceptation se transforme directement en test automatique.

### Ce qu'on fait

- [ ] Écrire chaque besoin sous forme de **récit utilisateur** (*user story*) : « En tant que…, je veux…, afin de… ».
- [ ] L'associer à des **critères d'acceptation** : des exemples concrets, vérifiables par oui ou par non.
- [ ] Lister les **cas limites** (demi-journées, jours fériés, fermetures, changement d'année).
- [ ] Écrire noir sur blanc ce qui est **hors périmètre**.
- [ ] Dessiner les **parcours utilisateurs** et des **maquettes** (*wireframes*, croquis d'écran sans couleur ni code), validées **avant** toute ligne de code.
- [ ] Viser l'accessibilité **WCAG 2.2 niveau AA** (le référentiel mondial d'accessibilité du web). Le référentiel français RGAA (version 4.1.2) s'appuie sur les WCAG ; il est obligatoire pour certains organismes, pas forcément pour un outil interne privé.
- [ ] Concevoir **mobile d'abord** : on dessine d'abord l'écran de téléphone, puis on l'élargit.

### Exemples concrets tirés de Planastre

Les exemples 2, 3 et 4 corrigent des défauts constatés dans le code actuel (rapport, section 1).

| # | Récit utilisateur | Critères d'acceptation (extraits) |
|---|---|---|
| 1 | En tant que responsable de TMA, je veux voir les demi-journées sans personne disponible, afin d'agir avant qu'elles arrivent. | La TMA « Client A » a 2 personnes affectées, toutes deux absentes lundi matin → la case de lundi matin est **rouge, avec une icône et le texte « Aucune personne disponible »**. La couleur seule ne suffit pas (critère WCAG 1.4.1). |
| 2 | En tant qu'utilisateur, je veux déclarer une absence le matin seulement, afin de rester disponible l'après-midi. | Alice absente lundi matin → elle **n'apparaît pas** dans la liste de lundi matin, **mais apparaît** dans celle de lundi après-midi. (Aujourd'hui, la page « Astreintes » la retire de toute la journée.) |
| 3 | En tant que responsable, je veux que les alertes ignorent les jours où personne n'est attendu. | Aucune alerte un samedi, un dimanche, un jour férié, ou un jour de fermeture de la TMA (ex. « Client A » fermé du 1er au 15 août). |
| 4 | En tant qu'administrateur, je veux que les attributions passées ne puissent plus être modifiées. | Une modification d'une date passée est **refusée par le serveur** (message clair), même si quelqu'un contourne l'écran. Aujourd'hui, le blocage n'existe qu'à l'écran. |

**Hors périmètre (à valider en G0)** : appel ou SMS en cas d'incident, application mobile à installer, réglage des droits page par page, reprise automatique des congés depuis un outil RH (sauf décision contraire de la direction, question 2 du rapport). Une question reste ouverte : faut-il afficher l'alerte « il ne reste qu'une seule personne », déjà programmée dans le code actuel mais jamais affichée ?

### Le cas difficile : les deux grands plannings sur petit écran

Un tableau de 3 mois × 30 personnes ne tient pas sur un téléphone. On ne le « rétrécit » pas : on propose **une autre façon de lire la même information**.

- **Sur téléphone** : une vue **liste**, par jour ou par semaine. Elle s'ouvre sur « mes alertes », puis « mon équipe aujourd'hui ».
- **Sur tablette et ordinateur** : la grille, avec la **colonne des noms figée** et un défilement horizontal **limité à la grille**, jamais de toute la page. Les WCAG l'autorisent pour les tableaux de données à deux dimensions.
- **Filtres** (une TMA, mon équipe) et **période** réglable (semaine, mois, 3 mois).
- **Zones cliquables d'au moins 24 × 24 pixels** (critère WCAG 2.5.8), utilisables au doigt.
- **Tailles à tester** : 360 px (petit téléphone), 390 px (téléphone courant), 768 px (tablette), 1366 px (portable), 1920 px (grand écran), plus un zoom à 200 % et 400 %.

**Preuve à fournir** : le document de besoins (récits, critères, hors périmètre) ; les maquettes signées en G1 ; la liste des tailles d'écran testées.
**Qui** : le développeur rédige avec le référent métier ; les utilisateurs valident ; l'IT relit le hors périmètre et les contraintes techniques.
**Priorité** : récits + critères + hors périmètre et maquettes validées avant code : **indispensable**. WCAG 2.2 AA : **recommandé** (outil interne ; le viser coûte peu au départ et cher ensuite). Audit RGAA complet par un tiers : **optionnel**.

---

## 4. Méthode de projet : des itérations courtes, avec la rigueur du cycle en V

**Pourquoi.** Les itérations courtes évitent de découvrir au bout de 6 mois que l'outil ne convient pas. Le cycle en V garantit que **chaque niveau de description a son niveau de test** : rien n'est livré sans avoir été vérifié.

### Ce qu'on fait

- [ ] Des **itérations de 1 à 2 semaines**, chacune close par une **démonstration à de vrais utilisateurs** (porte G2).
- [ ] Chaque niveau de description a son test associé :

| Ce qu'on écrit (branche descendante du V) | Ce qui le vérifie (branche montante du V) | Automatique ? |
|---|---|---|
| **Besoin** (récits utilisateurs) | **Recette utilisateur** (UAT) avec une grille de scénarios | Non, fait par des humains |
| **Spécification** (règles détaillées, écrans) | **Tests système / de bout en bout** (Playwright), tests d'API (Newman) | ✅ |
| **Conception** (base de données, modules) | **Tests d'intégration** (application + vraie base de test) | ✅ |
| **Code** | **Tests unitaires** (une fonction à la fois, ex. le calcul de couverture) | ✅ |

- [ ] L'interface finale est validée **en plusieurs allers-retours**, du moins coûteux au plus coûteux :

| Étape | Support | Avec qui | Ce qu'on corrige à ce stade |
|---|---|---|---|
| 1. Maquette | Croquis ou maquette fixe | 3 ou 4 utilisateurs, 1 h chacun | Organisation de l'écran, vocabulaire |
| 2. Prototype cliquable | Écrans reliés, sans vraie base | Les mêmes utilisateurs | Parcours, nombre de clics, lisibilité sur téléphone |
| 3. Version testable | Vraie application, données fictives | Démonstration à chaque itération | Règles de calcul, cas limites |
| 4. Recette | Préproduction, grille de scénarios | Utilisateurs référents | Derniers défauts avant G3 |

**Preuve à fournir** : le compte rendu court de chaque démonstration (date, participants, décisions) ; les signatures des portes G0 à G6.
**Qui** : le développeur anime ; le référent métier fixe les priorités ; l'IT est invitée aux portes G0, G4, G5 et G6.
**Priorité** : itérations courtes + démonstrations et matrice besoin ↔ test : **indispensable**. Outil de gestion de projet dédié : **optionnel** (un tableau partagé suffit pour 15 écrans).

---

## 5. Bonnes pratiques de développement

**Pourquoi.** La plupart des failles de l'actuel Planastre (requêtes construites avec la saisie utilisateur, mots de passe mal protégés, mot de passe de la base écrit dans le code) s'évitent par des **règles simples**, appliquées dès le départ et vérifiées automatiquement.

### Ce qu'on fait

| Pratique | Intérêt | Coût | Qui | Auto ? | Priorité |
|---|---|---|---|---|---|
| **Relecture de code par une 2e personne** | Deux regards voient ce qu'un seul rate, et la connaissance circule | 15 à 30 min par modification | 2e développeur ou IT formée | Bloqué par la forge sans approbation | Indispensable |
| **Normes de code + formatage automatique** | Un code homogène est plus facile à reprendre | Quasi nul après installation | Dév | ✅ | Indispensable |
| **Lint** (vérificateur automatique de code) et **typage** (TypeScript) | Détecter des erreurs avant l'exécution | Faible | Dév | ✅ | Indispensable |
| **Sécurité par conception**, référentiels **OWASP Top 10:2025** et **OWASP ASVS 5.0**, niveau 2 visé | S'appuyer sur une liste de contrôle reconnue plutôt que sur des opinions | Moyen au début, faible ensuite | Dév ; l'IT vérifie la grille | En partie (SAST, DAST) | Indispensable |
| **Requêtes paramétrées** (la saisie n'est jamais collée dans la requête SQL) | Empêcher l'injection SQL, faille n° 1 de l'actuel Planastre | Nul | Dév | ✅ (SAST) | Indispensable |
| **Connexion par l'annuaire de l'entreprise** (SSO via OpenID Connect, ex. Microsoft Entra ID) | Aucun mot de passe maison à stocker ; un départ est désactivé une seule fois, dans l'annuaire | Faible | Dév + IT (enregistrement de l'application) | — | Indispensable |
| **Droits « refusés par défaut »**, vérifiés **côté serveur** | Un oubli ferme l'accès au lieu de l'ouvrir | Faible | Dév | Tests ✅ | Indispensable |
| **Validation des entrées côté serveur** (dates, types, longueurs) | Refuser les données absurdes ou malveillantes (ex. attribution sur une date passée) | Faible | Dév | Tests ✅ | Indispensable |
| **Journal d'audit** (qui a modifié quoi, quand) | Comprendre un incident, répondre à « qui a supprimé mon absence ? » | Faible | Dév ; l'IT conserve | ✅ | Indispensable |
| **Secrets hors du code** (dans un coffre, lus au démarrage) | Le code peut être lu sans exposer la base | Faible | IT (coffre) + dév | Détection ✅ | Indispensable |
| **Messages d'erreur sobres** pour l'utilisateur, détaillés dans les journaux | Ne pas révéler l'intérieur du système (OWASP A10:2025) | Nul | Dév | — | Recommandé |

Choix retenus pour Planastre :
- **3 rôles fixes** (visiteur, utilisateur, administrateur) + responsable de TMA, au lieu du réglage page par page : plus simple à tester et à auditer.
- La bibliothèque de connexion doit être **officielle ou activement maintenue**. Exemple vérifié : MSAL Node (Microsoft).
- Les accents (« Congés ») doivent survivre à la reprise des données. Un test automatique y sera dédié.

### Point RGPD : le motif « Maladie »

Planastre affiche le **type** d'absence (Congés, RTT, Maladie…) dans le planning, visible par les collègues. Or une absence pour maladie renseigne sur l'état de santé d'une personne, et les données de santé sont des **données sensibles** au sens de l'article 9 du RGPD.

**Recommandation, à faire valider par le DPO ou le service juridique** (ce n'est pas un avis juridique) :
- **Minimisation** : les collègues voient « **Absent** », pas le motif. Le motif n'est visible que par la personne concernée et par ceux qui en ont strictement besoin (à définir avec le DPO).
- Se demander si le motif « Maladie » doit être **enregistré dans cet outil**, alors que le calcul de couverture n'a besoin que de « absent / présent ».
- Fixer une **durée de conservation** des absences et la faire appliquer automatiquement.
- Ne jamais écrire de motif d'absence dans les journaux techniques.

**Preuve à fournir** : historique des relectures dans la forge (100 % des modifications relues) ; grille ASVS niveau 2 remplie (exigence → où dans le code → test associé) ; rapports SAST sans alerte bloquante ; avis écrit du DPO sur le motif d'absence.
**Qui** : développeur ; relecteur ; IT pour le SSO et le coffre ; DPO consulté.
**Priorité** : voir la colonne du tableau. Grille ASVS : niveau 2 **recommandé**, niveau 3 **non visé** (inutile pour cet outil).

---

## 6. Isoler le serveur et séparer les environnements

**Pourquoi.** Si l'application est un jour compromise, l'attaquant ne doit atteindre ni le reste du réseau ni les autres bases. Et une erreur de test ne doit jamais toucher les vraies données.

### Ce qu'on fait

| Pratique | Intérêt | Qui | Auto ? | Priorité |
|---|---|---|---|---|
| **4 environnements séparés** : développement (poste du dév), test (créé par le pipeline), **préproduction** (copie fidèle de la production, données fictives), **production** | Tester sans risque ; la préproduction répète chaque mise en production | IT (préprod, prod) ; dév (dev, test) | En partie | Indispensable |
| **Conteneurs** (Docker ou équivalent) : une seule image construite, puis déployée telle quelle en préprod et en prod | Ce qui a été testé est exactement ce qui tourne | Dév construit ; IT exécute | ✅ | Recommandé |
| **Moindre privilège pour la base** : un compte « application » (lire et écrire dans ses tables, rien d'autre), un compte « migration » utilisé seulement au déploiement, un compte « lecture seule » pour le support. **Jamais `root`, `sa` ou `postgres`** pour l'application. | Limiter les dégâts d'une faille. L'actuel Planastre se connecte en `root`. | IT crée les comptes ; dév fournit la liste des droits | — | Indispensable |
| **Segmentation réseau** : la base n'accepte que le serveur d'application ; le site n'est joignable que depuis le réseau interne ou le VPN | Une compromission reste confinée | IT | — | Indispensable |
| **Reverse proxy + TLS** (le site passe par un frontal qui chiffre les échanges, `https`) | Chiffrement, un seul point d'entrée à surveiller | IT | Renouvellement du certificat ✅ si possible | Indispensable |
| **Coffre à secrets** (celui que l'IT utilise déjà) | Aucun mot de passe dans le code ni dans un fichier partagé | IT | — | Indispensable |
| **Durcissement du système**, selon le **référentiel CIS** (guides de configuration sécurisée, ex. Ubuntu, Windows Server, Docker, PostgreSQL, SQL Server) | Retirer ce qui ne sert pas, fermer ce qui est ouvert par défaut | IT | Vérification en partie automatisable | Recommandé |
| **Sauvegardes 3-2-1** : 3 copies, sur 2 supports différents, dont 1 hors site (idéalement hors ligne ou non modifiable) ; chiffrées | Survivre à une panne, une erreur, un rançongiciel | IT | ✅ | Indispensable |
| **Test de restauration** trimestriel, chronométré | Une sauvegarde jamais restaurée n'est pas une sauvegarde | IT | — | Indispensable |
| **Journalisation centralisée** (les journaux partent vers l'outil commun de l'IT) | Enquêter sans se connecter au serveur ; les traces survivent si le serveur tombe | IT ; dév fournit des journaux lisibles | ✅ | Recommandé |
| **Surveillance de disponibilité** (ex. Uptime Kuma, outil libre et maintenu, ou l'outil déjà en place) | Être prévenu avant les utilisateurs | IT | ✅ | Indispensable |
| **Mises à jour planifiées** du système et des images, une fenêtre mensuelle | Fermer les failles connues | IT (système) ; dév (application) | En partie | Indispensable |

**Objectifs de reprise proposés, à valider par la direction** : perte de données maximale de **24 h** (une sauvegarde par nuit) ; remise en service en **1 jour ouvré**. Planastre n'est pas critique à l'heure près ; viser plus coûterait plus cher sans bénéfice clair.

**Preuve à fournir** : schéma d'architecture (serveurs, flux, comptes, emplacement des secrets) ; liste des comptes de base avec leurs droits ; procès-verbal du dernier test de restauration (date, durée, résultat) ; capture de la règle de surveillance ; écarts au référentiel CIS justifiés.
**Qui** : surtout l'IT. Le développeur fournit l'image, la liste des droits nécessaires et des journaux exploitables.

---

## 7. Gestion de version : tout est tracé, rien n'est modifié en direct

**Pourquoi.** L'actuel Planastre n'a aucun historique : impossible de savoir qui a changé quoi, ni de revenir en arrière. Avec Git (logiciel qui garde l'historique de chaque modification), chaque changement est visible, relu et réversible.

### Ce qu'on fait

- [ ] Code, configuration, scripts de base de données et **documentation** dans **un seul dépôt Git**, sur la forge que l'IT utilise déjà (GitHub, GitLab, Azure DevOps, Gitea…).
- [ ] **Branche principale protégée** : personne ne peut y écrire directement, même l'administrateur.
- [ ] **Aucune modification directe en production** : tout passe par le dépôt et le pipeline.
- [ ] **Relecture obligatoire** (deuxième personne) et pipeline au vert avant toute fusion.
- [ ] **Messages de commit clairs** : quoi et pourquoi (« Corrige : absence du matin retirée toute la journée »).
- [ ] **Versions numérotées** selon **SemVer** (MAJEUR.MINEUR.CORRECTIF : 2.0.0 casse la compatibilité, 1.3.0 ajoute une fonction, 1.2.1 corrige un bug) et **étiquette** Git par version.
- [ ] **Journal des changements** (*changelog*) écrit pour des humains, selon le modèle « Keep a Changelog ».
- [ ] **Migrations de base versionnées et réversibles** : chaque changement de structure est un script numéroté, avec son script d'annulation, testé en préproduction.
- [ ] **Retour arrière documenté** (*rollback*), décrit plus bas.
- [ ] Commits signés : **optionnel**.

### Schéma de branches (volontairement simple)

```text
main  ──●────────●────────●───────────●──►   toujours déployable, protégée
         \      / \      /             \
          ●──●─●   ●──●─●               v1.2.0 (étiquette = version en production)
       branche courte  branche courte
       (1 à 3 jours, 1 sujet, fusion après relecture + pipeline vert)
```

Pas de branche « develop », pas de branches longues : pour une équipe de 1 à 3 personnes, cela ajoute de la complexité sans bénéfice.

### Retour arrière en 3 niveaux

| Situation | Action | Durée visée |
|---|---|---|
| La nouvelle version a un bug, la base n'a pas changé | Redéployer l'image de la version précédente (étiquette) | Quelques minutes |
| La base a changé | Les migrations sont écrites pour que **l'ancienne version fonctionne encore** avec la nouvelle structure (on ajoute d'abord, on retire seulement à la version suivante) ; sinon, script d'annulation | Moins d'1 h |
| Données corrompues | Restaurer la sauvegarde de la nuit (procédure testée chaque trimestre) | Moins d'1 jour ouvré |

**Preuve à fournir** : capture des règles de protection de branche ; journal des changements à jour ; une répétition du retour arrière en préproduction avant G5.
**Qui** : développeur (au quotidien) ; IT (administre la forge et les protections).
**Priorité** : tout est **indispensable**, sauf les commits signés (**optionnel**).

---

## 8. Tests

**Pourquoi.** Les tests automatiques sont la mémoire de l'outil : ils vérifient à chaque modification que ce qui fonctionnait fonctionne toujours, **même après le départ du développeur d'origine**.

### La pyramide des tests

```text
            /\        Recette utilisateur (humains, à chaque version)
           /  \       Bout en bout (Playwright) : peu, sur les parcours clés
          /----\      API (Newman) et intégration (application + base de test)
         /------\     Unitaires : beaucoup, rapides (calcul de couverture, droits)
```

Beaucoup de tests rapides en bas, peu de tests lents en haut.

| Type de test | Ce qu'il vérifie (exemple Planastre) | Outil (vérifié) | Quand | Qui | Priorité |
|---|---|---|---|---|---|
| **Unitaire** | Le calcul « affectés − absents − fermetures », demi-journée par demi-journée | Lanceur de tests du langage choisi | Chaque modification | Dév | Indispensable |
| **Intégration** | L'application lit et écrit correctement dans une vraie base de test ; les accents survivent | Idem + base jetable | Chaque modification | Dév | Indispensable |
| **API et scénarios** | Créer une absence → la couverture change → la supprimer → elle revient ; un utilisateur ne peut pas modifier l'absence d'un collègue (refus attendu) | Postman (collections) exécutées par **Newman** en ligne de commande | Chaque modification | Dév | Recommandé |
| **Bout en bout** | Voir l'encadré ci-dessous | **Playwright** | Chaque modification | Dév ; l'IT lit le rapport | Indispensable |
| **Accessibilité automatique** | Contrastes, libellés, navigation au clavier sur les écrans clés | **axe** (`@axe-core/playwright`) | Chaque modification | Dév | Recommandé |
| **Charge légère** | 50 utilisateurs ouvrent le planning en même temps : réponse en moins de 2 s pour 95 % des requêtes (seuil à valider) | **k6** | Une fois avant G4, puis si l'usage change | Dév | Optionnel |
| **Scan dynamique de sécurité** | Le site déployé ne présente pas de défauts connus (en-têtes, cookies, etc.) | **ZAP**, scan « baseline » (passif, sans attaque) | Chaque déploiement en préprod + avant G4 | IT sécurité | Recommandé |
| **Recette utilisateur (UAT)** | Les vrais utilisateurs jouent une grille de 15 à 25 scénarios | Grille partagée | Avant G3 | Utilisateurs référents | Indispensable |
| **Non-régression** | Tous les tests ci-dessus, rejoués automatiquement ; chaque bug corrigé reçoit son test | Pipeline | Chaque modification | Auto | Indispensable |
| **Restauration de sauvegarde** | La sauvegarde de la nuit se restaure sur un serveur vide et l'application démarre | Procédure écrite | Avant G4, puis chaque trimestre | IT | Indispensable |

> **Ce que vérifie un test Playwright sur Planastre** (exemple) : un robot ouvre un vrai navigateur. Il se connecte avec l'utilisateur fictif « Alice » et déclare une absence lundi matin. Il se connecte ensuite avec « Bob », l'autre personne de la TMA « Client A », et fait de même. Il vérifie alors que :
> - le planning montre lundi matin en rouge **avec le texte** « Aucune personne disponible » ;
> - lundi après-midi affiche Alice (niveau 1) puis Bob (niveau 2) ;
> - la page des alertes liste lundi matin, mais pas le 15 août, jour de fermeture de « Client A » ;
> - un visiteur voit « Absent », jamais « Maladie ».
>
> Le même test est rejoué en taille téléphone (390 px).

### Données de test

- **Jamais de vraies données de production en test ou en préproduction.** On utilise des personnes et des TMA fictives (Alice, Bob, « Client A »), générées par un script versionné.
- Si une copie de production devient indispensable (enquête sur un bug), elle est **anonymisée** par un script relu, puis détruite après usage.
- Les collections et environnements Postman sont **rangés dans Git, sans aucun secret**, et exécutés par Newman en local ou dans le pipeline, sans synchronisation vers le cloud de Postman.

### Critères mesurables

- **0 test en échec** pour fusionner une modification. Pas d'exception.
- **Calcul de couverture des TMA et droits d'accès** : **chaque règle et chaque cas limite écrits dans la spécification ont au moins un test** (matrice règle → test, relue en G4). Le taux de couverture du code de ce module est mesuré. Toute partie non testée doit être justifiée en relecture. On ne fixe pas de pourcentage « magique » : 80 % de lignes couvertes peut laisser de côté le seul cas qui compte (la demi-journée), alors que la matrice règle → test, elle, l'empêche.
- **Accessibilité** : 0 violation « grave » ou « critique » signalée par axe sur les écrans clés, **plus** une vérification manuelle (clavier, lecteur d'écran sur 2 écrans). L'outil automatique ne détecte qu'une partie des problèmes ; Playwright le dit lui-même.
- **Recette** : 100 % des scénarios « bloquants » réussis ; les anomalies mineures restantes sont listées et acceptées par écrit.

**Preuve à fournir** : rapport de tests du pipeline (dernière version) ; matrice règle → test ; rapport axe ; rapport ZAP ; grille de recette signée ; procès-verbal de restauration.
**Qui** : développeur (tests automatiques) ; utilisateurs (recette) ; IT (restauration, lecture des rapports ZAP).

---

## 9. Pipeline automatique et chaîne d'approvisionnement logicielle

**Pourquoi.** Une application moderne embarque des centaines de **dépendances** (bibliothèques écrites par d'autres). Une faille dans l'une d'elles devient une faille chez nous. En mars 2026, l'outil de sécurité **Trivy** a lui-même été piraté : de fausses versions et des étiquettes modifiées volaient les secrets des pipelines (alerte officielle CVE-2026-33634, niveau critique). Personne n'est à l'abri, d'où les règles d'intégrité ci-dessous.

Un **pipeline** (CI/CD, chaîne automatique de contrôle et de déploiement) rejoue tous les contrôles à chaque modification, sans intervention humaine.

### Le tableau des contrôles

Les outils cités existent et sont maintenus au 15 octobre 2026 (vérification faite, voir les sources). On retient ceux qui s'intègrent à la forge de l'IT.

| Contrôle | Outil | Quand | Qui regarde le résultat | Ce qui bloque |
|---|---|---|---|---|
| Installation reproductible (versions figées) | `npm ci` + fichier de verrouillage (`package-lock.json`) | Chaque modification | Auto | Fichier de verrouillage absent ou incohérent |
| Compilation + typage | TypeScript | Chaque modification | Dév | Toute erreur |
| Lint + format | ESLint (ou équivalent) | Chaque modification | Dév | Toute erreur |
| Tests unitaires, intégration, API, bout en bout, accessibilité | Lanceur de tests, Newman, Playwright, axe | Chaque modification | Dév ; relecteur | 1 seul échec |
| Dépendances vulnérables (SCA) | `npm audit` + **OSV-Scanner** | Chaque modification **et chaque nuit** | Dév ; résumé mensuel à l'IT | Faille **critique** ou **élevée** ayant un correctif disponible |
| Mises à jour proposées automatiquement | **Dependabot** (GitHub) ou **Renovate** (GitHub, GitLab, Azure DevOps, Gitea…) | Hebdomadaire ; immédiat pour une faille | Mainteneur | — (propositions relues comme toute modification) |
| Image conteneur vulnérable | **Trivy** | À chaque construction + chaque nuit | IT | Faille critique |
| Analyse statique du code (SAST) | **Semgrep** (édition communautaire, gratuite) ; **CodeQL** si la forge est GitHub avec la licence « Code Security » (payante pour un dépôt privé) | Chaque modification | Dév ; relecteur | Nouvelle alerte de niveau « erreur » non traitée |
| Secrets dans le code | **Gitleaks** (voir remarque) | Chaque modification + sur le poste avant envoi | Dév ; IT si fuite | Tout secret détecté |
| Inventaire des composants (SBOM) | Format **CycloneDX** (ou SPDX), produit par cyclonedx-npm, Syft ou Trivy | À chaque version | IT archive avec la version | Pas de SBOM = pas de mise en production |
| Licences | Trivy (analyse de licences) ou ORT | À chaque version | IT ; juridique si doute | Licence hors de la liste autorisée |
| Scan dynamique (DAST) | ZAP baseline | Chaque déploiement en préprod | IT sécurité | Alerte réglée sur « FAIL » |
| Intégrité de la chaîne | Actions et images **épinglées par empreinte** (SHA, *digest*), signatures vérifiées, **délai d'attente** avant d'adopter une nouvelle version (*cooldown* Dependabot, `minimumReleaseAge` Renovate) | Configuration permanente | Relecteur | Action ou image non épinglée |
| Relecture humaine | Forge | Chaque modification | 2e personne | Pas d'approbation |

**Remarque sur Gitleaks.** Son auteur le déclare « terminé » : il ne reçoit plus que des correctifs de sécurité. Il reste utilisable. Alternatives actives : **Betterleaks** (successeur, du même auteur, récent : créé en février 2026) ou **TruffleHog**. Le choix est à faire en G0.

### Règles sur les dépendances

- [ ] **Versions figées** par le fichier de verrouillage, versionné dans Git. Installation uniquement par `npm ci`.
- [ ] **Ajouter une dépendance = une décision relue.** Une note de 5 lignes dans la demande de fusion :
  - pourquoi elle est nécessaire (peut-on s'en passer ?) ;
  - **maintenance active** (version récente, plusieurs mainteneurs) ;
  - licence autorisée ;
  - score OpenSSF Scorecard, si disponible (outil gratuit qui note les pratiques de sécurité d'un projet libre).
- [ ] **Mises à jour régulières** : les mises à jour mineures sont fusionnées chaque semaine, après un délai d'attente de quelques jours (le délai par défaut de Dependabot est de 3 jours ; il ne s'applique pas aux correctifs de sécurité). La montée de version majeure du framework (environ tous les 1 à 2 ans pour Next.js, dont chaque version majeure est maintenue 2 ans) figure dans la fiche d'entretien.
- [ ] **Une vulnérabilité critique bloque la mise en production.** Exception possible seulement par une **dérogation écrite** :
  - la faille n'est pas exploitable chez nous, et pourquoi ;
  - la mesure de protection en attendant ;
  - une date limite de 30 jours au plus ;
  - la signature du référent sécurité IT **et** du responsable du projet.

  La dérogation est archivée dans le dépôt.

**Preuve à fournir** : rapport du pipeline de la version livrée (tous les contrôles verts ou dérogations jointes) ; SBOM de la version ; liste des licences ; politique de dépendances écrite dans le dépôt.
**Qui** : le développeur met en place le pipeline ; l'IT lit les résumés et décide des dérogations ; tout le reste est automatique.
**Priorité** : SCA, SAST, secrets, versions figées, blocage des failles critiques, épinglage : **indispensable**. SBOM et licences : **recommandé**. CodeQL payant, DAST complet (avec attaques) : **optionnel**.

> **Coût de mise en place** (estimation non confrontée à un devis) : environ **3 à 6 jours-homme** de développeur pour monter ce pipeline. Ce travail n'apparaît pas explicitement dans l'estimation de l'option B du rapport (46 à 85 jours). Il faut soit le compter dans la ligne « Socle », soit l'ajouter au devis. Ensuite, il fonctionne seul.

---

## 10. Maintenance dans la durée

**Pourquoi.** C'est exactement ce qui manque aujourd'hui : un document qui dit « quoi faire quand ça casse » et « quoi faire régulièrement pour que ça ne casse pas ». Ces documents sont des **livrables**, pas des bonus (rapport, section 4, conditions 1 à 4 et 7).

### Ce qu'on fait

| Livrable ou règle | Intérêt | Qui | Priorité |
|---|---|---|---|
| **Manuel de dépannage** (symptôme → cause probable → quoi faire → qui appeler) | Réparer sans le développeur | Dév rédige, IT relit et teste | Indispensable |
| **Fiche d'entretien** avec calendrier | Savoir quoi faire et quand | Dév rédige, IT valide | Indispensable |
| **Procédure de réinstallation complète**, testée par une personne de l'IT qui n'a pas développé | Repartir de zéro après un sinistre | Dév rédige, IT exécute | Indispensable |
| **Schéma d'architecture** d'une page | Comprendre en 5 minutes où est quoi | Dév | Indispensable |
| **Décisions d'architecture** (ADR : une demi-page par décision importante, « contexte → choix → conséquences ») | Comprendre **pourquoi** dans 3 ans | Dév | Recommandé |
| **Règle des deux personnes** : au moins 2 personnes capables de tout refaire | Supprimer la dépendance à une seule tête | Direction (l'impose), IT | Indispensable |
| **Exercice « bus factor »** annuel : le développeur est absent, l'IT répare seule une panne provoquée | Prouver, pas supposer | IT + dév (observateur) | Indispensable |
| **Passation formelle** à chaque départ ou changement de prestataire | Ne rien perdre au départ | Dév sortant + IT | Indispensable |
| **Procédure d'incident** (qui prévenir, comment communiquer, compte rendu après coup) | Réagir vite et apprendre | IT | Indispensable |
| **Astreinte applicative** : en heures ouvrées seulement, l'IT en premier niveau, le développeur ou le prestataire en second | Planastre ne justifie pas une garde de nuit | IT + dév | Recommandé |
| **Plan de continuité** : que faire si l'outil est indisponible 1 jour ou 1 semaine (export quotidien du planning en PDF ou tableur, lisible sans l'application) | Continuer à couvrir les TMA pendant une panne | IT + référent métier | Recommandé |
| **Fin de vie** : critères d'arrêt ou de remplacement, revus chaque année | Ne pas recréer un Planastre abandonné | Direction + IT | Recommandé |
| **Clause de support** si un prestataire développe : garantie de 3 à 6 mois, délai d'intervention, remise de tout le code et des documents, réversibilité | Ne pas être pris en otage | Direction + achats | Indispensable si prestataire |

**Critères de fin de vie proposés** : le framework ou la base n'ont plus de correctifs de sécurité et la montée de version coûte plus que 30 % d'une reconstruction ; moins de 2 personnes savent le maintenir pendant plus de 3 mois ; un outil du marché couvre désormais le calcul de couverture par TMA.

### Modèle de manuel de dépannage (extrait)

> **Fiche 1. Le site ne répond plus (page blanche ou erreur 502)**
> - **Ce qu'on voit** : alerte de surveillance « Planastre injoignable » ; les utilisateurs signalent une page d'erreur.
> - **Causes probables** : (1) le conteneur de l'application est arrêté ; (2) la base de données ne répond pas ; (3) le disque du serveur est plein.
> - **Quoi faire** :
>   1. Vérifier l'état du conteneur et le redémarrer (commande exacte en annexe A).
>   2. S'il redémarre puis s'arrête, lire les 50 dernières lignes du journal : « connection refused » → passer à la base, fiche 4 ; « no space left » → libérer les anciens journaux (annexe B).
>   3. Vérifier que le site répond, puis noter l'incident.
> - **Qui appeler** : IT niveau 1 → IT niveau 2 (nom, téléphone) → développeur ou prestataire, en heures ouvrées.
> - **Temps habituel de résolution** : 15 à 30 min.

> **Fiche 2. Personne ne peut se connecter (erreur après la page de connexion Microsoft)**
> - **Ce qu'on voit** : connexion Microsoft acceptée, puis message d'erreur de Planastre, pour tout le monde.
> - **Causes probables** : (1) le **secret de l'application** enregistré dans Entra ID a **expiré** (sa date d'expiration figure dans la fiche d'entretien) ; (2) l'adresse du site a changé et ne correspond plus à l'adresse de retour déclarée ; (3) l'horloge du serveur est décalée.
> - **Quoi faire** :
>   1. Dans le centre d'administration Entra : vérifier la date d'expiration du secret. Si elle est dépassée, créer un nouveau secret, le ranger dans le coffre, puis redémarrer l'application (annexe C).
>   2. Sinon, comparer l'adresse de retour déclarée et l'adresse réelle.
>   3. Sinon, vérifier la synchronisation de l'horloge.
> - **Qui appeler** : IT (administrateur Entra) ; le développeur seulement si les trois causes sont écartées.
> - **Prévention** : rappel dans le calendrier **un mois avant** l'expiration.

> **Fiche 3. Une alerte rouge paraît fausse (« Aucune personne disponible » alors que quelqu'un est là)**
> - **Ce qu'on voit** : un responsable signale une alerte injustifiée sur une TMA.
> - **Causes probables** (par fréquence attendue) : (1) absence mal saisie (journée au lieu de matin) ; (2) personne non affectée à la TMA, ou affectation expirée ; (3) jour de fermeture saisi par erreur ; (4) vrai bug de calcul.
> - **Quoi faire** :
>   1. Ouvrir la fiche de la TMA et regarder l'onglet « Pourquoi cette alerte ? ». Il liste les personnes affectées et le motif d'exclusion de chacune. Cet écran d'explication est à prévoir dans la spécification : il évite d'appeler le développeur pour la plupart des alertes contestées.
>   2. Si c'est une erreur de saisie, la corriger ou la faire corriger.
>   3. Si tout est juste et que l'alerte persiste, c'est un bug : ouvrir un ticket avec la TMA, la date, la demi-journée et une capture d'écran.
> - **Qui appeler** : référent métier pour les données ; développeur pour un bug (un test reproduisant le bug sera ajouté avec la correction).

Chaque fiche se termine par « dernière vérification : date, nom ». Le manuel est rejoué lors de l'exercice annuel.

### Exemple de calendrier d'entretien

| Fréquence | Tâche | Qui | Durée estimée |
|---|---|---|---|
| **Quotidien** | Sauvegarde de la base, analyses de sécurité de nuit, surveillance de disponibilité | **Automatique** | 0 |
| **Hebdomadaire** | Lire le rapport de sauvegarde (succès ? taille normale ?) | IT | 10 min |
| | Relire et fusionner les mises à jour de dépendances proposées | Mainteneur (dév ou IT formée) | 20 à 40 min |
| **Mensuel** | Appliquer les mises à jour du système et de l'image (fenêtre planifiée, préprod d'abord) | IT | 30 à 60 min |
| | Lire le résumé de sécurité (failles ouvertes, dérogations en cours) | IT | 20 min |
| | Vérifier l'espace disque et le volume des journaux | IT | 10 min |
| **Trimestriel** | **Test de restauration** sur un serveur vide, chronométré, avec procès-verbal | IT | 2 h |
| | Revue des comptes et des droits (départs, changements de rôle) | IT + référent métier | 30 min |
| | Vérifier les dates d'expiration (secret Entra, certificat TLS) | IT | 10 min |
| **Annuel** | Saisir ou importer les **jours fériés de l'année suivante** (en novembre) | Référent métier | 15 min |
| | **Exercice « bus factor »** (panne provoquée, l'IT répare seule) | IT + dév observateur | ½ à 1 jour |
| | Relire le manuel de dépannage et la procédure de réinstallation | IT | 2 h |
| | Vérifier les dates de fin de support (framework, moteur d'exécution, base de données) et planifier les montées de version | Mainteneur + IT | 1 h |
| | Durée de conservation des absences : vérifier la purge automatique | IT + DPO | 30 min |
| | Revue de fin de vie (section 10) | Direction + IT | 30 min |
| **Tous les 1 à 2 ans** | Montée de version majeure du framework | Dév (ou IT formée) | 2 à 5 jours |

**Preuve à fournir** : manuel relu et signé par les 2 personnes de l'IT ; procès-verbal de la réinstallation complète faite par l'IT ; compte rendu de l'exercice de panne avant G4.

---

## 11. Charge de travail de l'IT

**Pourquoi.** L'IT a raison de demander combien de temps cet outil va lui coûter. Voici une réponse chiffrée, avec ses hypothèses.

### Qui fait quoi

| L'IT fait | Le développeur (ou prestataire) fait | C'est automatique |
|---|---|---|
| Fournir et durcir les serveurs, créer les comptes de base, gérer le coffre | Écrire le code, les tests, le pipeline, la documentation | Compilation, lint, tous les tests |
| Enregistrer l'application dans Entra ID | Corriger les bugs, fusionner les mises à jour de dépendances | Analyses de dépendances, de code, de secrets, d'images |
| Lire les rapports de sauvegarde et de sécurité | Préparer chaque version (journal des changements, migrations) | Proposition des mises à jour |
| Appliquer les mises à jour système | Rédiger et tenir à jour le manuel et la fiche d'entretien | Sauvegarde quotidienne |
| Tester la restauration chaque trimestre | Monter les versions majeures du framework | Surveillance et alerte de disponibilité |
| Décider des dérogations de sécurité | Former l'IT, participer à l'exercice annuel | Production du SBOM à chaque version |
| Assurer le premier niveau en cas d'incident | Assurer le second niveau en cas d'incident | Blocage d'une fusion si un contrôle échoue |

### Estimation du temps récurrent de l'IT

> **Estimation prudente, non confrontée à un cas réel.** À revoir après 6 mois d'exploitation. Chaque ligne se calcule à partir du calendrier d'entretien (section 10) : l'IT peut refaire le calcul.

| Poste | Calcul (d'après le calendrier) | Heures par mois (moyenne lissée) |
|---|---|---|
| Tâches hebdomadaires IT | 10 min × 4,3 semaines | ≈ 0,7 h |
| Tâches mensuelles IT | 60 à 90 min | 1 à 1,5 h |
| Tâches trimestrielles IT | ≈ 2 h 40 ÷ 3 | ≈ 0,9 h |
| Tâches annuelles IT (exercice de panne, relecture du manuel, fins de support, purge, fin de vie) | 7,5 à 11 h ÷ 12 | 0,6 à 0,9 h |
| **Sous-total exploitation IT** | | **≈ 3 à 4 h** |
| Mises à jour de dépendances | 20 à 40 min × 4,3 semaines | 1,4 à 2,9 h |
| Montée de version majeure du framework | 2 à 5 jours tous les 1 à 2 ans, lissés | 0,6 à 2,9 h |
| **Sous-total maintenance applicative** (développeur, ou personne de l'IT formée) | | **≈ 2 à 6 h** |
| **Total si l'IT reprend tout** | | **≈ 5 à 10 h par mois, soit environ 9 à 17 jours-homme par an** |

**Articulation avec le rapport comparatif.** Le rapport prévoit **5 à 10 jours-homme par an** d'entretien : mises à jour de sécurité et petites corrections, donc la **maintenance applicative**. Le sous-total ci-dessus (2 à 6 h par mois, soit environ 3,5 à 10 jours par an) reste dans cette enveloppe. **L'exploitation et les exercices exigés par la section 4 du rapport s'y ajoutent** (environ 5 à 7 jours par an). Une partie est déjà assurée par l'IT pour tous ses serveurs (mises à jour système, contrôle des sauvegardes). Le reste est nouveau : test de restauration, exercice annuel, relecture du manuel. C'est le prix de la sécurité demandée, et **la direction doit l'accepter explicitement** (question 3 du rapport).

**Hypothèses** :
- un seul serveur d'application et une base, en réseau interne ;
- les mises à jour système font déjà partie de la routine de l'IT pour ses autres serveurs (on ne compte ici que le surplus) ;
- le pipeline et les alertes sont en place et fonctionnent ;
- environ 15 écrans, sans nouvelle fonction ;
- **hors incidents** (imprévisibles) et **hors évolutions** demandées par les utilisateurs.

**Trois périodes coûtent plus** : les 4 à 6 semaines de surveillance renforcée après la mise en production (prévoir 1 à 2 h par semaine), l'année d'une montée de version majeure, et la mise en place initiale.

> **Mise en place initiale par l'IT** (une fois, estimation) : environ **3 à 6 jours-homme** pour la préproduction, la production, les comptes, le coffre, les sauvegardes, la surveillance et le reverse proxy, plus **2 à 3 jours par personne formée**. La formation est en partie comptée dans le rapport (ligne « Dossier de maintenance et formation »).

### Ce que l'IT n'aura **pas** à faire

- [ ] Lire le code pour savoir s'il est sûr : les analyses automatiques et la relecture s'en chargent, et les rapports le prouvent.
- [ ] Surveiller à la main les failles des bibliothèques : les alertes arrivent seules, avec la correction proposée.
- [ ] Lancer les tests : ils tournent à chaque modification.
- [ ] Gérer des mots de passe utilisateurs : la connexion passe par l'annuaire de l'entreprise.
- [ ] Deviner comment réparer : le manuel le dit.
- [ ] Modifier la production à la main : tout passe par le pipeline.
- [ ] Écrire la documentation : c'est un livrable du développeur, que l'IT relit.

**Preuve à fournir** : un relevé simple des heures réellement passées (date, tâche, durée), comparé à cette estimation après 6 mois.
**Qui** : l'IT tient le relevé ; la direction arbitre si l'écart est important.
**Priorité** : **indispensable**. Sans relevé, la charge redevient une impression.

---

## 12. Rester proportionné : petit, standard, et ce qu'on laisse de côté

**Pourquoi.** Un outil interne d'une quinzaine d'écrans ne doit pas recevoir une « usine à gaz ». Chaque contrôle en trop coûte du temps à construire **et** à entretenir.

### Principe « petit et standard »

- **Technologies que l'IT maîtrise déjà** (rapport, section 4, condition 6, et question 4 à la direction). Next.js avec PostgreSQL ou SQL Server n'est **qu'un exemple**. Si l'IT connaît mieux une autre pile courante et maintenue, on la prend.
- **Version resserrée** : les fonctions d'aujourd'hui, défauts corrigés, rien de plus au premier lancement.
- **Peu de dépendances**, une seule base, un seul serveur d'application.

### Ce qui est volontairement laissé de côté

| Pratique écartée | Pourquoi on s'en passe | Quand la reconsidérer |
|---|---|---|
| Orchestrateur de conteneurs (ex. Kubernetes) | Un seul serveur suffit ; l'IT n'aurait qu'un outil de plus à maîtriser | Jamais pour cet outil seul |
| Découpage en micro-services | Complexité sans bénéfice pour 15 écrans | Jamais pour cet outil seul |
| Haute disponibilité multi-serveurs | 1 jour d'arrêt est acceptable (à valider) | Si la direction exige moins de 1 h d'arrêt |
| Astreinte de nuit et de week-end | Planastre sert en heures ouvrées | Si la question 1 du rapport change la réponse |
| Niveau ASVS 3, certification formelle | Réservé aux applications très sensibles | Si l'outil traite des données plus sensibles |
| Test d'intrusion externe complet | Coûteux ; ZAP et la grille ASVS couvrent l'essentiel ici | Avant ouverture sur Internet, ou après un incident |
| Tests de charge poussés | Quelques dizaines d'utilisateurs | Si l'usage s'étend au groupe entier |
| Commits signés, niveaux SLSA | Bénéfice faible pour une équipe de 1 à 3 personnes | Si la forge est partagée avec des tiers |
| Outil dédié de corrélation de journaux (SIEM) | On utilise l'outil commun de l'IT, s'il existe | — |

### Les 10 principaux risques du projet et leur parade

| # | Risque | Parade |
|---|---|---|
| 1 | Le développeur part, personne ne sait reprendre | Règle des 2 personnes, manuel, exercice annuel, passation formelle |
| 2 | Le projet déborde (ajouts en route) | Hors périmètre signé en G0 ; toute nouvelle demande va dans une liste pour la version suivante |
| 3 | Le calcul de couverture est faux (comme aujourd'hui) | Règles écrites avec exemples, matrice règle → test, démonstration à chaque itération |
| 4 | Faille dans une dépendance | SCA chaque nuit, mises à jour hebdomadaires, blocage des failles critiques |
| 5 | Chaîne d'outils compromise (cas Trivy, mars 2026) | Épinglage par empreinte, signatures, délai d'attente, secrets du pipeline réduits au minimum |
| 6 | Fuite d'un motif « Maladie » | Minimisation validée par le DPO, test automatique « un visiteur ne voit pas le motif » |
| 7 | Reprise des données ratée (accents, doublons) | Script de reprise versionné, testé sur une copie, contrôle des totaux avant/après |
| 8 | Sauvegarde inutilisable le jour J | Restauration testée chaque trimestre, procès-verbal |
| 9 | Charge IT sous-estimée | Estimation explicite (section 11), revue après 6 mois |
| 10 | Outil abandonné dans 5 ans, comme l'actuel | Revue annuelle de fin de vie, montées de version planifiées, versions maintenues uniquement |

---

## 13. Réception, feuille de route, rôles, premières actions

### 13.1 Checklist de réception (« Définition de terminé »)

L'IT ne signe la porte **G4** que si **chaque** preuve est remise. Aucune case ne se coche sur parole.

**Qualité et tests**
- [ ] Rapport du pipeline de la version livrée : tous les contrôles verts, ou dérogations signées jointes.
- [ ] Matrice règle → test du calcul de couverture et des droits, relue.
- [ ] Grille de recette jouée et **signée** par le référent métier.
- [ ] Rapport d'accessibilité (axe + vérification manuelle) ; écarts listés.

**Sécurité**
- [ ] Rapports SCA, SAST, secrets et image : aucune faille critique ouverte sans dérogation.
- [ ] Rapport ZAP sur la préproduction.
- [ ] Grille ASVS niveau 2 remplie.
- [ ] **SBOM** de la version (CycloneDX ou SPDX) et liste des licences.
- [ ] Avis écrit du DPO sur les données d'absence.

**Exploitation**
- [ ] Schéma d'architecture, liste des comptes et de leurs droits, emplacement des secrets.
- [ ] **Test de restauration réussi** (procès-verbal daté).
- [ ] **Réinstallation complète** réalisée par une personne de l'IT qui n'a pas développé.
- [ ] Surveillance de disponibilité active, alerte testée.
- [ ] Retour arrière répété en préproduction.

**Connaissance**
- [ ] Manuel de dépannage et fiche d'entretien **relus** par l'IT.
- [ ] **2 personnes de l'IT formées**, et exercice de panne réussi sans l'aide du développeur.
- [ ] Code, documentation et ADR dans le dépôt ; journal des changements à jour.
- [ ] Si prestataire : contrat avec garantie, support et réversibilité signé.

### 13.2 Feuille de route

Les durées sont indicatives et dépendent du devis (rapport, option B).

| Phase | Contenu | Porte de sortie | Durée indicative |
|---|---|---|---|
| 0. Préalable | Protéger l'actuel Planastre (rapport, section 6, étape 1) | — | En parallèle |
| 1. Cadrage | Atelier utilisateurs, récits, hors périmètre, choix techniques avec l'IT, rôles nommés | **G0** | 1 à 2 semaines |
| 2. Maquettes | Maquettes puis prototype cliquable des 2 plannings et des écrans clés, ordinateur et téléphone | **G1** | 1 à 2 semaines |
| 3. Socle | Dépôt protégé, pipeline complet, environnements, SSO, comptes de base | Pipeline vert sur un écran simple | 1 à 2 semaines |
| 4. Itérations | Écrans de gestion, plannings, calcul de couverture, reprise de données ; démonstration à chaque fin d'itération | **G2** (répétée) | 6 à 12 semaines |
| 5. Recette | Grille de scénarios jouée par les utilisateurs, corrections | **G3** | 2 semaines |
| 6. Préproduction et réception IT | Dossier de preuves, réinstallation par l'IT, exercice de panne, formation | **G4** | 1 à 2 semaines |
| 7. Mise en production | Bascule planifiée, ancienne version conservée en lecture seule | **G5** | 1 jour + vérifications |
| 8. Surveillance renforcée | Suivi quotidien des alertes, retours utilisateurs, mise à jour du manuel | **G6** | 4 à 6 semaines |

### 13.3 Rôles et responsabilités (RACI simplifié)

**R** = réalise · **A** = approuve (une seule personne) · **C** = consulté · **I** = informé

| Activité | Direction | Référent métier | Utilisateurs | Développeur | Relecteur (2e dév ou IT) | IT exploitation | Référent sécurité IT | DPO |
|---|---|---|---|---|---|---|---|---|
| Besoins et hors périmètre (G0) | A | R | C | R | — | C | C | C |
| Maquettes (G1) | I | A | R | R | — | I | — | — |
| Code et tests | — | I | — | R | A (par modification) | I | — | — |
| Pipeline et contrôles | — | — | — | R | C | C | A | — |
| Environnements, comptes, sauvegardes | — | — | — | C | — | R | A | — |
| Données d'absence (RGPD) | I | C | — | R | — | C | C | A |
| Recette (G3) | I | A | R | C | — | I | — | — |
| Réception IT (G4) | I | C | — | R | — | R | A | — |
| Mise en production (G5) | A | C | I | R | — | R | C | — |
| Entretien courant | I | C | — | R | — | R | A (dérogations) | — |
| Exercice annuel de panne | I | — | — | C | — | R | A | — |

### 13.4 Les 5 premières actions

1. **Faire trancher par la direction** les questions 1, 3 et 4 du rapport (sens du mot « astreinte », acceptation d'un outil interne avec ses conditions, technologies maîtrisées par l'IT). Sans réponse, on ne démarre pas.
2. **Nommer les rôles** : référent métier, les 2 personnes de l'IT, le relecteur, le référent sécurité. Prévenir le DPO.
3. **Faire valider par l'IT cette méthode et la checklist 13.1** avant tout devis. Le devis devra chiffrer chaque livrable (rapport, section 6, étape 4) et le pipeline (section 9).
4. **Organiser l'atelier utilisateurs** (½ journée, 3 ou 4 personnes) et en tirer 15 à 25 récits avec critères d'acceptation et le hors périmètre.
5. **Choisir la forge Git et l'outil de pipeline** parmi ceux que l'IT utilise déjà. Créer le dépôt avec la branche principale protégée **dès le premier jour**.

---

## 14. Glossaire

| Mot | En mots simples |
|---|---|
| **ADR** | Courte note qui explique une décision technique et pourquoi on l'a prise. |
| **API** | Porte d'entrée qui permet à un programme de parler à l'application. |
| **Bus factor** | Nombre de personnes qui peuvent disparaître avant que le projet soit bloqué. Ici, on vise au moins 2. |
| **Cas limite** | Situation rare mais possible (une demi-journée, un jour férié, le 31 décembre). |
| **CI/CD (pipeline)** | Chaîne automatique qui vérifie, teste puis déploie chaque modification. |
| **Conteneur** | Boîte qui contient l'application et tout ce dont elle a besoin, pour qu'elle tourne pareil partout. |
| **Critère d'acceptation** | Exemple concret, vérifiable par oui ou non, qui dit quand un besoin est rempli. |
| **DAST** | Test de sécurité qui attaque (ou observe) le site déployé, de l'extérieur. |
| **Dépendance** | Bibliothèque écrite par d'autres, utilisée par notre code. |
| **Dérogation** | Autorisation écrite, limitée dans le temps, de passer outre une règle. |
| **Durcissement** | Réglage d'un serveur pour retirer tout ce qui n'est pas nécessaire et fermer les accès inutiles. |
| **Forge** | Site qui héberge le dépôt Git et gère les relectures (GitHub, GitLab…). |
| **Git** | Logiciel qui garde l'historique de chaque modification du code. |
| **Lint** | Vérificateur automatique qui signale les erreurs et les mauvaises pratiques dans le code. |
| **Migration** | Script numéroté qui modifie la structure de la base de données, et peut être annulé. |
| **OIDC / SSO** | Connexion unique par le compte de l'entreprise, sans mot de passe propre à l'application. |
| **OWASP** | Fondation qui publie les références mondiales en sécurité des applications web (Top 10, ASVS). |
| **Préproduction** | Copie fidèle de la production, avec des données fictives, pour répéter avant de livrer. |
| **Recette (UAT)** | Tests faits par les vrais utilisateurs pour accepter l'outil. |
| **Retour arrière (rollback)** | Revenir à la version précédente quand la nouvelle pose problème. |
| **SAST** | Analyse automatique du code source pour y trouver des failles, sans l'exécuter. |
| **SBOM** | Liste complète des composants d'un logiciel, comme la liste des ingrédients d'un plat. |
| **SCA** | Analyse automatique des dépendances pour repérer celles qui ont des failles connues. |
| **SemVer** | Numérotation des versions MAJEUR.MINEUR.CORRECTIF, qui dit si une mise à jour casse quelque chose. |
| **WCAG** | Règles internationales pour rendre un site utilisable par tous, y compris les personnes handicapées. |

---

## 15. Sources

Toutes consultées le 15 octobre 2026.

**Sécurité des applications**
- OWASP Top 10:2025 (catégories A01 à A10) : https://top10.owasp.org/2025
- OWASP ASVS, version 5.0.0 (mai 2025) : https://owasp.org/www-project-application-security-verification-standard/ et https://github.com/OWASP/ASVS
- ASVS 5.0, niveaux 1 à 3 (niveau 2 recommandé pour la plupart des applications) : https://github.com/OWASP/ASVS/blob/master/5.0/en/0x03-What-is-the-ASVS.md
- Microsoft Entra ID, OpenID Connect : https://learn.microsoft.com/en-us/entra/identity-platform/v2-protocols-oidc
- MSAL pour JavaScript/Node (activité vérifiée) : https://github.com/AzureAD/microsoft-authentication-library-for-js

**Accessibilité**
- WCAG 2.2, recommandation W3C (version du 12 décembre 2024) : https://www.w3.org/TR/WCAG22/
- Critères cités : 1.4.1 Utilisation de la couleur (niveau A) https://www.w3.org/WAI/WCAG22/Understanding/use-of-color.html ; 1.4.10 Redistribution du contenu, 320 px, exception pour les tableaux de données (AA) https://www.w3.org/WAI/WCAG22/Understanding/reflow.html ; 2.5.8 Taille de cible minimale, 24 × 24 px (AA) https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html
- RGAA 4.1.2 et préparation du RGAA 5 (prévu fin 2026) : https://accessibilite.numerique.gouv.fr/
- Tests d'accessibilité avec Playwright et axe : https://playwright.dev/docs/accessibility-testing
- axe-core (version 4.14.0, octobre 2026) : https://github.com/dequelabs/axe-core

**Tests**
- Playwright (version 1.64.1, 14 octobre 2026) : https://playwright.dev/ et https://github.com/microsoft/playwright/releases
- Newman (version 6.2.3, 9 octobre 2026, registre npm) : https://github.com/postmanlabs/newman
- Postman CLI : https://learning.postman.com/docs/postman-cli/postman-cli-overview/
- Grafana k6 (version 2.3.0, septembre 2026) : https://grafana.com/docs/k6/latest/
- ZAP, scan « baseline » : https://www.zaproxy.org/ et https://www.zaproxy.org/docs/docker/baseline-scan/

**Pipeline et chaîne d'approvisionnement**
- `npm audit` : https://docs.npmjs.com/cli/v11/commands/npm-audit
- `npm ci` (installation figée) : https://docs.npmjs.com/cli/v11/commands/npm-ci
- OSV-Scanner (version 2.7.0, octobre 2026) : https://github.com/google/osv-scanner
- Dependabot, mises à jour et délai d'attente (*cooldown*) : https://docs.github.com/en/code-security/dependabot/dependabot-version-updates/about-dependabot-version-updates
- Renovate (plateformes, licence AGPL, `minimumReleaseAge`) : https://docs.renovatebot.com/ et https://docs.renovatebot.com/configuration-options/
- Trivy (version 0.76.0, 14 octobre 2026) et analyse de licences : https://github.com/aquasecurity/trivy et https://trivy.dev/latest/docs/scanner/license/
- Compromission de Trivy, CVE-2026-33634 (avis GHSA-69fq-xp46-6x23) : https://github.com/aquasecurity/trivy/security/advisories/GHSA-69fq-xp46-6x23
- Semgrep (version 1.181.0, licence LGPL-2.1) : https://github.com/semgrep/semgrep
- CodeQL et licence GitHub Code Security : https://docs.github.com/en/get-started/learning-about-github/about-github-advanced-security
- Gitleaks (statut « terminé, correctifs de sécurité seulement ») : https://github.com/gitleaks/gitleaks
- Betterleaks : https://github.com/betterleaks/betterleaks
- TruffleHog : https://github.com/trufflesecurity/trufflehog
- CycloneDX 1.7, norme ECMA-424 : https://cyclonedx.org/specification/overview/
- cyclonedx-npm (version 6.0.1, registre npm) : https://github.com/CycloneDX/cyclonedx-node-npm
- Syft : https://github.com/anchore/syft
- SPDX, norme ISO/IEC 5962:2021 : https://spdx.dev/about/overview/
- ORT (OSS Review Toolkit) : https://oss-review-toolkit.org/ort/
- OpenSSF Scorecard : https://scorecard.dev/

**Exploitation et cycle de vie**
- CIS Benchmarks : https://www.cisecurity.org/cis-benchmarks
- Uptime Kuma (version 2.5.6, octobre 2026) : https://github.com/louislam/uptime-kuma
- Politique de support de Next.js (16 en support actif, 2 ans par version majeure) : https://nextjs.org/support-policy
- Politique de support de PostgreSQL (5 ans par version majeure) : https://www.postgresql.org/support/versioning/

**Gestion de version**
- SemVer 2.0.0 : https://semver.org/lang/fr/
- Keep a Changelog 1.1.0 : https://keepachangelog.com/fr/1.1.0/

**Données personnelles**
- CNIL, données sensibles : https://www.cnil.fr/fr/definition/donnee-sensible
- CNIL, qu'est-ce qu'une donnée de santé : https://www.cnil.fr/fr/quest-ce-ce-quune-donnee-de-sante

**Projet Planastre**
- `CLAUDE.md` et `RAPPORT_comparatif_remplacement_planastre.md` (sections 1, 3-B, 4 et 6), dossier du projet.

---

## 16. Ce qui n'a pas pu être vérifié

- **Règle de sauvegarde 3-2-1** : pratique largement répandue, mais sa recommandation officielle par l'ANSSI n'a été trouvée que dans des sources secondaires, pas sur le site de l'ANSSI.
- **CNIL** : la page « qu'est-ce qu'une donnée de santé » était indisponible (erreur 503) lors de la consultation. La qualification « donnée sensible, article 9 » vient d'extraits de pages CNIL obtenus par recherche. Le traitement du motif « Maladie » reste **à valider par le DPO**.
- **CIS Benchmarks** : les conditions de téléchargement gratuit n'ont pas été lues.
- **Dependabot hors GitHub** (GitLab, Azure DevOps) : non vérifié. Renovate est l'alternative vérifiée pour ces forges.
- **Analyse de licences par Trivy** : son existence est vérifiée, mais pas le moyen exact de faire échouer le pipeline sur une licence interdite.
- **Coffre à secrets, reverse proxy, outil de journalisation** : volontairement non nommés. Ils dépendent de ce que l'IT utilise déjà.
- **Estimations non confrontées à un cas réel** :
  - temps récurrent : exploitation IT de 3 à 4 h par mois, plus maintenance applicative de 2 à 6 h par mois si l'IT la reprend (total de 9 à 17 jours-homme par an). L'exploitation s'ajoute aux 5 à 10 jours par an du rapport, qui ne couvraient que la maintenance applicative ;
  - mise en place initiale par l'IT (3 à 6 jours-homme) ;
  - mise en place du pipeline (3 à 6 jours-homme, peut-être absente de l'estimation du rapport) ;
  - durées du calendrier d'entretien et de la feuille de route ;
  - objectifs de reprise (24 h de perte maximale, 1 jour ouvré pour revenir) ;
  - seuil de charge (2 s pour 95 % des requêtes).

  Tout cela est à confirmer par un devis et après 6 mois d'exploitation.