<?php
require_once __DIR__ . '/../outils/CasDeTest.php';

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/** Comportements d'écran ajoutés après la v1.56 : choix de la période, confirmations, messages et listes. */
final class InterfaceTest extends CasDeTest
{
    #[DataProvider('plannings')]
    #[TestDox('$_dataName')]
    public function testLesTroisPlanningsOntLesMemesPeriodes(string $page): void
    {
        $chef = $this->navigateurDe('CHEF');

        foreach (['' => '3 mois', 'mois' => 'Mois', '6mois' => '6 mois', 'semaine' => '3 mois', '2mois' => '3 mois'] as $demande => $attendue) {
            $html = $chef->ouvrir($page . ($demande === '' ? '' : "?plage=$demande"));
            $bloc = preg_match('#<span class="plage-bloc plage-choix">(.*?)</span>#s', $html, $trouve) ? $trouve[1] : '';
            preg_match_all('#<a [^>]*>([^<]*)</a>#', $bloc, $choix);
            $actif = preg_match('#class="actif">([^<]*)</a>#', $bloc, $a) ? $a[1] : '(aucune)';

            $this->verifierListe(['Mois', '3 mois', '6 mois'], $choix[1], "ÉCHEC : la page $page ne propose pas les bonnes périodes.");
            $this->verifier($actif === $attendue, "ÉCHEC : la page $page n'affiche pas la bonne période pour l'adresse « plage=$demande ».",
                $attendue, $actif);
        }
    }

    public static function plannings(): iterable
    {
        yield 'Accueil : mois, 3 mois (par défaut) ou 6 mois' => ['index.php'];
        yield 'Attributions : mois, 3 mois (par défaut) ou 6 mois' => ['attributions.php'];
        yield 'Astreintes : mois, 3 mois (par défaut) ou 6 mois' => ['astreintes.php'];
    }

    #[TestDox('Une confirmation est demandée avant de valider ou de supprimer une absence')]
    public function testUneConfirmationEstDemandeeSurLesAbsences(): void
    {
        $html = $this->navigateurDe('CHEF')->ouvrir('absence.php');

        foreach (['valider' => 'Valider cette absence ?', 'suppression' => 'Supprimer cette absence ?'] as $action => $question) {
            preg_match_all("#<a[^>]*href='absence\.php\?$action&[^>]*>#", $html, $liens);
            $sans = array_filter($liens[0], fn ($lien) => !str_contains($lien, "return confirm('$question')"));
            $this->verifier($liens[0] !== [] && $sans === [], "ÉCHEC : un lien « $action » de la liste des absences agit sans demander confirmation.",
                "la question « $question » sur chaque lien", $liens[0] === [] ? 'aucun lien' : count($sans) . ' lien(s) sans question');
        }
        $this->verifier(str_contains($html, "onsubmit=\"return confirm('Supprimer les absences de cette période ?');\""),
            'ÉCHEC : la suppression par période agit sans demander confirmation.', 'une question avant l\'envoi du formulaire', 'aucune question');
    }

    #[TestDox('Le formulaire de saisie d\'une absence a un bouton « Créer » en bleu et un bouton « Annuler »')]
    public function testLeFormulaireDAbsenceAUnBoutonAnnuler(): void
    {
        $html = $this->navigateurDe('MARTIN')->ouvrir('absence.php');

        $this->verifier((bool) preg_match("#<button class='btn btn-large btn-primary'[^>]*type='submit'>Créer</button>#u", $html),
            'ÉCHEC : le bouton « Créer » n\'est pas en bleu.', 'un bouton « Créer » bleu', 'pas ce bouton');
        $this->verifier((bool) preg_match("#<button[^>]*type='button'[^>]*>Annuler</button>#u", $html),
            'ÉCHEC : le formulaire de saisie n\'a pas de bouton « Annuler ».', 'un bouton « Annuler » qui n\'envoie rien', 'pas ce bouton');
    }

    #[TestDox('MARTIN (utilisateur) saisit une période sans aucun des jours cochés : il est prévenu, et peut fermer le message')]
    public function testUnePeriodeSansJourCocheEstSignalee(): void
    {
        $lundi = self::jourDeReference('lundi');

        $reponse = html_entity_decode($this->poserAbsence($this->navigateurDe('MARTIN'), 'MARTIN', $lundi, $lundi, jours: ['mar']), ENT_QUOTES);

        $message = 'La période ne contient aucun des jours cochés, rien n\'a été ajouté.';
        $this->verifier(str_contains($reponse, $message), 'ÉCHEC : ' . self::qui('MARTIN') . ' n\'est pas prévenu qu\'aucun jour coché n\'est dans la période.',
            "le message « $message »", 'pas ce message');
        $this->verifier((bool) preg_match("#<div class='alert alert-info'[^>]*>\s*<button type='button' class='close'#", $reponse),
            'ÉCHEC : le message ne peut pas être fermé.', 'un bouton de fermeture dans le message', 'pas de bouton');
        $this->verifier(!in_array($lundi, $this->datesDAbsence('MARTIN'), true), 'ÉCHEC : une absence a été enregistrée.',
            "aucune absence le $lundi", 'une absence ce jour-là');
    }

    #[DataProvider('listes')]
    #[TestDox('$_dataName')]
    public function testLaListeNaQuUneLigneDEntetes(string $page, string $colonne): void
    {
        $html = $this->navigateurDe('CHEF')->ouvrir($page);

        $nombre = preg_match_all("#<th[^>]*>$colonne</th>#", $html);
        $this->verifier($nombre === 1, "ÉCHEC : la liste de la page $page n'est pas faite d'un seul tableau (entêtes et données peuvent se décaler).",
            "une colonne « $colonne »", "$nombre colonne(s) « $colonne »");
        $this->verifier(str_contains($html, "class='liste-scroll'"), "ÉCHEC : la liste de la page $page n'a pas sa zone de défilement.",
            'une zone de défilement avec bordure', 'pas de zone');
    }

    public static function listes(): iterable
    {
        yield 'Liste des absences : une seule ligne d\'entêtes' => ['absence.php', 'DATE_ABS'];
        yield 'Liste des utilisateurs : une seule ligne d\'entêtes' => ['utilisateur.php', 'NOM'];
        yield 'Liste des TMA : une seule ligne d\'entêtes' => ['tma.php', 'LOGICIEL'];
    }

    #[TestDox('CHEF (administrateur) supprime une TMA : le message et le lien « Télécharger l\'historique » ne se chevauchent pas')]
    public function testLeMessageDeSuppressionDUneTmaResteLisible(): void
    {
        $chef = $this->navigateurDe('CHEF');
        $confirmation = $chef->ouvrir('tma.php?suppression&TMA=BETA');
        preg_match_all("#name='attendu\[(\w+)\]' value='(\d+)'#", $confirmation, $comptes);

        $reponse = $chef->envoyer('tma.php', ['type' => 'suppression_tma', 'TMA' => 'BETA', 'export' => '1',
            'attendu' => array_combine($comptes[1], $comptes[2])]);

        // La feuille de style met un interligne de 0 sur toute la page : le panneau doit fixer le sien
        $this->verifier((bool) preg_match('#<div style=\'[^\']*line-height:\d+px[^\']*\'>La TMA BETA a été supprimée\.<br><a [^>]*>Télécharger l\'historique</a>#u', $reponse),
            'ÉCHEC : après la suppression de la TMA BETA, le message et le lien peuvent se superposer.',
            'le message puis le lien, dans un panneau avec son interligne', 'panneau absent ou sans interligne');
    }

    #[TestDox('La liste Pbastreintes, calculée, n\'a pas de boutons Créer, Modifier ni Supprimer')]
    public function testPbastreintesNaPasDeBoutonsDAction(): void
    {
        $mardi = self::jourDeReference('mardi');
        foreach (['MARTIN', 'DUPONT'] as $nom) { // les deux seules personnes de la TMA ALPHA
            $this->poserAbsence($this->navigateurDe($nom), $nom, $mardi, $mardi);
        }

        $html = $this->navigateurDe('CHEF')->ouvrir('Pbastreintes.php');

        $this->verifier($this->lignesDeListe($html) !== [], 'ÉCHEC DE PRÉPARATION : la liste Pbastreintes est vide.',
            'au moins une ligne', 'aucune ligne');
        preg_match_all('#>(ACTIONS|Créer|Modifier|Supprimer)\b#u', $html, $trouves);
        $this->verifier($trouves[1] === [], 'ÉCHEC : la liste Pbastreintes propose des boutons qui ne font rien.',
            'aucune colonne ACTIONS', implode(', ', array_unique($trouves[1])));
    }
}
