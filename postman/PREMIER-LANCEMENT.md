# Premier lancement de la collection Postman

Ces étapes installent l'outil Postman en ligne de commande, vérifient les fichiers, puis lancent la collection sur le serveur de test local. Il faut les suivre une fois, sur une machine Debian qui a déjà les outils des tests PHPUnit (voir [tests/README.md](../tests/README.md)).

Pour les lancements suivants, les étapes 3 à 5 suffisent. Le reste du fonctionnement est expliqué dans [README.md](README.md).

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

## En cas d'échec

- Garder la sortie des étapes 2 et 4 : avertissements de lint, tableau final et tests en échec.
- Si les messages contiennent des accents abîmés, par exemple « CongÃ©s », ou un texte introuvable alors qu'il s'affiche dans la page, le problème vient probablement de la relecture de la page en UTF-8. Elle se trouve dans le script commun de `collections/Planastre v1/.resources/definition.yaml` (voir « Encodage » dans [README.md](README.md)).
- `ÉCHEC DE PRÉPARATION : le serveur n'a pas remis les données de départ` : le serveur local n'est pas lancé, ou il tourne sur un autre port que celui de `base_url`.
