# Planastre : procédure de mise en production sur le nouveau serveur

*Document de travail, rédigé le 18/12/2026 pour la version v1.54 (commit `405fbcf`, branche `feature/legacy-planning`). Rien dans ce document n'a encore été exécuté sur un serveur de production ni sur l'ancien serveur.*

Chaque point que personne n'a encore confirmé est marqué **À confirmer** dans le texte, puis repris dans la liste de la [section 7](#7-points-à-confirmer).

## Sommaire

- [Résumé pour le chef de projet](#résumé-pour-le-chef-de-projet)
- [Mots utilisés dans ce document](#mots-utilisés-dans-ce-document)
- [Conditions pour décider « go » ou « no-go »](#conditions-pour-décider--go--ou--no-go-)
- [Qui fait quoi](#qui-fait-quoi)
- [Comment lire les étapes](#comment-lire-les-étapes)
- [Rôle du pipeline Azure DevOps](#rôle-du-pipeline-azure-devops)
- [1. Installer et contrôler le serveur](#1-installer-et-contrôler-le-serveur)
- [2. Copier les données](#2-copier-les-données)
- [3. Contrôler les données](#3-contrôler-les-données)
- [4. Basculer](#4-basculer)
- [5. Revenir en arrière](#5-revenir-en-arrière)
- [6. Répétition générale](#6-répétition-générale)
- [7. Points à confirmer](#7-points-à-confirmer)

## Résumé pour le chef de projet

**De quoi s'agit-il ?** Planastre tourne aujourd'hui sur un serveur Windows Server 2016 dont le support s'arrête le **12/01/2027**. Il faut donc déplacer l'application et ses données vers un nouveau serveur Debian (`planastre.groupe-spc.local`, machine `deb13-planastre-prod`) **avant cette date**. Ce nouveau serveur est présenté comme prêt, avec les mêmes logiciels que le site de test. **À confirmer** : personne n'a encore vérifié ce serveur depuis ce poste, et aucun accès n'a été ouvert.

**Comment ça se passe, en 5 temps.**

1. **Préparer le serveur** : installer le code de la version à livrer et vérifier que le serveur a les bons logiciels.
2. **Copier les données** : exporter la base de l'ancien serveur, l'importer sur le nouveau.
3. **Contrôler** : comparer l'ancien et le nouveau (nombre de lignes de chaque table, accents, listes d'astreintes). C'est le contrôle le plus important.
4. **Basculer** : geler les saisies sur l'ancien site, faire la copie finale, faire pointer l'adresse vers le nouveau serveur, vérifier, prévenir les utilisateurs.
5. **Revenir en arrière si besoin** : l'ancien serveur reste intact, de sorte que le retour est possible tant qu'on ne l'a pas éteint.

**Ce que vous aurez à décider.**

- Le **go / no-go** avant la répétition générale, puis avant la bascule ([voir la liste](#conditions-pour-décider--go--ou--no-go-)).
- La **date** de la bascule. Suggestion : la semaine du 4 janvier 2027. **À confirmer**. Cette date est serrée, car il reste du travail (tests automatiques commencés mais incomplets, nettoyage du code et documentation) et la période est celle des congés.
- Le **retour arrière** si un critère de la [section 5](#5-revenir-en-arrière) est atteint.

**Ce qui est normal et ne doit pas être signalé comme une panne.**

| Constat | Pourquoi c'est normal |
|---|---|
| Les plannings s'affichent sans connexion. | Choix voulu. |
| Le formulaire manuel de la page « Calendrier » refuse toutes les dates. | Connu depuis la v1.53 : le calendrier couvre déjà 24 mois, et ce formulaire n'accepte que des dates au-delà. Le calendrier se prolonge tout seul. |
| La table `calendrier` gagne des lignes après la première connexion réussie. | La v1.53 ajoute les jours manquants jusqu'à aujourd'hui + 24 mois. **Compter les lignes avant toute connexion** ([étape 3.1](#31-comparer-le-nombre-de-lignes-de-chaque-table)). |
| La liste de la page « Pbastreintes » est plus courte sur le nouveau site. | Depuis la v1.54, les week-ends, jours fériés et jours de fermeture de la TMA n'y figurent plus. |
| `phpunit` termine avec 36 échecs (`Failures: 36`). | Failles de droits connues de la v1, acceptées le 21/12/2026 (condition 7). |
| Une TMA à laquelle personne n'est affecté apparaît chaque jour ouvré dans « Pbastreintes ». | Comportement voulu et décrit dans le [journal des versions](CHANGELOG.md) (v1.54). |

## Mots utilisés dans ce document

| Mot | Sens |
|---|---|
| **Ancien site / ancien serveur** | Le serveur Windows Server 2016 actuel (l'analyse du 8 décembre 2026 le situe à l'adresse 10.20.1.9). **À confirmer** |
| **Nouveau site / nouveau serveur** | Le serveur Debian `deb13-planastre-prod`, nom `planastre.groupe-spc.local`. |
| **Site de test** | `https://planastre-dev.groupe-spc.local`, hébergé sur le poste de développement. Il sert de référence pour la configuration. |
| **Base de données** | Là où sont rangées les informations (utilisateurs, absences, TMA...). Elle s'appelle `planastre` sur l'ancien serveur et `planastre_db` sur le site de test. |
| **Table** | Un « tableau » de la base. Planastre en utilise 10 : `absences`, `affectations`, `attributions`, `calendrier`, `fermetures`, `pages`, `responsables`, `roles`, `tma`, `users`. |
| **Export / import** | Export : copier la base dans un fichier `.sql`. Import : recopier ce fichier dans la base du nouveau serveur. |
| **Jeu de caractères** (*charset*) | La façon dont les lettres accentuées sont codées. Si c'est mal fait, « Congés » devient « CongÃ©s ». La base utilise `latin1`, l'application parle à la base en `utf8` : cette combinaison fonctionne aujourd'hui, il ne faut pas la changer. |
| **Casse des noms de tables** | Windows ignore la différence entre `Absences` et `absences`, Linux la fait. Le code déployé écrit tous les noms de tables en minuscules : les tables importées doivent donc être en minuscules. |
| **TMA** | Équipe de support d'un client ou d'une application. |
| **Astreinte** | Permanence : personne disponible chaque jour pour une TMA. Les pages « Astreintes » et « Pbastreintes » la calculent. |
| **Pbastreintes** | Page qui liste les demi-journées où une TMA n'a personne de disponible dans les 90 prochains jours. |
| **Gel des saisies** | Interdire toute saisie sur l'ancien site pendant la copie finale, pour que rien ne soit perdu. |
| **Bascule** | Moment où les utilisateurs passent de l'ancien au nouveau site. |
| **Retour arrière** | Revenir à l'ancien site si la bascule échoue. |
| **Pipeline** | Suite d'étapes enchaînées automatiquement (ici avec Azure DevOps), avec des points d'approbation par une personne. |
| **CRLF / LF** | Deux façons de marquer la fin d'une ligne dans un fichier. Les fichiers PHP du site sont en CRLF, les fichiers CSS et JavaScript en LF. |

## Conditions pour décider « go » ou « no-go »

Ces conditions ont été posées par le commanditaire : **aucun déploiement en production tant qu'elles ne sont pas toutes remplies**. Aujourd'hui (18/12/2026) elles ne le sont pas.

| # | Condition | État au 18/12/2026 | Qui valide |
|---|---|---|---|
| 1 | Tout le code est couvert par des tests écrits en TDD (test d'abord, code ensuite). | **Non remplie** : 130 tests au 21/12/2026 (connexion, droits d'accès, saisie d'absence, planning, astreintes), couverture de 61 % des fichiers ouverts. Restent les écrans d'administration, le calcul des jours fériés et le JavaScript. | Développeur, puis chef de projet |
| 2 | Le code est propre et commenté (code inutilisé retiré, commentaires complétés). | **Non remplie** : travaux à faire. | Développeur, puis chef de projet |
| 3 | La documentation est faite et claire pour un programmeur et pour un non-programmeur (guide du programmeur, guide utilisateur à jour, ce document). | **Non remplie** : ce document est une première version, avec des points à confirmer. | Chef de projet |
| 4 | La répétition générale ([section 6](#6-répétition-générale)) a été faite avec un export récent, et ses écarts sont résolus. | **Non remplie** | Administrateur, chef de projet |
| 5 | Les points « **À confirmer** » de la [section 7](#7-points-à-confirmer) sont tranchés. | **Non remplie** | Chef de projet |
| 6 | La date de bascule est fixée, avant le 12/01/2027, et les utilisateurs sont prévenus. | **Non remplie** | Chef de projet |
| 7 | Le serveur refuse les actions interdites : les tests de `tests/pages/DroitsTest.php` réussissent tous. | **Levée le 21/12/2026** : le 18/12/2026, ces tests ont montré que des actions réservées (créer un compte, changer un mot de passe, valider une absence) sont acceptées même sans connexion. Décision du 21/12/2026 : ces failles ne seront pas corrigées dans cette version, une v2 est prévue, et **la v1 peut aller en production avec ces failles connues**. Les 36 échecs de `phpunit` sont donc attendus ; un autre échec, ou un nombre différent, bloque la mise en production. | Chef de projet |

Le commit à livrer doit aussi être **figé** : on note son numéro et on ne déploie que lui. À ce jour, le commit de référence est `405fbcf` (v1.54). Le commit suivant, `0d8b8b0`, n'ajoute que les tests et la documentation : le code de l'application est le même. La référence changera si du nettoyage de code est ajouté.

## Qui fait quoi

Les noms de personnes sont **À confirmer**. Quatre rôles sont utilisés dans les étapes.

| Rôle | Mission | Personne |
|---|---|---|
| **Administrateur** | Prépare le serveur, lance les exports et imports, fait les contrôles techniques. | **À confirmer** |
| **Développeur** | Fournit le code et corrige en cas d'anomalie. | **À confirmer** |
| **Chef de projet** | Décide (go / no-go, date, retour arrière) et prévient les utilisateurs. | **À confirmer** |
| **Testeur** | Un utilisateur de chaque profil (administrateur, utilisateur, visiteur) qui vérifie les écrans. | **À confirmer** |

Qui décide d'un retour arrière en cas d'urgence (nuit, week-end) est aussi **À confirmer**.

## Comment lire les étapes

Chaque étape indique : **Qui**, **Commande** (ou action), **Résultat attendu**, **Si différent**.

- Les commandes sont à lancer dans un terminal sur la machine indiquée. `$` marque une commande. Le reste est ce que l'on doit voir.
- **Aucun mot de passe n'est écrit dans ce document ni ne doit l'être dans un fichier du dépôt.** Les commandes demandent le mot de passe au clavier (option `-p` sans valeur) ou le lisent dans un fichier protégé.
- **État des commandes** : aucune commande n'a été lancée sur le nouveau ni sur l'ancien serveur. Deux vérifications ont été faites, en lecture seule sur le site de test : la conversion en CRLF ([étape 1.5](#15-installer-le-code)) et le principe de comparaison des fichiers déployés avec le commit ([étape 1.6](#16-contrôler-le-code-installé) : les 20 fichiers PHP du site de test sont identiques au commit `405fbcf`). Les requêtes SQL de la section 3 et le principe d'export et d'import en `latin1` ont été essayés sur une petite base MariaDB temporaire, avec des données inventées. Les autres commandes sont **non testées** ; la répétition générale sert à les tester.
- Les durées sont laissées vides : elles seront mesurées pendant la répétition ([section 6](#6-répétition-générale)).
- `<ANCIEN>` et `<NOUVEAU>` désignent les deux serveurs. Les valeurs réelles sont **À confirmer**.

## Rôle du pipeline Azure DevOps

Décision du commanditaire : la migration sera faite au moment voulu avec un pipeline Azure DevOps. **Il n'existe pas encore** et ses détails ne sont pas décidés. Ce document ne contient ni fichier de pipeline ni nom inventé. Il décrit ce que le pipeline devra faire et ce qui restera manuel.

| Étape | Qui | Automatique ou manuel |
|---|---|---|
| Récupérer le commit à livrer et préparer le paquet (conversion CRLF des fichiers PHP, LF pour CSS et JS, **sans** `cle.txt`) | Pipeline | Automatique |
| Approbation du go / no-go | Chef de projet | **Manuel** (point d'approbation du pipeline) |
| Sauvegarde des fichiers et de la base sur le nouveau serveur avant tout changement | Pipeline | Automatique |
| Copie des fichiers, droits, `php -l`, comparaison avec le commit | Pipeline | Automatique |
| Export de l'ancienne base et import dans la nouvelle | Pipeline ou administrateur | **À confirmer** : le pipeline peut-il atteindre l'ancien serveur ? Sinon manuel |
| Comparaisons de comptages et d'empreintes ([section 3](#3-contrôler-les-données)) | Pipeline | Automatique si le point précédent est possible. **Un écart arrête le pipeline.** |
| Contrôle des accents et des listes d'astreintes | Administrateur et testeur | **Manuel** (jugement humain) |
| Gel des saisies sur l'ancien site | Administrateur | **Manuel** |
| Changement d'adresse (DNS) | Service informatique | **Manuel** (**À confirmer** : qui et comment) |
| Annonce aux utilisateurs | Chef de projet | **Manuel** |
| Décision de retour arrière | Chef de projet | **Manuel** |

À confirmer pour le pipeline : l'agent d'exécution (sur site ou hébergé par Microsoft), la connexion de service vers le nouveau serveur (et vers l'ancien), l'endroit où sont stockés les secrets (mot de passe de la base, accès aux serveurs), l'emplacement du dépôt de code lu par le pipeline, et l'endroit où est conservé l'export (il contient les noms et les absences des personnes : **données personnelles**, à protéger et à supprimer ensuite).

Règle à respecter dans le pipeline : le mot de passe de la base ne doit pas apparaître dans les journaux d'exécution.

---

## 1. Installer et contrôler le serveur

Référence : le site de test, relevé le 18/12/2026 (fichiers, versions de logiciels, modules). Le serveur de production doit être **comparé** à cette référence, pas supposé identique.

### 1.1 Vérifier les logiciels

- **Qui** : administrateur.
- **Commande** (sur `<NOUVEAU>`) :

```bash
$ php -v | head -1
$ mariadb --version
$ apache2ctl -v | head -1          # ou : /usr/sbin/apache2 -v
$ php -m | grep -i -E "pdo_mysql|mbstring|iconv|calendar"
$ timedatectl | grep "Time zone"
```

- **Résultat attendu** (valeurs du site de test) :
  - PHP 8.4 (le test affiche 8.4.29) ;
  - MariaDB 11.8 (le test affiche 11.8.9) ;
  - Apache 2.4 ;
  - modules PHP `pdo_mysql`, `mbstring`, `iconv`, `calendar` présents ;
  - fuseau horaire `Europe/Paris`.
- **Si différent** : ne pas continuer. Noter l'écart, prévenir le développeur. Une autre version majeure de PHP ou de MariaDB demande un nouveau test complet. Le fuseau horaire compte : l'application et la base calculent « aujourd'hui » pour les listes d'astreintes.

Le site de test utilise PHP-FPM derrière Apache (`proxy_fcgi`), avec les modules Apache `rewrite`, `ssl`, `headers`, `http2`. Le fichier de configuration `/etc/apache2/conf-enabled/planastre-fichiers-prives.conf` existe sur le site de test. Son contenu n'a pas été lu ici : l'administrateur doit le consulter et reprendre la même protection sur le nouveau serveur (elle sert à empêcher l'accès web aux fichiers qui ne doivent pas être publics). **À confirmer**

### 1.2 Préparer le dossier de configuration et la base

- **Qui** : administrateur.
- **Principe** : l'application lit le mot de passe de la base dans le fichier `/etc/planastre/db-password`, **hors du dossier web**. Ce fichier ne doit contenir **que** le mot de passe, **sans retour à la ligne final** : le code lit le fichier tel quel, sans retirer de caractère superflu.
- **Droits constatés sur le site de test** : dossier `/etc/planastre` en `750`, propriétaire `root`, groupe `www-data` ; fichier `db-password` en `640`, propriétaire `root`, groupe `www-data`.
- **Commande** (non testée) : le mot de passe est généré par la machine et n'est jamais affiché.

```bash
$ sudo install -d -m 750 -o root -g www-data /etc/planastre
$ sudo bash -c 'umask 077
  PW=$(openssl rand -base64 15 | tr -d "\n")
  printf "%s" "$PW" > /etc/planastre/db-password
  mariadb -e "CREATE DATABASE IF NOT EXISTS planastre_db CHARACTER SET latin1 COLLATE latin1_swedish_ci"
  printf "CREATE USER IF NOT EXISTS planastre_user@localhost IDENTIFIED BY '\''%s'\''; GRANT SELECT,INSERT,UPDATE,DELETE ON planastre_db.* TO planastre_user@localhost;\n" "$PW" | mariadb'
$ sudo chown root:www-data /etc/planastre/db-password
$ sudo chmod 640 /etc/planastre/db-password
$ stat -c '%a %U:%G %s octets' /etc/planastre/db-password
```

- **Résultat attendu** : `640 root:www-data 20 octets` (20 octets avec cette commande ; le chiffre exact importe peu, mais il ne doit pas y avoir de saut de ligne final).
- **Si différent** : si le fichier contient un saut de ligne, la connexion à la base échoue (erreur 500). Recréer le fichier avec `printf "%s"`, jamais `echo`.
- **À confirmer** :
  - Le nom de la base (`planastre_db`) et du compte (`planastre_user`) : repris du site de test. L'application les a écrits en dur dans `objet.class.php`, donc ils doivent rester identiques.
  - Les droits minimaux de ce compte : `SELECT, INSERT, UPDATE, DELETE` sont proposés ici. Les droits réels du site de test n'ont pas été relus. La suppression d'une TMA est faite en une seule opération (transaction) : si une page échoue pour droit manquant, l'erreur apparaît à la répétition.
  - Le jeu de caractères par défaut de la base (`latin1` proposé : les tables importées le définissent elles-mêmes).

### 1.3 Créer le dossier du site et le journal

- **Qui** : administrateur.
- **Référence du site de test** : dossier `/var/www/planastre`, droits `750`, propriétaire `www-data`, groupe `www-data`. Fichiers en `640`, propriétaire de la personne qui déploie (sur le test : `planastreadmin`), groupe `www-data`. Les fichiers ne sont donc **pas modifiables** par le serveur web. Journal d'erreurs : `/var/log/apache2/planastre/error.log`.
- **Chemin sur le nouveau serveur** : **À confirmer** (proposition : le même que sur le test).
- **Commande** (non testée) :

```bash
$ sudo install -d -m 750 -o www-data -g www-data /var/www/planastre
```

- **Résultat attendu** : le dossier existe, vide.
- **Si différent** : corriger les droits avant de copier quoi que ce soit.

### 1.4 Certificat HTTPS et adresse

- **Qui** : administrateur, service informatique.
- Le site de test est servi en HTTPS (module `ssl` actif). Pour `planastre.groupe-spc.local`, il faut un certificat valide pour ce nom, installé dans le virtual host Apache. **À confirmer** : qui fournit le certificat, quelle autorité, et si le nom `planastre.groupe-spc.local` existe déjà dans le DNS de l'entreprise (sur le poste de développement, il pointe vers `deb13-planastre-prod` via le fichier `/etc/hosts`, ce qui ne vaut que pour ce poste).
- **Résultat attendu** : un navigateur ouvre `https://planastre.groupe-spc.local/` sans alerte de certificat.
- **Si différent** : ne pas basculer avec une alerte de sécurité : les utilisateurs prendraient l'habitude de l'ignorer.

### 1.5 Installer le code

- **Qui** : pipeline (voir plus haut) ou administrateur.
- **Quel code** : le contenu du dossier `planastre_legacy/` du dépôt, au commit figé (aujourd'hui `405fbcf`, v1.54). Le dépôt contient 20 fichiers `.php` à la racine de ce dossier, plus `css/`, `js/`, `img/`, `assets/`, `components/` et quelques fichiers statiques.
- **À ne pas copier** :
  - `cle.txt` : ancien fichier de connexion chiffré, inutile. Il n'est pas dans le dépôt : il n'existe que sur le site de test. Un déploiement fait depuis le dépôt ne le copie donc pas, mais **vérifier à l'étape 1.6**.
  - `connexion.php` : il est dans le dépôt, contient d'anciennes informations de connexion, et aucune page ne l'appelle (recherche dans le code, 18/12/2026). Proposition : ne pas le copier. **À confirmer** par le développeur.
  - les anciens dossiers de sauvegarde et fichiers `.sql`.
- **Règles de format** :
  - fichiers `.php` : fins de ligne **CRLF** (c'est ce que le site de test contient) ;
  - fichiers `.css` et `.js` : **LF** ;
  - `version.php` : pas de saut de ligne après le dernier `?>`.
- **Commande de conversion** (vérifiée sur le poste de développement : le résultat est identique octet pour octet aux fichiers `version.php`, `index.php`, `objet.class.php` et `Pbastreintes.php` du site de test) :

```bash
$ perl -pe 's/\r?\n/\r\n/' source.php > destination.php
```

- **Sauvegarde préalable** : avant d'écraser quoi que ce soit sur un serveur qui contient déjà des fichiers, copier le dossier existant en conservant propriétaire et droits :

```bash
$ sudo cp -a /var/www/planastre /var/www/planastre-sauvegarde-AAAAMMJJ-HHMM
```

- **Droits** : conserver propriétaire et droits des fichiers existants. Pour un **nouveau fichier** : mode `640`, groupe `www-data`.
- **Résultat attendu** : tous les fichiers sont en place avec les bons droits.
- **Si différent** : refaire la copie. Ne rien « arranger » à la main sur le serveur : tout écart doit être reproductible par le pipeline.

### 1.6 Contrôler le code installé

- **Qui** : administrateur (ou pipeline).
- **Commande** (non testée sur le nouveau serveur, la comparaison avec le commit a été testée sur le site de test) :

```bash
# a) la syntaxe de chaque fichier PHP
$ for f in /var/www/planastre/*.php; do php -l "$f" || echo "ERREUR $f"; done

# b) cle.txt absent
$ ls /var/www/planastre/cle.txt 2>&1

# c) comparaison au commit (à lancer là où se trouve le dépôt ; les fins de ligne sont ignorées)
$ cd <dépôt>
$ for f in $(git ls-tree --name-only 405fbcf planastre_legacy/ | grep '\.php$'); do
    diff -q <(git show 405fbcf:"$f") <(tr -d '\r' < /var/www/planastre/$(basename "$f")) >/dev/null || echo "DIFFÉRENT $f"
  done
```

- **Résultat attendu** : a) `No syntax errors detected` pour chaque fichier ; b) `No such file or directory` (le fichier n'existe pas) ; c) aucune ligne `DIFFÉRENT`.
- **Si différent** : une erreur de syntaxe ou un fichier différent = arrêt. Refaire l'étape 1.5 depuis le commit.
- Pour comparer aussi les fichiers `css/` et `js/` : `cmp` direct avec le fichier du commit (ils sont en LF, aucun traitement).

### 1.7 Contrôle de démarrage

- **Qui** : administrateur.
- **Commande** (non testée) :

```bash
$ curl -s -o /dev/null -w '%{http_code}\n' https://planastre.groupe-spc.local/index.php
$ sudo tail -n 20 /var/log/apache2/planastre/error.log
```

- **Résultat attendu** : `200`. Aucune ligne d'erreur PHP récente dans le journal. À ce stade la base est vide : une erreur de table inconnue est normale avant l'[étape 2](#2-copier-les-données).
- **Si différent** : `500` avec la base importée = voir le journal ; la cause fréquente est le mot de passe (fichier absent, droits, retour à la ligne) ou un nom de table en majuscules.

---

## 2. Copier les données

La base de l'ancien serveur s'appelle `planastre` ; celle du nouveau s'appelle `planastre_db`. Elle contient 10 tables. Lors de la restauration sur le site de test, toutes étaient en InnoDB, en `latin1_swedish_ci`, et `absences` contenait 17 264 lignes.

**À confirmer : où sont les données de production aujourd'hui.** Deux cas possibles :

- **Cas A** : les données de production sont encore sur le serveur Windows. Il faut faire l'export / import ci-dessous le jour de la bascule.
- **Cas B** : elles ont déjà été copiées sur le nouveau serveur. Dans ce cas, cette copie est déjà périmée dès que quelqu'un saisit une absence sur l'ancien site, et il faut quand même refaire un export final au moment de la bascule.

La suite décrit le cas A (le plus sûr). La version de MySQL de l'ancien serveur (le readme indique 5.7.14) et son jeu de caractères réel sont **À confirmer** par la commande de l'étape 2.1.

### 2.1 Relever l'état de l'ancienne base

- **Qui** : administrateur.
- **Commande** (sur `<ANCIEN>`, non testée ; le mot de passe est demandé au clavier) :

```bash
$ mysql -u <compte> -p -e "SELECT VERSION(); SHOW VARIABLES LIKE 'character_set_%'; SHOW VARIABLES LIKE 'lower_case_table_names'; SELECT TABLE_NAME, ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA='planastre' ORDER BY TABLE_NAME;"
```

- **Résultat attendu** : 10 tables en InnoDB, collation `latin1_swedish_ci`, `lower_case_table_names` = 1 (valeur indiquée dans le readme).
- **Si différent** : noter l'écart (une table en `utf8` ou une table manquante change les étapes suivantes) et informer le développeur avant de continuer.

### 2.2 Exporter l'ancienne base

- **Qui** : administrateur.
- **Avant** : les saisies sont gelées ([étape 4.2](#42-geler-les-saisies-sur-lancien-site)) pour l'export final. Pour une répétition, ce gel n'est pas nécessaire (voir [section 6](#6-répétition-générale)).
- **Commande** (sur `<ANCIEN>`, non testée) :

```bash
$ mysqldump -u <compte> -p --single-transaction --default-character-set=latin1 planastre > planastre-AAAAMMJJ-HHMM.sql
$ sha256sum planastre-AAAAMMJJ-HHMM.sql
```

Sous Windows, si `sha256sum` n'existe pas : `certutil -hashfile planastre-AAAAMMJJ-HHMM.sql SHA256`.

- **Pourquoi `latin1`** : les tables sont en `latin1` ; l'exporter dans ce même codage évite toute conversion intermédiaire. Pour la première restauration sur le site de test, l'export a été fait avec phpMyAdmin : cette méthode convient aussi, à condition de passer les contrôles d'accents de l'[étape 3.2](#32-contrôler-les-accents).
- **Résultat attendu** : un fichier `.sql` de plusieurs mégaoctets, contenant 10 `CREATE TABLE`, et une empreinte `sha256` notée.
- **Si différent** : un fichier vide ou une erreur = ne pas continuer.
- **Précaution** : ce fichier contient des données personnelles. Le copier uniquement vers le nouveau serveur par un canal sûr (**À confirmer** : pipeline, partage interne ou autre), puis le supprimer après la validation finale. Ne jamais l'ajouter au dépôt de code.

### 2.3 Copier le fichier et vérifier qu'il est intact

- **Qui** : administrateur (ou pipeline).
- **Commande** (sur `<NOUVEAU>`) :

```bash
$ sha256sum planastre-AAAAMMJJ-HHMM.sql
```

- **Résultat attendu** : la même empreinte qu'à l'étape 2.2.
- **Si différent** : refaire la copie du fichier.

### 2.4 Importer dans la nouvelle base

- **Qui** : administrateur.
- **Avant** : si la base `planastre_db` contient déjà des tables (répétition précédente), la vider **sur le serveur de répétition uniquement**. Sur la production, sauvegarder d'abord :

```bash
$ sudo mariadb-dump --single-transaction planastre_db > planastre_db-avant-import-AAAAMMJJ-HHMM.sql
```

- **Commande d'import** (non testée) :

```bash
$ sudo mariadb --default-character-set=latin1 planastre_db < planastre-AAAAMMJJ-HHMM.sql
$ sudo mariadb planastre_db -e "SHOW TABLES;"
```

- **Résultat attendu** : aucune erreur ; 10 tables, **toutes en minuscules** : `absences`, `affectations`, `attributions`, `calendrier`, `fermetures`, `pages`, `responsables`, `roles`, `tma`, `users`.
- **Si différent** :
  - un nom en majuscules (par exemple `Absences`) : renommer la table (`RENAME TABLE Absences TO absences;`) et signaler au développeur. L'ancien serveur Windows enregistre les noms en minuscules (`lower_case_table_names=1`), donc ce cas n'est pas attendu ;
  - une erreur d'import sur une date ou une clé étrangère : la noter telle quelle, arrêter, ne pas relancer l'import par-dessus une base à moitié remplie sans la vider ;
  - une 11e table ou une table manquante : comparer avec l'étape 2.1.
- Remarque : les colonnes sont celles décrites dans les scripts du dépôt (par exemple `absences` : `NOM`, `DATE_ABS`, `TYPE_ABS`, `VALID_ABS`, `SAISI_PAR`, `MATIN`, `APRES_MIDI`, `COMMENTAIRE`). Si la base réelle en a d'autres, l'étape 3.3 le fait apparaître.

### 2.5 Ne pas toucher à l'application avant les contrôles

- **Qui** : tout le monde.
- **Règle** : **ne pas se connecter** à l'application avant d'avoir terminé l'[étape 3.1](#31-comparer-le-nombre-de-lignes-de-chaque-table) : la première connexion réussie ajoute des jours à la table `calendrier`.

---

## 3. Contrôler les données

Le but est de prouver que la copie est **identique** à l'original. Le chef de projet doit recevoir le tableau rempli de la [section 6](#6-répétition-générale) pour décider.

Les requêtes ci-dessous ont été exécutées sans erreur sur une petite base MariaDB 11.8 temporaire et sur sa copie exportée puis importée en `latin1` : les résultats étaient identiques, accents compris. Elles n'ont **pas** été essayées sur l'ancien MySQL ni avec les données réelles : la répétition le fera.

Les mêmes fichiers de requêtes sont à lancer sur l'ancien et sur le nouveau serveur, avec les résultats enregistrés dans des fichiers pour les comparer avec `diff` ou à l'œil.

### 3.1 Comparer le nombre de lignes de chaque table

- **Qui** : administrateur.
- **Quand** : après l'import, **avant toute connexion à l'application**.
- **Fichier `comptages.sql`** (à créer sur chaque serveur, hors du dossier web et hors du dépôt) :

```sql
SELECT 'absences' AS table_name, COUNT(*) AS nb FROM absences
UNION ALL SELECT 'affectations', COUNT(*) FROM affectations
UNION ALL SELECT 'attributions', COUNT(*) FROM attributions
UNION ALL SELECT 'calendrier', COUNT(*) FROM calendrier
UNION ALL SELECT 'fermetures', COUNT(*) FROM fermetures
UNION ALL SELECT 'pages', COUNT(*) FROM pages
UNION ALL SELECT 'responsables', COUNT(*) FROM responsables
UNION ALL SELECT 'roles', COUNT(*) FROM roles
UNION ALL SELECT 'tma', COUNT(*) FROM tma
UNION ALL SELECT 'users', COUNT(*) FROM users;
```

- **Commande** :

```bash
# ancien serveur
$ mysql -u <compte> -p planastre < comptages.sql > comptages-ancien.txt
# nouveau serveur
$ sudo mariadb planastre_db < comptages.sql > comptages-nouveau.txt
$ diff comptages-ancien.txt comptages-nouveau.txt && echo "IDENTIQUE"
```

- **Résultat attendu** : `IDENTIQUE`, soit 10 lignes égales deux à deux. La table `absences` du site de test comptait 17 264 lignes lors de la première restauration (ce chiffre date de décembre et n'est qu'un ordre de grandeur).
- **Si différent** : **no-go**. Ne pas corriger à la main. Si l'écart vient de saisies faites sur l'ancien site après l'export, refaire l'export (c'est la raison du gel). Sinon, recommencer l'import et en chercher la cause.
- **Remarque** : lors d'une répétition sans gel, l'ancien site continue de recevoir des saisies. Les comptages de l'ancien site doivent alors être pris **juste après l'export**, et un écart faible sur `absences` s'explique.
- Les comptages de `calendrier` seront **différents après la première connexion** (voir [étape 3.6](#36-vérifier-la-prolongation-du-calendrier)).

### 3.2 Contrôler les accents

- **Qui** : administrateur, puis testeur à l'écran.
- **Commande** (ancien et nouveau serveurs) :

```sql
SELECT TYPE_ABS, HEX(TYPE_ABS) AS octets, COUNT(*) AS nb
FROM absences GROUP BY TYPE_ABS ORDER BY TYPE_ABS;
```

- **Résultat attendu** : la liste est **identique** sur les deux serveurs, octets compris. Le type « Congés » apparaît avec la même suite d'octets des deux côtés (`436F6E67E973` si la table est en `latin1`).
- **Signe d'accents cassés** : des valeurs comme `CongÃ©s`, `Cong?s` ou `Congés` en double (une version correcte, une version abîmée), ou les octets `C3A9` à la place de `E9` dans « Congés ».
- **Si différent** : **no-go**. Cause probable : jeu de caractères de l'export ou de l'import (`--default-character-set`). Recommencer l'import avec l'autre réglage de l'[étape 2](#2-copier-les-données) sur une base vide. Le script de 2021 (`Maj_BDD.sql`) corrige déjà d'anciennes valeurs abîmées en `Conges` : si elles existent, elles existent des deux côtés, ce n'est pas une erreur de copie.
- **À l'écran** : le testeur ouvre la page « Absences » et le planning d'accueil, et vérifie que « Congés », « Mission Interne », « Mission Externe » et les noms de personnes accentués s'affichent correctement, comme sur l'ancien site.

### 3.3 Contrôler la structure des tables

- **Qui** : administrateur.
- **Commande** (ancien et nouveau) :

```sql
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
ORDER BY TABLE_NAME, ORDINAL_POSITION;
```

```bash
$ diff structure-ancien.txt structure-nouveau.txt
```

- **Résultat attendu** : aucune différence. Seul un petit écart d'affichage du type (par exemple `tinyint(1)` écrit autrement) est acceptable, à condition que le développeur le valide.
- **Si différent** : une colonne présente sur l'ancien et absente du nouveau est un **no-go** : l'import est incomplet ou le code ne la connaît pas.

### 3.4 Comparer le contenu (empreintes)

Le nombre de lignes ne prouve pas que le contenu est le même. Une empreinte par table (calcul qui change si une seule lettre change) le prouve.

- **Qui** : administrateur.
- **Fichier `empreintes.sql`** (identique sur les deux serveurs) :

```sql
SET SESSION group_concat_max_len = 1073741824;

SELECT 'absences', YEAR(DATE_ABS) AS annee, COUNT(*),
  MD5(GROUP_CONCAT(CONCAT_WS('|',NOM,DATE_ABS,TYPE_ABS,VALID_ABS,SAISI_PAR,MATIN,APRES_MIDI,COMMENTAIRE)
      ORDER BY NOM, DATE_ABS SEPARATOR '#'))
FROM absences GROUP BY YEAR(DATE_ABS) ORDER BY annee;

SELECT 'affectations', COUNT(*), MD5(GROUP_CONCAT(CONCAT_WS('|',NOM,TMA,NIVEAU) ORDER BY NOM,TMA SEPARATOR '#')) FROM affectations;
SELECT 'attributions', COUNT(*), MD5(GROUP_CONCAT(CONCAT_WS('|',NOM,TMA,JOUR,DEMIJOUR,COMMENTAIRE) ORDER BY NOM,TMA,JOUR,DEMIJOUR SEPARATOR '#')) FROM attributions;
SELECT 'calendrier', COUNT(*), MD5(GROUP_CONCAT(CONCAT_WS('|',JOUR,FERIE) ORDER BY JOUR SEPARATOR '#')) FROM calendrier;
SELECT 'fermetures', COUNT(*), MD5(GROUP_CONCAT(CONCAT_WS('|',TMA,DATE_FERM) ORDER BY TMA,DATE_FERM SEPARATOR '#')) FROM fermetures;
SELECT 'pages', COUNT(*), MD5(GROUP_CONCAT(CONCAT_WS('|',PAGE,URL,IMAGE,ORDRE,SUPPRIMER,AJOUTER,MODIFIER,FILTRER,SELECTIONNER,VISIBLE,TOUS) ORDER BY PAGE SEPARATOR '#')) FROM pages;
SELECT 'responsables', COUNT(*), MD5(GROUP_CONCAT(CONCAT_WS('|',NOM,TMA) ORDER BY NOM,TMA SEPARATOR '#')) FROM responsables;
SELECT 'roles', COUNT(*), MD5(GROUP_CONCAT(CONCAT_WS('|',ROLE,NIVEAU) ORDER BY ROLE SEPARATOR '#')) FROM roles;
SELECT 'tma', COUNT(*), MD5(GROUP_CONCAT(CONCAT_WS('|',TMA,LOGICIEL,VERSION) ORDER BY TMA,LOGICIEL SEPARATOR '#')) FROM tma;
SELECT 'users', COUNT(*), MD5(GROUP_CONCAT(CONCAT_WS('|',NOM,ROLE,MDP) ORDER BY NOM SEPARATOR '#')) FROM users;
```

- **Commande** : comme à l'étape 3.1, avec `--default-character-set=utf8mb4` des deux côtés (même réglage, pour que le texte soit comparé dans le même codage), puis `diff`. Pour la table `users`, l'empreinte est affichée, pas le contenu : aucun mot de passe (même chiffré) n'apparaît.
- **Résultat attendu** : `diff` sans différence, **sauf** la ligne `calendrier` si quelqu'un s'est déjà connecté.
- **Si différent** : repérer la ligne : pour `absences`, la colonne `annee` limite la recherche à une année. Comparer ensuite les lignes de cette année. Si l'avertissement `Row ... was cut by GROUP_CONCAT()` apparaît (`SHOW WARNINGS`), la limite de taille a été atteinte : le résultat n'est pas valable, scinder le calcul par mois.
- **Limites** : si la collation (ordre de tri) diffère entre les deux bases, l'ordre des noms accentués peut différer et créer un écart sans perte réelle ; le dire au développeur avant de conclure.

### 3.5 Comparer les résultats d'astreinte, ancien contre nouveau

L'application calcule deux choses, dont les résultats doivent être comparés **le même jour**, car elles dépendent de la date du jour (les 90 prochains jours) :

- la page **Astreintes** : pour chaque TMA et chaque jour ouvré (lundi au vendredi), la liste ordonnée des personnes disponibles, sous la forme `NOM-niveau` ;
- la page **Pbastreintes** : les demi-journées où une TMA n'a personne de disponible.

**Ce qui doit être identique entre l'ancien et le nouveau site**

| Élément | Attendu |
|---|---|
| Contenu des tables (3.1 et 3.4) | Identique |
| Page Astreintes : personnes disponibles et ordre (niveau) par TMA et par jour ouvré | Identiques. La présentation a changé depuis la v1.51 (une ligne par TMA, une colonne par jour, choix de période), pas le calcul des personnes. **À vérifier à la répétition** : le code de l'ancienne page n'a pas été relu ligne à ligne pour ce document. |
| Planning d'accueil et d'absences | Mêmes absences aux mêmes dates, mêmes types (« Congés »...) |

**Ce qui est une différence légitime**

| Différence | Cause | Version |
|---|---|---|
| La liste de **Pbastreintes** est plus courte sur le nouveau site. Les lignes en moins sont uniquement : des samedis et dimanches, des jours fériés (colonne `FERIE` de `calendrier` à 1), des jours de fermeture de la TMA (table `fermetures`). | Ces jours ne sont plus signalés. | v1.54 |
| Présentation et choix de période des pages de planning | Nouveau format. | v1.51 |
| `calendrier` plus long après la première connexion | Prolongation automatique. | v1.53 |

**Règle de comparaison de Pbastreintes.** Toute ligne de la liste **nouvelle** doit exister dans l'**ancienne**. Toute ligne de l'**ancienne** qui manque dans la nouvelle doit être un week-end, un jour férié ou un jour de fermeture de la TMA. Toute autre différence est une anomalie.

- **Qui** : administrateur, avec le développeur pour les écarts.
- **Commande** : afficher la page « Pbastreintes » sur l'ancien site et sur le nouveau **le même jour**, copier les lignes (TMA, jour, demi-journée) dans deux fichiers et comparer. Pour aider à classer les lignes en moins, cette requête restitue la règle de l'**ancien** site sur la base du nouveau serveur, avec trois colonnes qui expliquent chaque ligne. C'est l'ancienne requête du package de 2021, avec les noms de tables en minuscules :

```sql
SELECT CalendTMA.TMA, CalendTMA.jour AS JOUR, CalendTMA.DemiJour,
  COUNT(affectations.nom)
    - SUM(CASE WHEN (CalendTMA.DemiJour='AM' AND absences.matin=1)
                 OR (CalendTMA.DemiJour='PM' AND absences.apres_midi=1) THEN 1 ELSE 0 END) AS NbPers,
  DAYOFWEEK(CalendTMA.jour) IN (1,7) AS week_end,
  MAX(CalendTMA.ferie) AS ferie,
  MAX(fermetures.date_ferm IS NOT NULL) AS ferme
FROM
  (SELECT TMA, ferie, jour, DemiJour
   FROM (tma CROSS JOIN
     (SELECT jour, 'AM' AS DemiJour, ferie FROM calendrier WHERE jour >= CURDATE() AND jour <= ADDDATE(CURDATE(),90)
      UNION
      SELECT jour, 'PM' AS DemiJour, ferie FROM calendrier WHERE jour >= CURDATE() AND jour <= ADDDATE(CURDATE(),90))
     AS CalDemiJour)
  ) AS CalendTMA
LEFT OUTER JOIN fermetures ON fermetures.TMA = CalendTMA.TMA AND fermetures.date_ferm = CalendTMA.jour
LEFT OUTER JOIN affectations ON affectations.TMA = CalendTMA.TMA
LEFT OUTER JOIN absences ON absences.nom = affectations.nom AND absences.date_abs = CalendTMA.jour
GROUP BY JOUR, DemiJour, TMA
HAVING NbPers = 0
ORDER BY JOUR, DemiJour;
```

  Dans le résultat, les lignes où `week_end`, `ferie` et `ferme` valent toutes 0 doivent être **exactement** celles de la page Pbastreintes du nouveau site (vérifié sur la base temporaire). Les autres sont celles que la v1.54 retire.
- **Résultat attendu** : la règle ci-dessus est respectée, sans exception.
- **Si différent** : si une ligne a disparu sans être un week-end, un férié ou une fermeture, ou si une ligne est apparue : **no-go**, à analyser par le développeur.
- **Remarque** : les TMA auxquelles personne n'est affecté remplissent la liste de Pbastreintes, sur l'ancien comme sur le nouveau site. C'est un sujet de nettoyage des données, pas une erreur de migration.

### 3.6 Vérifier la prolongation du calendrier

- **Qui** : administrateur, après les contrôles 3.1 à 3.5 et à la **première connexion** d'un testeur.
- **Avant la connexion**, relever la dernière date et le nombre de lignes de la table `calendrier` :

```sql
SELECT COUNT(*) AS lignes, MAX(JOUR) AS derniere_date,
       DATEDIFF(DATE_ADD(CURDATE(), INTERVAL 24 MONTH), MAX(JOUR)) AS jours_attendus
FROM calendrier;
```

- **Après la première connexion réussie**, relancer la requête.
- **Résultat attendu** : `lignes` a augmenté de `jours_attendus` (nombre relevé avant la connexion, à un jour près) et `derniere_date` est d'environ aujourd'hui + 24 mois. Sur le site de test, le calendrier se terminait le 31/08/2027 avant la première connexion et 475 jours ont été ajoutés (jusqu'au 18/12/2028) : l'ordre de grandeur sera différent en production. Les 11 jours fériés nationaux (dont lundi de Pâques, Ascension, lundi de Pentecôte) sont marqués dans les jours ajoutés.
- **Si différent** : aucune ligne ajoutée = l'erreur est écrite dans le journal PHP (la connexion fonctionne quand même). Lire `/var/log/apache2/planastre/error.log` (chemin à confirmer en production) et chercher « prolongation du calendrier impossible ». Cause probable : le droit `INSERT` manque sur la table.

### 3.7 Contrôler l'application

- **Qui** : testeur, avec l'administrateur.
- **Sans connexion** (voulu) : le planning d'accueil `index.php` s'affiche et répond `200`.
- **Avec connexion** : se connecter avec un compte de chaque profil. Parcourir **toutes les pages du menu** du profil. Le contrôle du site de test portait sur les **12 pages** du menu et exigeait un code `200` et aucune erreur PHP dans le journal. Remarque : le script `Maj_BDD.sql` de 2021 définit 16 pages dans la table `pages` ; le nombre de pages visibles dépend du profil et des données réelles. **À confirmer** : la liste exacte des pages à parcourir pour chaque profil (à établir avec le contenu réel de la table `pages`).
- **Saisie d'essai** : ajouter une absence de test, la voir apparaître sur le planning, puis la supprimer. Sur la production réelle, faire cet essai **avec un compte de test** convenu et ne laisser aucune trace. **À confirmer** : quel compte de test utiliser. Ne pas oublier que cet essai modifie la base : il se fait **après** les contrôles 3.1 à 3.5.
- **Journal** : après chaque parcours, `sudo tail -n 50 /var/log/apache2/planastre/error.log` ne doit montrer aucune erreur PHP nouvelle.
- **Test automatisé des pages avec connexion** (non testé) : le formulaire de connexion envoie les champs `type=identification`, `LOGIN` et `MDP` à la page `index.php`. Pour ne pas écrire le mot de passe dans une commande, le lire au clavier :

```bash
$ read -rs -p "Mot de passe : " MDP; echo
$ printf '%s' "$MDP" | curl -s -c cookies.txt -o /dev/null \
    --data-urlencode "type=identification" --data-urlencode "LOGIN=<compte de test>" \
    --data-urlencode "MDP@-" https://planastre.groupe-spc.local/index.php
$ for p in index.php absence.php astreintes.php Pbastreintes.php; do
    printf '%s ' "$p"; curl -s -b cookies.txt -o /dev/null -w '%{http_code}\n' "https://planastre.groupe-spc.local/$p"
  done
$ rm -f cookies.txt; unset MDP
```

  Si cette commande ne fonctionne pas telle quelle, faire le parcours dans un navigateur : la mention « non testé » s'applique.
- **Résultat attendu** : `200` pour chaque page du menu, aucune erreur dans le journal.
- **Si différent** : `500` : lire le journal. Page blanche ou message « table inconnue » : nom de table en majuscules (étape 2.4). Page de connexion qui revient : mauvais compte ou mot de passe.

À faire par l'utilisateur-testeur, en plus : essai dans **Edge** et dans **Chrome** (calendrier de choix de dates, date de fin remplie automatiquement). **À confirmer** : navigateurs utilisés par les utilisateurs.

---

## 4. Basculer

**Le chef de projet doit avoir validé le go / no-go** avant l'étape 4.1. Les durées sont à mesurer en répétition ; les horaires de la bascule sont **À confirmer**.

| Étape | Qui | Début | Fin | Durée |
|---|---|---|---|---|
| 4.1 Annonce préalable | Chef de projet |  |  |  |
| 4.2 Gel des saisies | Administrateur |  |  |  |
| 4.3 Export final et import | Administrateur |  |  |  |
| 4.4 Contrôles de la section 3 | Administrateur, testeur |  |  |  |
| 4.5 Décision : on bascule | Chef de projet |  |  |  |
| 4.6 Changement d'adresse | Service informatique |  |  |  |
| 4.7 Contrôles après bascule | Administrateur, testeur |  |  |  |
| 4.8 Annonce finale | Chef de projet |  |  |  |

### 4.1 Annonce préalable

- **Qui** : chef de projet.
- **Action** : prévenir les utilisateurs de la date, de l'heure de début du gel, de sa durée prévue et de l'adresse après bascule. Dire de **ne rien saisir** pendant le gel.
- **Résultat attendu** : les utilisateurs sont prévenus au moins un jour ouvré avant (délai **À confirmer**).

### 4.2 Geler les saisies sur l'ancien site

- **Qui** : administrateur.
- **Pourquoi** : sans gel, une absence saisie après l'export est perdue.
- **Attention** : l'application n'affiche pas toujours d'erreur quand une écriture échoue (l'analyse du 8 décembre 2026 le signale). **Ne pas se contenter de retirer les droits d'écriture de la base** : un utilisateur croirait avoir saisi son absence alors que rien n'est enregistré. Il faut **mettre l'ancien site hors service avec un message** (page de maintenance) ou arrêter son service web. Le moyen exact sur le Windows Server est **À confirmer** (le serveur web de l'ancien site est supposé être Apache sous WampServer, d'après l'analyse).
- **Résultat attendu** : un navigateur ouvrant l'ancien site voit le message de maintenance, ou le site ne répond plus.
- **Si différent** : tant que l'ancien site accepte encore des saisies, ne pas faire l'export final.

### 4.3 Export final et import

- **Qui** : administrateur.
- **Action** : refaire les étapes [2.2 à 2.4](#22-exporter-lancienne-base) avec un nouveau fichier horodaté. Sauvegarder d'abord la base du nouveau serveur (étape 2.4).
- **Juste après l'import et avant toute connexion**, faire un export de référence du nouveau serveur, appelé **« point T0 »** (il sert de point de comparaison pour un retour arrière, [section 5](#5-revenir-en-arrière)) :

  ```bash
  $ sudo mariadb-dump --single-transaction --skip-extended-insert --order-by-primary planastre_db > etat-t0-AAAAMMJJ-HHMM.sql
  ```

  (non testé).
- **Conserver** : le fichier d'export final **et son empreinte**, ainsi que le fichier du point T0, jusqu'à la fin de la période de retour arrière.

### 4.4 Contrôles

- **Qui** : administrateur, testeur.
- **Action** : refaire les contrôles [3.1 à 3.7](#3-contrôler-les-données). Les étapes 3.1 à 3.5 sont faites **avant** toute connexion.
- **Résultat attendu** : tout est conforme ; le tableau est rempli.
- **Si différent** : no-go, voir la [section 5](#5-revenir-en-arrière).

### 4.5 Décision

- **Qui** : chef de projet, sur avis de l'administrateur.
- **Question** : « Les contrôles de la section 3 sont-ils tous conformes ? » Oui : on continue. Non : on ne change pas l'adresse, on dégèle l'ancien site, on analyse (section 5).

### 4.6 Changement d'adresse

- **Qui** : service informatique. **À confirmer** : qui, et par quel moyen.
- **À confirmer** : l'adresse que les utilisateurs utilisent aujourd'hui pour atteindre l'ancien site (un nom ou l'adresse 10.20.1.9 citée par l'analyse). Selon la réponse :
  - **si les utilisateurs utilisent un nom** : faire pointer ce nom (ou `planastre.groupe-spc.local`) vers le nouveau serveur dans le DNS ;
  - **si ils utilisent l'adresse IP** : leur communiquer le nouveau nom, et mettre sur l'ancien site, s'il est conservé, un message de redirection.
- **À confirmer** : le nom `planastre.groupe-spc.local` existe-t-il déjà dans le DNS de l'entreprise ? Sur le poste de développement, il pointe vers `deb13-planastre-prod` seulement grâce au fichier `/etc/hosts` local.
- **Conseil** : faire baisser avant la bascule la durée de mise en cache de l'enregistrement DNS (**À confirmer** si possible), pour qu'un retour arrière prenne effet vite.
- **Ancien serveur** : le **laisser intact** (arrêté ou en maintenance, mais avec ses fichiers et sa base). Il sert au retour arrière. Durée de conservation **À confirmer**.
- **Résultat attendu** : le nom choisi ouvre le nouveau site en HTTPS, sans alerte de certificat, depuis un poste du réseau.
- **Si différent** : annuler le changement DNS (retour au point précédent), analyser. Voir la section 5.

### 4.7 Contrôles après bascule

- **Qui** : administrateur, testeur.
- **Action** : vérifier l'accès depuis plusieurs postes, une connexion de chaque profil, les pages principales, le journal d'erreurs ([étape 3.7](#37-contrôler-lapplication)). Relever le nombre de lignes de `calendrier` après la première connexion (étape 3.6). Prévoir une surveillance renforcée du journal pendant les premiers jours ouvrés.
- **Résultat attendu** : conforme.
- **Si différent** : voir les critères de la section 5.

### 4.8 Annonce finale

- **Qui** : chef de projet.
- **Action** : annoncer aux utilisateurs la nouvelle adresse et la fin du gel, et indiquer à qui signaler un problème (**À confirmer**). Rappeler ce qui est normal ([résumé](#résumé-pour-le-chef-de-projet)) pour éviter de faux signalements.
- **Mettre à jour** : le fichier `docs/CHANGELOG.md` et le `readme.md` de l'application (qui décrit encore la bascule comme à faire), l'analyse du 8 décembre 2026 (qui décrit encore une production Windows avec Docker, ce qui n'est plus le cas) et la documentation d'exploitation.

---

## 5. Revenir en arrière

### 5.1 Quand revenir en arrière

| Situation | Décision |
|---|---|
| Avant le changement d'adresse : un contrôle de la section 3 est en échec (comptage, accents, empreinte, astreintes). | **Pas de bascule** : on ne change pas d'adresse, on dégèle l'ancien site, on analyse. Aucune donnée perdue. |
| Après le changement d'adresse : connexion impossible pour plusieurs utilisateurs, ou pages en erreur 500 que le développeur ne peut pas corriger dans un délai convenu (**À confirmer**). | **Retour arrière** conseillé. |
| Après le changement d'adresse : accents cassés, données manquantes ou fausses (par exemple astreintes incohérentes). | **Retour arrière** conseillé. |
| Anomalie mineure : un affichage, un message, un écran secondaire. | **Pas de retour arrière** : corriger ensuite. Le développeur le dit, le chef de projet tranche. |

- **Qui décide** : le chef de projet, sur avis de l'administrateur et du développeur. **À confirmer** : son remplaçant en cas d'absence.
- **Délai de décision** : plus on attend, plus il y a de saisies sur le nouveau site à reporter. Un délai maximal est **À confirmer** (par exemple la fin de la première journée ouvrée).
- **Point de non-retour** : à partir de la date où l'ancien serveur est arrêté définitivement ou effacé, le retour n'est plus possible. Cette date est **À confirmer** ; elle doit venir après une période d'usage convenue. Le support du système de l'ancien serveur s'arrête le 12/01/2027, ce qui rend un retour arrière après cette date plus risqué (plus de correctifs de sécurité), pas impossible.

### 5.2 Étapes du retour arrière

1. **Chef de projet** : décider et le dire clairement aux utilisateurs : « ne saisissez plus rien sur le nouveau site ».
2. **Administrateur** : figer le nouveau site (page de maintenance ou arrêt du service web), comme à l'étape 4.2.
3. **Administrateur** : faire un export de la base du nouveau serveur, sous l'appellation **« état de retour »** :

   ```bash
   $ sudo mariadb-dump --single-transaction --skip-extended-insert --order-by-primary planastre_db > etat-de-retour-AAAAMMJJ-HHMM.sql
   ```

   (non testé). Ce fichier est la seule trace des saisies faites sur le nouveau site.
4. **Service informatique** : remettre l'adresse sur l'ancien serveur (annuler le changement de l'étape 4.6).
5. **Administrateur** : rouvrir l'ancien site (fin de la maintenance de l'étape 4.2) et vérifier qu'il fonctionne (connexion, pages principales).
6. **Chef de projet** : annoncer le retour à l'ancienne adresse.
7. **Reprise des saisies** : voir ci-dessous.
8. **Analyse** : le développeur et l'administrateur cherchent la cause. Une nouvelle bascule suppose de refaire une répétition générale.

### 5.3 Que deviennent les données saisies sur le nouveau site ?

- **Elles ne repartent pas toutes seules sur l'ancien site.** Il faut les reporter.
- **Pas de date de saisie dans la base** : la table `absences` garde la personne qui a saisi (colonne `SAISI_PAR`) mais pas la date de saisie. On ne peut donc pas retrouver les saisies récentes par une simple requête sur la date.
- **Méthode** : comparer le fichier du point T0 (étape 4.3) avec l'« état de retour » (5.2). Les deux fichiers sont exportés de la même façon (une ligne par enregistrement, triées), ce qui permet de les comparer ligne à ligne :

  ```bash
  $ diff etat-t0-AAAAMMJJ-HHMM.sql etat-de-retour-AAAAMMJJ-HHMM.sql
  ```

  Les lignes marquées `>` sont les enregistrements ajoutés ou modifiés depuis la bascule ; les lignes `<`, ceux supprimés ou modifiés. (Non testé.) Les lignes de `calendrier` ajoutées par la première connexion apparaîtront : elles sont normales et sans valeur à reporter.
- **Reprise** : les saisies sont **ressaisies à la main** sur l'ancien site par l'administrateur ou par les utilisateurs concernés, à partir de la liste obtenue. Ce choix et l'ordre de priorité reviennent au chef de projet. Un import automatique de ces lignes n'est pas prévu : il risquerait de dupliquer des données ou de contourner les règles de l'application.
- **Données de l'ancien site** : elles n'ont pas bougé depuis le gel (étape 4.2). Rien à restaurer côté ancien site, tant que personne n'a saisi pendant le gel.
- **Si l'ancien site a été rouvert puis modifié**, ne pas refaire une nouvelle bascule avec l'export du point T0 : refaire un export neuf.

---

## 6. Répétition générale

**Objectif** : exécuter **toute** la procédure sur un serveur de répétition, avec un export récent de la production, pour trouver les erreurs, **mesurer les durées** et tester les commandes marquées « non testées ».

- **Où** : sur un serveur qui n'est pas celui de production (**À confirmer** : le nouveau serveur avant sa mise en service, ou un serveur de répétition, par exemple une copie du site de test). **Ne jamais répéter sur la base de production en service.**
- **Quand** : au plus tard quelques jours avant la bascule, avec un **export de moins de 24 heures** pour que les nombres de lignes soient proches de ceux du jour J. **À confirmer** : date. Idéalement, une première répétition avant les congés de fin d'année et une seconde juste avant la bascule, mais le calendrier est serré.
- **Qui** : administrateur (exécute), développeur (corrige), chef de projet (suit les résultats, valide le go / no-go).
- **Différences avec le jour J** : pas de gel de l'ancien site (donc un petit écart de comptage possible sur `absences`, voir 3.1), pas de changement d'adresse réel (on teste l'accès par le nom ou l'adresse du serveur de répétition), pas d'annonce.
- **À répéter aussi** : le retour arrière ([section 5](#5-revenir-en-arrière)) : l'export « état de retour », la comparaison avec T0.

Le chef de projet doit pouvoir décider à partir de ce tableau, rempli pendant la répétition.

### Tableau de résultats

| Date de la répétition | Export utilisé (date, empreinte) | Serveur de répétition | Exécutant |
|---|---|---|---|
|  |  |  |  |

| Étape | Durée | Résultat (OK / écart) | Écart constaté et correction | Commande modifiée ? |
|---|---|---|---|---|
| 1.1 Vérifier les logiciels |  |  |  |  |
| 1.2 Configuration et base |  |  |  |  |
| 1.3 Dossier du site |  |  |  |  |
| 1.4 Certificat et adresse |  |  |  |  |
| 1.5 Installer le code |  |  |  |  |
| 1.6 Contrôler le code |  |  |  |  |
| 1.7 Contrôle de démarrage |  |  |  |  |
| 2.1 État de l'ancienne base |  |  |  |  |
| 2.2 Export |  |  |  |  |
| 2.3 Copie et empreinte |  |  |  |  |
| 2.4 Import |  |  |  |  |
| 3.1 Nombre de lignes |  |  |  |  |
| 3.2 Accents |  |  |  |  |
| 3.3 Structure |  |  |  |  |
| 3.4 Empreintes |  |  |  |  |
| 3.5 Astreintes ancien contre nouveau |  |  |  |  |
| 3.6 Prolongation du calendrier |  |  |  |  |
| 3.7 Contrôle de l'application |  |  |  |  |
| 5 Retour arrière (export et comparaison) |  |  |  |  |
| **Durée totale** |  |  |  |  |

| Contrôle chiffré | Ancien | Nouveau | Écart |
|---|---|---|---|
| `absences` (lignes) |  |  |  |
| `affectations` |  |  |  |
| `attributions` |  |  |  |
| `calendrier` (avant 1re connexion) |  |  |  |
| `calendrier` (après 1re connexion) | — |  |  |
| `fermetures` |  |  |  |
| `pages` |  |  |  |
| `responsables` |  |  |  |
| `roles` |  |  |  |
| `tma` |  |  |  |
| `users` |  |  |  |
| Lignes Pbastreintes (ancien site) |  |  |  |
| Lignes Pbastreintes (nouveau site) |  |  |  |
| dont lignes retirées légitimement (week-end, férié, fermeture) | — |  |  |
| Lignes retirées non expliquées (doit être 0) | — |  |  |

**Conclusion de la répétition** (à remplir) : prête / pas prête, motif, décision du chef de projet, date.

Après chaque répétition : corriger ce document pour que les commandes reflètent ce qui a réellement fonctionné, et supprimer l'export de répétition, qui contient des données personnelles.

---

## 7. Points à confirmer

Aucun de ces points n'est connu à la date de rédaction (18/12/2026). Ne pas les présenter comme acquis tant qu'ils ne sont pas tranchés.

| # | Point | Où il apparaît | Qui peut répondre |
|---|---|---|---|
| 1 | **Où sont les données de production aujourd'hui** : encore sur l'ancien serveur Windows, ou déjà sur le nouveau ? | Section 2 | Chef de projet, administrateur |
| 2 | **Version de MySQL et jeu de caractères réels** de l'ancien serveur (le readme indique MySQL 5.7.14, `latin1` et `lower_case_table_names=1`) : à relever avec l'étape 2.1. | 2.1, 2.2 | Administrateur |
| 3 | **Date de bascule** (suggestion : semaine du 4 janvier 2027, **serré** compte tenu des tests, du nettoyage et de la documentation restants, et des congés), puis **date de la répétition**. Échéance : 12/01/2027. | Section 4, 6 | Chef de projet |
| 4 | **Qui exécute** chaque étape et **qui décide** (go / no-go, retour arrière), avec un remplaçant. | Qui fait quoi, 5.1 | Chef de projet |
| 5 | **Détails du pipeline Azure DevOps** : agent, connexion de service vers le nouveau et l'ancien serveur, stockage des secrets, emplacement du dépôt, stockage temporaire de l'export. | Rôle du pipeline | Chef de projet, service informatique |
| 6 | **Le pipeline peut-il atteindre l'ancien serveur** pour l'export, ou l'export reste-t-il manuel ? | Pipeline, 2.2 | Service informatique |
| 7 | **DNS** : le nom `planastre.groupe-spc.local` existe-t-il dans le DNS ? Quelle adresse les utilisateurs emploient-ils aujourd'hui ? Qui change l'enregistrement et quelle durée de cache ? | 1.4, 4.6 | Service informatique |
| 8 | **Certificat HTTPS** pour `planastre.groupe-spc.local` : fournisseur, installation, renouvellement. | 1.4 | Service informatique |
| 9 | **Nouveau serveur réellement prêt** : versions de PHP, MariaDB, Apache, modules et configuration comparés au site de test (la fiche « prêt » n'a pas été vérifiée depuis ce poste). Contenu de `planastre-fichiers-prives.conf` à reprendre. | 1.1 | Administrateur |
| 10 | **Droits exacts du compte de base** `planastre_user` (SELECT, INSERT, UPDATE, DELETE proposés) et jeu de caractères par défaut de `planastre_db`. | 1.2 | Administrateur, développeur |
| 11 | **Chemin du site** et **chemin du journal d'erreurs** sur le nouveau serveur. | 1.3, 3.6 | Administrateur |
| 12 | **Fichier `connexion.php`** (ancien fichier de connexion du dépôt) : le copier ou non ? Proposition : ne pas le copier. | 1.5 | Développeur |
| 13 | **Moyen de geler l'ancien site** (page de maintenance, arrêt du service web) sur le Windows Server. | 4.2 | Administrateur |
| 14 | **Délai de décision** du retour arrière, **durée de conservation** de l'ancien serveur, **date du point de non-retour**. | 5.1 | Chef de projet |
| 15 | **Compte de test** pour les essais de saisie en production et **liste exacte des pages du menu par profil** (12 pages au contrôle du site de test, 16 lignes dans le script de 2021). | 3.7 | Chef de projet, administrateur |
| 16 | **Navigateurs** utilisés par les utilisateurs (Edge, Chrome) et recette utilisateur. | 3.7 | Chef de projet |
| 17 | **Serveur de répétition** : lequel, et à quelle date. | 6 | Administrateur |
| 18 | **Conditions de go** (tests TDD, code propre et commenté, documentation) : non remplies à ce jour. | Conditions go / no-go | Développeur, chef de projet |
| 19 | **Comportement de l'ancienne page Astreintes** : identité du résultat des personnes disponibles, à vérifier à la répétition. | 3.5 | Développeur |
| 20 | Nom de la personne qui reçoit les signalements après la bascule et délai d'annonce aux utilisateurs. | 4.1, 4.8 | Chef de projet |
