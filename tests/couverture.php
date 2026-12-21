<?php
/**
 * Mesure les lignes de l'application exécutées par les tests.
 * Utilisation, depuis la racine du dépôt : php tests/couverture.php
 */
$application = realpath(__DIR__ . '/../planastre_legacy');
$dossier = sys_get_temp_dir() . '/planastre-couverture-' . bin2hex(random_bytes(4));
mkdir($dossier, 0700);
passthru('COUVERTURE=' . escapeshellarg($dossier) . ' phpunit --configuration ' . escapeshellarg(__DIR__ . '/../phpunit.xml') . ' --no-output', $code);

// Une ligne compte comme exécutée si au moins une page l'a exécutée
$lignes = [];
foreach (glob("$dossier/*.json") as $mesure) {
    foreach (json_decode(file_get_contents($mesure), true) as $fichier => $etats) {
        foreach ($etats as $ligne => $etat) {
            $lignes[$fichier][$ligne] = ($lignes[$fichier][$ligne] ?? false) || $etat > 0;
        }
    }
    unlink($mesure);
}
rmdir($dossier);

$afficher = function (string $nom, array $etats): void {
    $faites = count(array_filter($etats));
    printf("%5.1f %%  %4d / %4d  %s\n", $etats ? 100 * $faites / count($etats) : 0, $faites, count($etats), $nom);
};

echo $code === 0 ? "Tests réussis.\n" : "ATTENTION : des tests échouent.\n", "\nPar fichier (lignes exécutées / lignes exécutables)\n";
foreach (glob("$application/*.php") as $fichier) {
    isset($lignes[$fichier]) ? $afficher(basename($fichier), $lignes[$fichier]) : printf("%8s  %12s %s\n", '-', '', basename($fichier) . ' : jamais ouvert par les tests');
}
$afficher('TOTAL des fichiers ouverts', array_merge(...array_values($lignes)));

echo "\nMéthodes de objet.class.php non exécutées en entier\n";
chdir($application);
ob_start(); // le BOM du fichier
require "$application/objet.class.php";
ob_end_clean();
foreach ((new ReflectionClass('objet'))->getMethods() as $methode) {
    $etats = array_filter($lignes["$application/objet.class.php"] ?? [],
        fn ($ligne) => $ligne > $methode->getStartLine() && $ligne <= $methode->getEndLine(), ARRAY_FILTER_USE_KEY);
    if (in_array(false, $etats, true)) {
        $afficher($methode->getName(), $etats);
    }
}
