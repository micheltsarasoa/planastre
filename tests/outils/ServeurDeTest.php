<?php
/**
 * Lance une base MariaDB et un serveur web PHP temporaires, réservés aux tests.
 *
 * L'application est testée telle quelle, sans modifier ses fichiers : elle se connecte à
 * "localhost", et l'option PHP pdo_mysql.default_socket dirige cette connexion vers la base
 * temporaire. Si l'application atteint une autre base, les tests s'arrêtent avant d'écrire.
 */
final class ServeurDeTest
{
    public const APPLICATION = __DIR__ . '/../../planastre_legacy';

    private static string $dossier;
    private static string $adresse;
    private static PDO $base;
    private static array $processus = [];

    /** $port : 0 pour un port libre au hasard (PHPUnit), ou un port fixe (serveur lancé pour Postman). */
    public static function demarrer(int $port = 0): void
    {
        self::verifierConnexionDeLApplication();

        // Chemin court : un socket Unix est limité à 107 caractères
        self::$dossier = sys_get_temp_dir() . '/planastre-tests-' . bin2hex(random_bytes(4));
        mkdir(self::$dossier . '/sessions', 0700, true);
        register_shutdown_function([self::class, 'arreter']);

        self::demarrerBase();
        self::demarrerSite($port);
        self::verifierBaseUtilisee();
    }

    /** Remet les données de départ. Appelé avant chaque test. */
    public static function reinitialiserDonnees(): void
    {
        self::executerFichier('jeu-de-donnees.sql');
    }

    public static function adresse(): string
    {
        return self::$adresse;
    }

    /** Erreurs PHP écrites par l'application depuis le dernier appel. */
    public static function erreursPhp(): string
    {
        $journal = self::$dossier . '/php.log';
        $erreurs = is_file($journal) ? file_get_contents($journal) : '';
        file_put_contents($journal, '');
        return $erreurs;
    }

    public static function arreter(): void
    {
        foreach (array_reverse(self::$processus) as $processus) {
            proc_terminate($processus);
            proc_close($processus); // attend la fin réelle
        }
        self::$processus = [];
        // Garde-fou : on n'efface que le dossier créé par cette classe
        if (preg_match('#/planastre-tests-[0-9a-f]{8}$#', self::$dossier)) {
            exec('rm -rf -- ' . escapeshellarg(self::$dossier));
        }
    }

    /** La base réelle n'est évitée que si l'application passe par le socket de "localhost". */
    private static function verifierConnexionDeLApplication(): void
    {
        $code = file_get_contents(self::APPLICATION . '/objet.class.php');
        if (!str_contains($code, "'mysql:host=localhost;dbname=planastre_db;charset=utf8'")) {
            throw new RuntimeException("La connexion de objet.class.php a changé : vérifier que les tests restent séparés de la vraie base.");
        }
    }

    private static function demarrerBase(): void
    {
        $donnees = self::$dossier . '/base';
        exec('mariadb-install-db --no-defaults --skip-test-db --auth-root-authentication-method=normal --datadir='
            . escapeshellarg($donnees) . ' 2>&1', $sortie, $code);
        if ($code !== 0) {
            throw new RuntimeException("Création de la base de test impossible :\n" . implode("\n", $sortie));
        }
        // skip-grant-tables : la base temporaire accepte le compte de l'application, quel que soit son mot de passe
        self::lancer([
            '/usr/sbin/mariadbd', '--no-defaults', '--skip-networking', '--skip-grant-tables',
            '--datadir=' . $donnees, '--socket=' . self::socket(),
            '--innodb-buffer-pool-size=32M', '--innodb-flush-log-at-trx-commit=0',
        ], 'base.log');

        self::attendre('la base de test', function () {
            self::$base = new PDO('mysql:unix_socket=' . self::socket() . ';charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            return true;
        });
        self::$base->exec('CREATE DATABASE planastre_db CHARACTER SET latin1; USE planastre_db;');
        self::executerFichier('structure.sql');
    }

    private static function executerFichier(string $fichier): void
    {
        $requete = self::$base->query(file_get_contents(__DIR__ . '/../donnees/' . $fichier));
        // Sans cette boucle, PDO ignore les erreurs à partir de la deuxième requête
        while ($requete->nextRowset());
    }

    private static function demarrerSite(int $port): void
    {
        $libre = @stream_socket_server("tcp://127.0.0.1:$port");
        if ($libre === false) {
            throw new RuntimeException("Le port $port est déjà utilisé : arrêter l'autre serveur ou choisir un autre port.");
        }
        self::$adresse = stream_socket_get_name($libre, false);
        fclose($libre);

        $options = [
            'pdo_mysql.default_socket' => self::socket(),
            'session.save_path' => self::$dossier . '/sessions',
            'error_log' => self::$dossier . '/php.log',
            'log_errors' => '1',
            'display_errors' => '0',
            'error_reporting' => (string) E_ALL,
            'auto_prepend_file' => __DIR__ . '/avant-chaque-page.php',
            'pcov.enabled' => getenv('COUVERTURE') ? '1' : '0',
            'pcov.directory' => realpath(self::APPLICATION),
        ];
        $commande = [PHP_BINARY];
        foreach ($options as $nom => $valeur) {
            array_push($commande, '-d', "$nom=$valeur");
        }
        array_push($commande, '-S', self::$adresse, '-t', realpath(self::APPLICATION));
        self::lancer($commande, 'site.log');

        self::attendre('le site de test', fn () => (bool) @stream_socket_client('tcp://' . self::$adresse));
    }

    /** Demande au site quelle base il utilise vraiment (réponse donnée par avant-chaque-page.php). */
    private static function verifierBaseUtilisee(): void
    {
        $contexte = stream_context_create(['http' => ['header' => 'X-Base-Utilisee: 1']]);
        $utilisee = trim((string) file_get_contents('http://' . self::$adresse . '/index.php', false, $contexte));
        if (rtrim($utilisee, '/') !== self::$dossier . '/base') {
            throw new RuntimeException("ARRÊT : le site de test n'utilise pas la base de test ($utilisee).");
        }
    }

    private static function socket(): string
    {
        return self::$dossier . '/base.sock';
    }

    private static function lancer(array $commande, string $journal): void
    {
        $sortie = ['file', self::$dossier . '/' . $journal, 'a'];
        self::$processus[] = proc_open($commande, [['file', '/dev/null', 'r'], $sortie, $sortie], $tubes);
    }

    private static function attendre(string $quoi, callable $essai): void
    {
        for ($i = 0; $i < 150; $i++) {
            try {
                if ($essai()) {
                    return;
                }
            } catch (PDOException) {
                // pas encore prêt
            }
            usleep(100000);
        }
        throw new RuntimeException("Impossible de démarrer $quoi.");
    }
}
