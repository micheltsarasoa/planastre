# Tests de Planastre

Ces tests ouvrent les pages de l'application comme le ferait un navigateur, et vérifient ce qui s'affiche et ce qui est enregistré.

La liste des comportements vérifiés, et leur état sur la v1.57, est dans [CATALOGUE.md](CATALOGUE.md). Elle sert aussi de cahier de recette pour la v2.

À ce jour, 36 tests échouent : ce sont des failles connues de la v1, volontairement non corrigées (décision du 21/12/2026, une v2 est prévue sur une autre technologie). Dans un pipeline, ne lancer ces tests que si l'on attend leur réussite.

## Lancer les tests

Outils nécessaires sur Debian : `sudo apt install phpunit php-pcov php8.4-xml php8.4-curl`

Dans un terminal, depuis la racine du dépôt :

```
cd /home/planastreadmin/projects/planastre_legacy
phpunit
```

Le lancement dure quelques secondes. Chaque test réussi affiche un point, chaque échec un `F`, puis le détail des échecs. Aujourd'hui, la dernière ligne indique `Tests: 156, ... Failures: 36` : ces 36 échecs sont les failles connues décrites plus haut.

| Commande | Effet |
|---|---|
| `phpunit` | Lance tous les tests |
| `phpunit --testdox` | Affiche chaque test sous forme de phrase, avec ✔ ou ✘ |
| `phpunit --filter Connexion` | Lance seulement les tests de connexion. Autres sujets : `Droits`, `Absence`, `Planning`, `Astreintes`, `Interface` |
| `phpunit --filter "Une action permise"` | Lance seulement les actions qui doivent être permises |
| `php tests/couverture.php` | Lance tous les tests et affiche, fichier par fichier, les lignes du code qu'ils ont exécutées |

### Lire un échec

`phpunit --testdox` est le plus lisible : chaque test est une règle, et chaque compte est nommé avec son rôle. Exemple d'échec :

```
 ✘ MARTIN (utilisateur) ne doit pas pouvoir supprimer l'absence de DUPONT
   │ FAILLE DE DROITS : MARTIN (utilisateur) a pu supprimer l'absence de DUPONT.
   │ Attendu : le serveur refuse et rien ne change
   │ Constaté : l'action a été faite
   │ Vérifié dans : tests/pages/DroitsTest.php:103
```

- **Le titre** est la règle vérifiée.
- **La première ligne** dit le problème. Elle commence par :
  - `FAILLE` ou `FAILLE DE DROITS` : un problème de sécurité ;
  - `ÉCHEC` : la fonction ne marche pas ;
  - `ÉCHEC DE PRÉPARATION` : le test lui-même n'a pas pu se mettre en place (compte de test ou données de départ). Il ne prouve alors rien sur l'application.
- **Attendu** et **Constaté** : ce qui aurait dû se passer, et ce qui s'est passé.
- **Vérifié dans** : le fichier et la ligne du test. La ligne suivante, `CasDeTest.php:44`, est l'outil commun qui affiche le message ; elle peut être ignorée.

Les comptes de test : CHEF (administrateur), MARTIN (utilisateur), DUPONT (utilisateur, responsable de la TMA BETA), DURAND (utilisateur), VISITE (visiteur avec compte). Le détail des données de départ est dans [CATALOGUE.md](CATALOGUE.md).

### Après une interruption

Si un lancement est interrompu (Ctrl+C), une base `mariadbd` peut rester active, avec un dossier `/tmp/planastre-tests-…`. Pour le vérifier :

```
pgrep -af planastre-tests
```

Si une ligne s'affiche, arrêter ce programme avec `kill <numéro>`, en reprenant le numéro affiché en début de ligne. Supprimer ensuite le dossier `/tmp/planastre-tests-…` indiqué dans cette ligne.

Les parcours principaux existent aussi sous forme de collection Postman, lancée sur ce même serveur de test : voir [postman/README.md](../postman/README.md).

## Les vraies données ne risquent rien

Chaque lancement crée une base MariaDB et un serveur web temporaires, puis les efface. Les données sont inventées et remises à zéro avant chaque test. Au démarrage, les tests vérifient quelle base l'application utilise vraiment, et s'arrêtent si ce n'est pas la base temporaire.

L'application lit son mot de passe de base dans `/etc/planastre/db-password`. Ce fichier doit exister et être lisible sur la machine de test ; son contenu n'a pas d'importance pour la base temporaire.

## Ce que contient ce dossier

| Élément | Rôle |
|---|---|
| `CATALOGUE.md` | Ce que vérifient les tests, indépendamment de l'outil |
| `pages/` | Les tests, un fichier par sujet |
| `donnees/` | Structure des tables et données inventées |
| `outils/` | Démarrage de la base et du site, navigateur simulé, gestes courants |
| `postman-serveur.php` | Démarre le même serveur de test pour la collection Postman (voir [postman/README.md](../postman/README.md)) |

## Ajouter un test

1. Écrire le test et vérifier qu'il échoue, pour la bonne raison.
2. Modifier le code jusqu'à ce qu'il réussisse.
3. Lancer tous les tests avant de valider.

Pour que les échecs restent lisibles :

- donner au test un titre en français avec `#[TestDox('...')]`. Pour un test répété sur plusieurs cas, le titre peut reprendre le nom du cas : `#[TestDox('$_dataName')]` ;
- vérifier avec `$this->verifier(condition, problème, attendu, constaté)`, ou `$this->verifierListe(...)` pour une liste, plutôt qu'avec les `assert...` de PHPUnit ;
- nommer les comptes avec `self::qui('MARTIN')`, qui ajoute le rôle.

Un test qui vérifie un refus doit avoir son équivalent permis (voir `pages/DroitsTest.php`) : sinon, une demande mal formée passerait pour un refus.
