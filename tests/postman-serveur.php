<?php
/**
 * Démarre le serveur de test local pour la collection Postman (dossier postman/).
 *
 * Même serveur que PHPUnit : base MariaDB temporaire avec le jeu de données de tests/donnees,
 * et serveur web PHP sur l'application. Rien n'est écrit dans la vraie base.
 *
 * Usage : php tests/postman-serveur.php [port]     (port 8099 par défaut)
 * Arrêt : Ctrl-C. La base temporaire est alors arrêtée et effacée.
 */
require __DIR__ . '/outils/ServeurDeTest.php';

$port = (int) ($argv[1] ?? 8099);

// Ctrl-C : sortir proprement, pour que ServeurDeTest::arreter() (fonction de fin) arrête la base et le site
pcntl_async_signals(true);
foreach ([SIGINT, SIGTERM] as $signal) {
    pcntl_signal($signal, fn () => exit(0));
}

ServeurDeTest::demarrer($port);
ServeurDeTest::reinitialiserDonnees();

echo "Serveur de test prêt : http://" . ServeurDeTest::adresse() . "/\n";
echo "Dans Postman, choisir l'environnement « Planastre - Local ». Ctrl-C pour arrêter.\n";

while (true) {
    sleep(60);
}
