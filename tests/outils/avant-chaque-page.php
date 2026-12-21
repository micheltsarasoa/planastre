<?php
// Exécuté par le site de test avant chaque page (option auto_prepend_file). Jamais utilisé sur le vrai site.

// Contrôle de sécurité au démarrage : quelle base répond à la connexion de l'application ?
if (isset($_SERVER['HTTP_X_BASE_UTILISEE'])) {
    $base = new PDO('mysql:host=localhost;dbname=planastre_db;charset=utf8', 'planastre_user', '');
    exit($base->query('SELECT @@datadir')->fetchColumn());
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
