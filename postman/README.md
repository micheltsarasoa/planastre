# Tests Postman de Planastre

Ce dossier rejoue les parcours principaux de Planastre v1 avec Postman, requête par requête, comme le ferait un navigateur sans JavaScript.

Ces tests complètent ceux de PHPUnit (dossier [tests/](../tests/README.md)), sans les remplacer. PHPUnit vérifie les 146 cas du [catalogue](../tests/CATALOGUE.md). Postman montre les mêmes parcours sous une forme visible et rejouable : on voit chaque requête envoyée et chaque page reçue.

Premier lancement (installation de la CLI Postman, vérification, lancement) : voir [PREMIER-LANCEMENT.md](PREMIER-LANCEMENT.md).

Planastre n'a pas d'API JSON : ses pages renvoient du HTML. Les tests cherchent donc des textes dans la page reçue, par exemple « Des jours de cette période sont déjà pris ».

## Contenu

| Dossier de la collection | Ce qu'il vérifie | Modifie les données | Serveur |
|---|---|---|---|
| 01 Connexion | Un mauvais mot de passe est refusé, la connexion et la déconnexion fonctionnent | Non | Local ou site de test |
| 02 Consultation | Chaque page s'ouvre et affiche son contenu : planning, Absences, Astreintes, Pbastreintes, A propos | Non | Local ou site de test |
| 03 Besoin 4 – période déjà occupée | Six scénarios de la v1.56 : confirmation puis « Écraser », « Compléter », « Annuler », jour validé gardé, validation automatique du responsable avec récapitulatif, suppression de sa propre absence validée | Oui | Local uniquement |
| 04 Planning et astreintes | Lettre de l'absence au planning (c puis C), personne absente retirée des astreintes, TMA sans personne signalée dans Pbastreintes | Oui | Local uniquement |

Chaque scénario des dossiers 03 et 04 commence par remettre les données de départ. On peut donc les lancer seuls, dans n'importe quel ordre.

| Fichier | Rôle |
|---|---|
| `collections/Planastre v1/` | La collection, au format Postman v3 : un fichier YAML par requête, numéroté dans l'ordre d'exécution |
| `environments/Planastre - Local.environment.yaml` | Adresse du serveur local et comptes de test inventés (MARTIN, DUPONT, CHEF) |
| `environments/Planastre - Site de test.environment.yaml` | Adresse du site de test. L'identifiant et le mot de passe restent vides dans le dépôt |
| `environments/Planastre - Flows.environment.yaml` | Comme « Planastre - Local », avec en plus la session fixe `session_flux`, nécessaire aux Flows |
| `flows/` | Les 11 Flows : un par scénario de la collection (voir [Flows](#flows)) |

## Lancer les tests sur le serveur local

C'est la cible normale. La base est temporaire et inventée, comme pour PHPUnit, et la vraie base n'est jamais touchée.

1. Dans un terminal, depuis la racine du dépôt, démarrer le serveur local :

   ```
   php tests/postman-serveur.php
   ```

   Attendre la ligne `Serveur de test prêt : http://127.0.0.1:8099/`. Laisser ce terminal ouvert pendant les tests. Pour utiliser un autre port, l'ajouter à la fin de la commande (par exemple `php tests/postman-serveur.php 8100`), puis changer `base_url` dans l'environnement « Planastre - Local ».

2. Lancer la collection, au choix :
   - **Dans l'application Postman :** ouvrir le dépôt (dossier `postman/`), choisir l'environnement « Planastre - Local », puis lancer la collection ou un dossier avec le *Collection Runner*.
   - **En ligne de commande**, avec l'outil Postman (`postman`) :

     ```
     postman collection run "postman/collections/Planastre v1" \
       -e "postman/environments/Planastre - Local.environment.yaml"
     ```

3. Arrêter le serveur local avec Ctrl-C dans son terminal. La base temporaire est arrêtée puis effacée.

## Lancer les tests sur le site de test

Seuls les dossiers 01 et 02 sont autorisés, car ils ne modifient rien. Les dossiers 03 et 04 sont refusés sur cet environnement (voir « Garde-fou » plus bas).

L'identifiant et le mot de passe se donnent au lancement. Ils ne doivent jamais être écrits dans les fichiers du dépôt.

```
postman collection run "postman/collections/Planastre v1" \
  -e "postman/environments/Planastre - Site de test.environment.yaml" \
  -i "01 Connexion" -i "02 Consultation" \
  --env-var "login=<identifiant>" --env-var "mot_de_passe=<mot de passe>"
```

Si le certificat HTTPS du site de test est refusé, parce qu'il est signé en interne, ajouter `--insecure`. Dans l'application Postman, il faut désactiver *SSL certificate verification* dans les réglages.

Dans l'application Postman, saisir `login` et `mot_de_passe` dans l'environnement « Planastre - Site de test » sur son poste, sans commiter ce changement.

## Lire un résultat

Chaque requête vérifie toujours que la page répond (code 200) et qu'aucune erreur PHP ne s'affiche. Elle ajoute ensuite ses propres tests. Les messages d'échec suivent la même forme que ceux de PHPUnit :

- `ÉCHEC : ...` : le comportement attendu n'est pas là ;
- `FAILLE DE DROITS : ...` : quelqu'un a pu faire une action qui lui est interdite ;
- `ÉCHEC DE PRÉPARATION : ...` : le scénario n'a pas pu se mettre en place. C'est par exemple le cas si le serveur local n'est pas lancé, ou si les données de départ n'ont pas été remises.

Postman affiche ensuite la valeur attendue et la valeur constatée (*expected … to equal …*).

Les états d'absence sont notés comme dans PHPUnit : le type, suivi de `1` si l'absence est validée et de `0` sinon. Par exemple, `Congés0` désigne des congés en attente de validation.

## Garde-fou

Les dossiers 03 et 04 créent, modifient et suppriment des absences. Ils remettent aussi les données de départ. Un script placé sur ces dossiers vérifie la variable d'environnement `ecritures_autorisees` :
- avec `oui`, valeur de l'environnement Local, les requêtes partent normalement ;
- avec toute autre valeur, chaque requête est annulée avant d'être envoyée, et le test « Dossier réservé au serveur de test local » échoue.

La remise des données de départ passe par l'en-tête `X-Reinitialiser`. Seul le serveur de test le comprend, grâce à [tests/outils/avant-chaque-page.php](../tests/outils/avant-chaque-page.php), et seulement s'il utilise la base temporaire. Sur le vrai site, cet en-tête est ignoré.

## Flows

Chaque Flow rejoue un scénario de la collection, sous forme de graphe : un bloc *HTTP Request* par requête, reliés dans l'ordre. Un bloc ne passe au suivant que si sa requête et ses tests réussissent : le Flow s'arrête donc au premier échec. Les blocs utilisent les requêtes de la collection, avec leurs scripts et leurs tests : il n'y a rien à maintenir en double. Chaque bloc garde la page en texte brut (réglage *Parse body : Text*). En mode *Auto*, Postman de bureau passe la page HTML à son analyseur, qui refuse les `</br>` écrits par Planastre (« Unpaired tag can not be used as closing tag »).

| Flow | Scénario de la collection | Blocs |
|---|---|---|
| Connexion | 01 Connexion | 6 |
| Consultation | 02 Consultation | 8 |
| Besoin 4 - Ecraser | 03 / 1 Confirmation puis Écraser | 7 |
| Besoin 4 - Completer | 03 / 2 Compléter | 7 |
| Besoin 4 - Annuler | 03 / 3 Annuler | 7 |
| Besoin 4 - Jour valide garde | 03 / 4 Le jour validé est gardé | 13 |
| Besoin 4 - Responsable validation auto | 03 / 5 Responsable - validation automatique | 13 |
| Besoin 4 - Supprimer absence validee | 03 / 6 Supprimer sa propre absence validée | 12 |
| Planning - Lettre au planning | 04 / 1 Lettre au planning | 9 |
| Planning - Absent sans astreinte | 04 / 2 Une personne absente n'est pas d'astreinte | 7 |
| Planning - TMA sans personne | 04 / 3 TMA sans personne (Pbastreintes) | 10 |

Les Flows se lancent avec l'environnement « Planastre - Flows », sur le serveur local : voir l'étape 5 de « Ouvrir la collection dans Postman de bureau » dans [PREMIER-LANCEMENT.md](PREMIER-LANCEMENT.md).

**Pourquoi un environnement à part :** dans un Flow, chaque bloc est lancé comme un passage séparé de la collection, limité à une requête, et part donc sans les cookies du bloc précédent. Le script commun envoie alors `Cookie: PHPSESSID={{session_flux}}` quand l'environnement contient `session_flux` : tous les blocs partagent la même session PHP. Les autres environnements n'ont pas cette variable, et les passages de la collection ne changent pas.

## Pour les programmeurs

- **Format :** collection Postman v3, un fichier YAML par requête. Le numéro en tête du nom de fichier donne l'ordre d'exécution, comme le champ `order`. Les scripts communs sont dans `collections/Planastre v1/.resources/definition.yaml` :
  - avant chaque requête, calcul des jours de référence : du lundi au vendredi d'une semaine située environ trois semaines plus tard, avec le même calcul que `CasDeTest::jourDeReference`. Pour le mardi, par exemple, on obtient `{{mardi}}` (AAAA-MM-JJ), `{{mardi_affiche}}` (JJ-MM-AAAA), `{{mardi_jour}}`, `{{mardi_mois}}` et `{{mardi_annee}}` ;
  - après chaque réponse, préparation de variables lues par les tests :
    - `{{page}}` : le texte de la page ;
    - `{{lignes}}` : les lignes de la liste affichée ;
    - `{{recapitulatif}}` : les lignes du récapitulatif après une saisie.
- **Encodage :** les pages sont en UTF-8, mais l'en-tête HTTP annonce `iso-8859-1`. Le script commun relit donc le corps brut en UTF-8. Dans un test, il faut lire `pm.variables.get('page')`, et non `pm.response.text()` : sinon, « Congés » devient « CongÃ©s ».
- **Session :** un seul cookie de session est gardé pendant tout le passage. Pour changer de compte, il faut d'abord se déconnecter (« Se déconnecter », puis « Se connecter (...) ») : se connecter par-dessus une session ouverte garde l'ancien compte. Dans les Flows, la session est fixée par `session_flux` (voir [Flows](#flows)). Une requête ne doit donc pas dépendre d'une variable posée par la requête précédente : si elle a besoin d'une valeur de la page précédente, elle la relit elle-même. C'est le cas de « Cliquer sur « Supprimer » », qui relit le lien dans la liste avant le clic.
- **Ajouter un scénario :** créer un sous-dossier dans 03 ou 04, sous lequel le garde-fou s'applique automatiquement. Le faire commencer par « Remettre les données de départ », puis se déconnecter et se connecter avec le compte voulu. Les comptes de test sont décrits dans [tests/donnees/jeu-de-donnees.sql](../tests/donnees/jeu-de-donnees.sql).
- **Vérifier les fichiers :** `postman collection lint "postman/collections/Planastre v1"` et `postman environment lint postman/environments`.

## État au 21/12/2026

- **Fichiers vérifiés :** `postman collection lint` et `postman environment lint` (CLI Postman 1.102.0) ne trouvent aucune erreur ni aucun avertissement.
- **Lancement sur le serveur local (v1.56) :** les 99 requêtes ont été lancées, avec 261 assertions et 0 échec. Ce total correspond à 2 contrôles communs par requête, plus 63 tests propres aux requêtes : aucun test n'a donc été sauté.
- **Garde-fou :** les dossiers 03 et 04 ont été lancés avec `ecritures_autorisees` différent de `oui`. Les 85 requêtes ont été refusées, et le serveur n'en a reçu aucune.
- **Site de test :** pas encore lancé avec Postman.
- **Postman Flows :** les 11 Flows sont créés, avec 99 blocs, un par requête de la collection.
  - Postman de bureau : trois Flows ont été lancés avec « Planastre - Flows » : « Connexion », « Besoin 4 - Supprimer absence validee » et « Planning - TMA sans personne ». Tous leurs blocs sont passés au vert. Les 8 autres Flows n'ont pas encore été lancés dans l'application.
  - Simulation en ligne de commande : chaque bloc a été rejoué par un passage séparé de `postman collection run`, sans cookies partagés, comme le fait un Flow. Les 99 blocs des 11 Flows sont passés.
  - Essai témoin : le même Flow « Connexion » avec « Planastre - Local », donc sans `session_flux`. Il échoue au bloc 5 (« La connexion est ouverte »), comme attendu.
  - `postman flows run` n'a pas été lancé : la commande demande un compte Postman connecté.
- **Après l'ajout des Flows :** la collection complète lancée avec « Planastre - Local » donne toujours 99 requêtes, 261 assertions et 0 échec. Le garde-fou refuse toujours les 85 requêtes des dossiers 03 et 04 hors serveur local, y compris la relecture du lien « Supprimer ».
