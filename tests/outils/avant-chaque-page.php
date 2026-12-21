<?php
// Exécuté par le site de test avant chaque page (option auto_prepend_file). Jamais utilisé sur le vrai site.

// Contrôle de sécurité au démarrage : quelle base répond à la connexion de l'application ?
if (isset($_SERVER['HTTP_X_BASE_UTILISEE'])) {
    $base = new PDO('mysql:host=localhost;dbname=planastre_db;charset=utf8', 'planastre_user', '');
    exit($base->query('SELECT @@datadir')->fetchColumn());
}

// Remise des données de départ (jeu-de-donnees.sql), demandée par la collection Postman au début de chaque scénario.
// Ce fichier n'est chargé que par le serveur de test : l'en-tête n'a aucun effet sur le vrai site.
if (isset($_SERVER['HTTP_X_REINITIALISER'])) {
    $base = new PDO('mysql:host=localhost;dbname=planastre_db;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    // Garde-fou : on n'efface que la base temporaire créée par ServeurDeTest
    if (!preg_match('#/planastre-tests-[0-9a-f]{8}/base/?$#', $base->query('SELECT @@datadir')->fetchColumn())) {
        http_response_code(500);
        exit('ARRÊT : ce serveur n\'utilise pas la base de test, rien n\'a été effacé.');
    }
    $requete = $base->query(file_get_contents(__DIR__ . '/../donnees/jeu-de-donnees.sql'));
    while ($requete->nextRowset()); // sans cette boucle, PDO ignore les erreurs à partir de la deuxième requête
    exit('Données de départ remises.');
}

// Mesure des lignes exécutées, lue ensuite par tests/couverture.php
if (getenv('COUVERTURE')) {
    \pcov\start();
    register_shutdown_function(function () {
        \pcov\stop();
        $lignes = \pcov\collect(\pcov\inclusive, array_filter(get_included_files(), fn ($f) => !str_contains($f, '/tests/')));
        file_put_contents(getenv('COUVERTURE') . '/' . uniqid('', true) . '.json', json_encode($lignes));
    });
}
