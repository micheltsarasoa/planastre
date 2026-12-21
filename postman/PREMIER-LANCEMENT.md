# Premier lancement de la collection Postman

Ces étapes installent l'outil Postman en ligne de commande, vérifient les fichiers, puis lancent la collection sur le serveur de test local. Il faut les suivre une fois, sur une machine Debian qui a déjà les outils des tests PHPUnit (voir [tests/README.md](../tests/README.md)).

Pour les lancements suivants, les étapes 3 à 5 suffisent. Pour travailler dans l'application Postman de bureau (collection et Flows), voir « Ouvrir la collection dans Postman de bureau » plus bas. Le reste du fonctionnement est expliqué dans [README.md](README.md).

## 1. Installer la CLI Postman

Le script d'installation officiel de Postman pour Linux peut demander le mot de passe `sudo` :

```
curl -o- "https://dl-cli.pstmn.io/install/linux64.sh" | sh
postman --version
```

La seconde commande doit afficher un numéro de version.

## 2. Vérifier les fichiers

```
cd /home/planastreadmin/projects/planastre_legacy
postman collection lint "postman/collections/Planastre v1"
postman environment lint postman/environments
```

Il ne doit y avoir aucune erreur. Lire aussi les avertissements : un champ non reconnu est ignoré sans bloquer, mais il peut changer le comportement d'une requête.

## 3. Démarrer le serveur de test local

Dans un premier terminal :

```
cd /home/planastreadmin/projects/planastre_legacy
php tests/postman-serveur.php
```

Attendre la ligne `Serveur de test prêt : http://127.0.0.1:8099/`, puis laisser ce terminal ouvert.

## 4. Lancer la collection

Dans un second terminal :

```
cd /home/planastreadmin/projects/planastre_legacy
postman collection run "postman/collections/Planastre v1" \
  -e "postman/environments/Planastre - Local.environment.yaml"
```

Résultat attendu : tous les tests réussissent. Les 36 failles connues de la v1 ne font pas partie de ces parcours.

## 5. Arrêter le serveur

Appuyer sur Ctrl-C dans le premier terminal. La base temporaire est arrêtée, puis effacée.

## Facultatif : le site de test

Seuls les dossiers 01 et 02 se lancent sur le site de test, car ils ne modifient rien. Remplacer `<identifiant>` et `<mot de passe>` par ceux d'un compte du site de test, et ne jamais les écrire dans un fichier du dépôt :

```
postman collection run "postman/collections/Planastre v1" \
  -e "postman/environments/Planastre - Site de test.environment.yaml" \
  -i "01 Connexion" -i "02 Consultation" \
  --env-var "login=<identifiant>" --env-var "mot_de_passe=<mot de passe>" --insecure
```

`--insecure` accepte le certificat HTTPS interne du site de test.

## Ouvrir la collection dans Postman de bureau

L'application Postman de bureau lit directement les fichiers du dépôt, grâce à sa fonction « Native Git ». Cette fonction est disponible dans l'application de bureau seulement, quel que soit l'abonnement. Les Flows créés de cette façon sont enregistrés eux aussi dans le dépôt.

1. **Récupérer le dépôt sur son poste**, sur la branche qui contient `postman/` :

   ```
   git clone <adresse du dépôt>
   cd planastre_legacy
   git switch feature/postman-tests
   ```

2. **Ouvrir le dossier dans Postman.** Le dossier à ouvrir est celui que `git clone` vient de créer sur le poste, et pas son sous-dossier `postman/`. Il se reconnaît à son contenu :

   ```
   planastre_legacy/        <- c'est CE dossier qu'il faut choisir
   ├── docs/
   ├── planastre_legacy/
   ├── postman/
   │   ├── collections/
   │   └── environments/
   └── tests/
   ```

   Sous Windows, ce sera par exemple `C:\Users\<nom>\projets\planastre_legacy` : le chemin dépend de l'endroit où la commande `git clone` a été lancée.

   1. Ouvrir l'application Postman **de bureau**. La version web, dans le navigateur, n'a pas cette fonction.
   2. Se connecter à son compte Postman.
   3. Ouvrir un espace de travail (menu **Workspaces** en haut à gauche), ou en créer un, par exemple « Planastre ».
   4. Dans la colonne d'icônes à gauche, cliquer sur **Local Files**. Le nom de chaque icône s'affiche quand on passe la souris dessus.
   5. Cliquer sur **Open Folder**. Une fenêtre de choix de dossier s'ouvre.
   6. Aller jusqu'au dossier `planastre_legacy` décrit ci-dessus, le sélectionner sans entrer dedans, puis valider.

   **Résultat attendu :** sous **Local Files**, la collection « Planastre v1 » apparaît, avec ses dossiers 01 à 04, les environnements « Planastre - Local », « Planastre - Flows » et « Planastre - Site de test », ainsi que les 11 Flows. Si rien n'apparaît, vérifier que le dossier choisi contient bien `postman/`, et non l'inverse.

   **À savoir :**
   - À l'ouverture, Postman considère le dossier choisi comme la racine du projet. Il y crée `.postman/resources.yaml`, qui contient l'identifiant de l'espace de travail, ainsi que des dossiers vides dans `postman/` (`documents/`, `flows/`, `globals/`, `mocks/`, `specs/`). C'est normal.
   - **Erreur à éviter :** choisir le sous-dossier `postman/`. Postman crée alors un second `postman/postman/`, ainsi qu'un `postman/.postman/`. Dans ce cas, détacher ce dossier dans Postman, supprimer ces deux dossiers, puis ouvrir la racine.
   - `.postman/resources.yaml` relie le dépôt à un compte Postman. Il n'est pas commité : chacun ouvre le dossier avec son propre espace de travail.
   - Un dossier ne peut être relié qu'à un seul espace de travail à la fois.
   - Les fichiers restent dans le dépôt local, tant qu'aucune synchronisation vers le cloud Postman n'est lancée.

3. **Lancer les tests sur le serveur local :**
   1. Dans un terminal relié au serveur de développement (par exemple le terminal de VS Code), lancer `php tests/postman-serveur.php`.
   2. Si Postman de bureau tourne sur le même serveur, il n'y a rien à faire. Sinon, transférer le port 8099 du serveur vers son poste. VS Code le fait tout seul : le vérifier dans l'onglet « Ports ». Sans VS Code, utiliser `ssh -L 8099:127.0.0.1:8099 <compte>@<serveur>`. Si le port affiché sur le poste n'est pas 8099, changer `base_url` dans l'environnement « Planastre - Local ».
   3. Choisir l'environnement « Planastre - Local », puis lancer la collection ou un dossier avec le *Collection Runner*.

4. **Lancer les tests sur le site de test** (seulement depuis un poste du réseau interne) :
   1. Choisir l'environnement « Planastre - Site de test ».
   2. Saisir `login` et `mot_de_passe` sur son poste, sans commiter ce changement.
   3. Désactiver *SSL certificate verification* dans les réglages de Postman.
   4. Ne lancer que les dossiers 01 et 02.

5. **Lancer un Flow.** Chacun des 11 Flows de `postman/flows/` rejoue un scénario de la collection, avec un bloc *HTTP Request* par requête (liste dans [README.md](README.md#flows)). Les Flows tournent sur le serveur local uniquement.
   1. Lancer `php tests/postman-serveur.php`, comme à l'étape 3.
   2. Choisir l'environnement **« Planastre - Flows »**, et non « Planastre - Local ». Dans un Flow, chaque bloc part sans les cookies du bloc précédent : cet environnement fixe la session PHP avec la variable `session_flux`. Avec un autre environnement, la connexion se perd dès le bloc qui suit « Se connecter ».
   3. Ouvrir le Flow dans **Local Files**, puis cliquer sur **Run**.

   **Résultat attendu :** tous les blocs passent au vert. Le Flow s'arrête au premier bloc en échec : ouvrir ce bloc pour lire le test qui a échoué.

   **À savoir :**
   - **Ne pas modifier ni régénérer les fichiers de la collection pendant que Postman de bureau est ouvert.** Postman garde en mémoire un index de la collection. Si les fichiers changent sous lui, les Flows affichent « Failed to load N dependencies ». Dans ce cas, fermer complètement Postman, puis le rouvrir.
   - Si un Flow a été enregistré pendant cette erreur, ses blocs peuvent avoir perdu le chemin de leur requête : ce chemin est la ligne `"path"` du bloc dans le fichier `.flow`. Reprendre alors le fichier depuis Git (`git restore "postman/flows/<nom>.flow"`), Postman étant fermé.
   - À l'enregistrement, Postman ajoute à chaque bloc le chemin de l'environnement utilisé et la liste des variables de la requête, sans leurs valeurs. C'est normal.
   - En ligne de commande, `postman flows run "postman/flows/<nom>.flow" -e "postman/environments/Planastre - Flows.environment.yaml"` demande d'être connecté à un compte Postman (`postman login`).
   - **Créer un nouveau Flow :** dans **Local Files**, ou avec `postman flows create --name "<nom>"` depuis la racine du dépôt. Le Flow est enregistré dans `postman/flows/<nom>.flow`, un fichier JSON, et se commite comme le reste.
   - **Limites de la vue locale :** un Flow local ne peut être ni partagé ni déployé, et les Flows du cloud n'y sont pas visibles. Ce n'est pas gênant ici, car le cloud Postman ne voit de toute façon ni le site de test ni le serveur local.

Documentation Postman :
- [Develop locally with Native Git](https://learning.postman.com/docs/use/native-git/develop-locally)
- [Manage flows with Native Git](https://learning.postman.com/docs/postman-flows/get-started/flows-native-git)

## En cas d'échec

- Garder la sortie des étapes 2 et 4 : avertissements de lint, tableau final et tests en échec.
- Si les messages contiennent des accents abîmés, par exemple « CongÃ©s », ou un texte introuvable alors qu'il s'affiche dans la page, le problème vient probablement de la relecture de la page en UTF-8. Elle se trouve dans le script commun de `collections/Planastre v1/.resources/definition.yaml` (voir « Encodage » dans [README.md](README.md)).
- `ÉCHEC DE PRÉPARATION : le serveur n'a pas remis les données de départ` : le serveur local n'est pas lancé, ou il tourne sur un autre port que celui de `base_url`.
