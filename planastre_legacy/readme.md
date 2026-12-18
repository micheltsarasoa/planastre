# Planastre legacy — migration vers Debian

Au 18 décembre 2026, la base a été restaurée sur le serveur de développement et le dernier test de la page d’accueil a réussi. La bascule en production reste à effectuer.

## Environnements

| Élément | Production source | Développement cible |
| --- | --- | --- |
| Système | Windows Server 2016 | Debian 13 sur `deb13-planastre-dev` |
| Application | PHP 7 | Apache 2.4.72, PHP-FPM 8.4.28 et pilote `pdo_mysql` |
| Base de données | MySQL 5.7.14, base `planastre` | MariaDB 11.8.9, base `planastre_db` |
| Casse des noms de tables | `lower_case_table_names=1` | `lower_case_table_names=0` |

Apache sert `https://planastre-dev.groupe-spc.local/` depuis `/var/www/planastre`. Le journal d’erreurs du site se trouve dans `/var/log/apache2/planastre/error.log`.

## Données restaurées

La base `planastre` a été exportée depuis phpMyAdmin dans `planastre-legacy.sql`, puis importée dans `planastre_db` avec le compte local `planastre_user`. Les 10 tables sont en InnoDB et conservent la collation `latin1_swedish_ci`. La table `absences` contenait **17 264 lignes** lors du contrôle de recette.

## Adaptations pour PHP 8.4 et Linux

- Le constructeur de `objet.class.php` ouvre la connexion PDO avec `planastre_user` et lit son mot de passe dans `/etc/planastre/db-password`, hors du répertoire web. Cela supprime les appels de démarrage à `mcrypt`, absent de PHP-FPM sur cette cible.
- Les requêtes doivent reprendre la casse des tables restaurées. La référence à `Affectations` dans `index.php` provoquait une exception PDO 1146 et un HTTP 500. La table s’appelle `affectations`.
- Sur le serveur de développement, la suppression du BOM UTF-8 de `index.php` permet à `session_start()` de précéder toute sortie. La signature `DateTimeFr::format(string $format): string` assure la compatibilité avec la méthode parente.

## Avant le prochain déploiement

La connexion PDO et la correction de `affectations` dans `index.php` figurent déjà dans ce dossier. Au 18 décembre 2026, il reste à y reporter trois corrections du serveur de développement :

1. Harmoniser les noms de tables encore en majuscules dans `objet.class.php` et `Pbastreintes.php`, notamment `Calendrier`, `Fermetures`, `Absences` et la table `TMA` dans les jointures. Préserver les noms de colonnes et les alias.
2. Enregistrer `index.php` en UTF-8 sans BOM.
3. Mettre à jour la signature de `format()` dans `datetimefr.class.php`.

Avant la bascule, vérifier la connexion utilisateur, les plannings d’absences et d’astreintes, les accents et une saisie de test. Pour l’export final, suspendre les écritures sur la source, restaurer sur la cible et comparer les effectifs des tables avec ceux de la source au moment de la bascule.
