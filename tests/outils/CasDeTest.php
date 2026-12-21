<?php
use PHPUnit\Framework\TestCase;

/** Base commune des tests de pages : données remises à zéro avant chaque test, et gestes courants. */
abstract class CasDeTest extends TestCase
{
    /** Comptes de tests/donnees/jeu-de-donnees.sql */
    protected const MOTS_DE_PASSE = [
        'CHEF' => 'mdp-chef',       // rôle ADMIN
        'MARTIN' => 'mdp-martin',   // rôle UTILISATEUR
        'DUPONT' => 'mdp-dupont',   // rôle UTILISATEUR
        'VISITE' => 'mdp-visite',   // rôle VISITEUR
        'DURAND' => 'mdp-durand',   // rôle UTILISATEUR
    ];

    /** Comment chaque compte est nommé dans les titres et les messages des tests, avec son rôle. */
    private const PRESENTATIONS = [
        '' => 'un visiteur non connecté',
        'CHEF' => 'CHEF (administrateur)',
        'MARTIN' => 'MARTIN (utilisateur)',
        'DUPONT' => 'DUPONT (utilisateur, responsable de la TMA BETA)',
        'VISITE' => 'VISITE (visiteur avec compte)',
        'DURAND' => 'DURAND (utilisateur)',
    ];

    /** Nom du compte suivi de son rôle, par exemple "MARTIN (utilisateur)" ; chaîne vide : "un visiteur non connecté". */
    protected static function qui(string $nom): string
    {
        return self::PRESENTATIONS[$nom];
    }

    /**
     * Date (AAAA-MM-JJ) d'un jour de la semaine de référence du jeu de données :
     * 'lundi' à 'dimanche'. Le lundi est entre J+15 et J+21. Mercredi : jour férié. Jeudi : ALPHA fermée.
     */
    protected static function jourDeReference(string $jour): string
    {
        $decalage = array_search($jour, ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'], true);
        return date('Y-m-d', strtotime('today +' . (22 - (int) date('N') + $decalage) . ' days'));
    }

    protected function setUp(): void
    {
        ServeurDeTest::reinitialiserDonnees();
        ServeurDeTest::erreursPhp(); // vide le journal
    }

    /**
     * Vérifie une règle. Si elle n'est pas respectée, le test échoue avec un message lisible par tous :
     * le problème, puis ce qui était attendu, puis ce qui a été constaté.
     * Les messages commencent par FAILLE (faille de sécurité) ou ÉCHEC (autre problème).
     */
    protected function verifier(bool $respectee, string $probleme, string $attendu, string $constate): void
    {
        if (!$respectee) {
            $this->fail("$probleme\nAttendu : $attendu\nConstaté : $constate\nVérifié dans : " . self::ligneDuTest());
        }
        $this->addToAssertionCount(1);
    }

    /** Fichier et ligne du test qui a appelé verifier(), pour ne pas renvoyer vers cet outil commun. */
    private static function ligneDuTest(): string
    {
        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $appel) {
            if (isset($appel['file']) && $appel['file'] !== __FILE__) {
                return str_replace(dirname(__DIR__, 2) . '/', '', $appel['file']) . ':' . $appel['line'];
            }
        }
        return '?';
    }

    /** Vérifie qu'une liste (par exemple les entrées d'un menu) est exactement celle attendue, dans le même ordre. */
    protected function verifierListe(array $attendue, array $constatee, string $probleme): void
    {
        $this->verifier($attendue === $constatee, $probleme, implode(', ', $attendue), implode(', ', $constatee) ?: '(liste vide)');
    }

    /** Navigateur connecté avec ce compte ; chaîne vide : visiteur non connecté. */
    protected function navigateurDe(string $nom): Navigateur
    {
        $navigateur = new Navigateur();
        if ($nom !== '') {
            $this->seConnecter($navigateur, $nom, self::MOTS_DE_PASSE[$nom]);
            $compte = $this->compteConnecte($navigateur);
            $this->verifier($compte === $nom, "ÉCHEC DE PRÉPARATION : le compte de test " . self::qui($nom) . " n'a pas pu se connecter.",
                "connecté en tant que $nom", $compte === null ? 'personne n\'est connecté' : "connecté en tant que $compte");
        }
        return $navigateur;
    }

    protected function peutSeConnecter(string $nom, string $motDePasse): bool
    {
        $navigateur = new Navigateur();
        $this->seConnecter($navigateur, $nom, $motDePasse);
        return $this->compteConnecte($navigateur) === $nom;
    }

    protected function seConnecter(Navigateur $navigateur, string $nom, string $motDePasse): string
    {
        return $navigateur->envoyer('index.php', ['type' => 'identification', 'LOGIN' => $nom, 'MDP' => $motDePasse]);
    }

    /** Nom affiché dans le lien "Déconnexion (NOM)" du menu, ou null si personne n'est connecté. */
    protected function compteConnecte(Navigateur $navigateur): ?string
    {
        return preg_match('/Déconnexion \((.*?)\)/u', $navigateur->ouvrir('index.php'), $trouve) ? $trouve[1] : null;
    }

    /** Libellés du menu, dans l'ordre affiché, sans le lien de déconnexion. */
    protected function menu(string $html): array
    {
        preg_match_all("#<li[^>]*><a href='\./(?!index\.php\?LOGOUT)[^']*'><span[^>]*></span>&nbsp;([^<]*)</a></li>#u", $html, $trouve);
        return $trouve[1];
    }

    /** HTML de la première ligne de tableau contenant toutes ces valeurs, chacune seule dans une cellule, ou null. */
    protected function ligne(string $html, string ...$valeurs): ?string
    {
        foreach (preg_split('/<tr\b/i', $html) as $ligne) {
            preg_match_all('#<td[^>]*>(.*?)</td>#is', $ligne, $trouve);
            $cellules = array_map(fn ($c) => preg_replace('/^[\s\x{A0}]+|[\s\x{A0}]+$/u', '', html_entity_decode(strip_tags($c))), $trouve[1]);
            if (!array_diff($valeurs, $cellules)) {
                return $ligne;
            }
        }
        return null;
    }

    /**
     * Pose une absence avec le formulaire de la page Absences, comme le ferait la personne connectée.
     * $jours : jours de la semaine cochés (lun, mar, mer, jeu, ven). Renvoie la page affichée après l'envoi.
     */
    protected function poserAbsence(Navigateur $navigateur, string $nom, string $debut, string $fin, string $type = 'Congés',
        bool $matin = true, bool $apresMidi = true, array $jours = ['lun', 'mar', 'mer', 'jeu', 'ven'], string $commentaire = ''): string
    {
        return $navigateur->envoyer('absence.php', [
            'type' => 'creation', 'NOM' => $nom, 'TYPE_ABS' => $type, 'VALID_ABS' => '0', 'SAISI_PAR' => $nom,
            'MATIN' => $matin ? '1' : '0', 'APRES_MIDI' => $apresMidi ? '1' : '0', 'COMMENTAIRE' => $commentaire,
        ] + array_fill_keys($jours, 'on') + $this->champDate('dateDebut', strtotime($debut)) + $this->champDate('dateFin', strtotime($fin)));
    }

    /** Les trois listes jour, mois, année d'un champ date, et son champ caché vide. */
    protected function champDate(string $champ, int $date): array
    {
        return [$champ => '', "{$champ}_jour" => date('d', $date), "{$champ}_mois" => date('m', $date), "{$champ}_annee" => date('Y', $date)];
    }

    /**
     * Lignes d'une liste (pages Absences, Pbastreintes...), chacune sous la forme colonne => valeur brute.
     * Les valeurs sont lues dans les liens de filtre rapide de chaque cellule : les dates y sont au format AAAA-MM-JJ.
     * La liste est affichée deux fois dans la page (entête fixe) : les doublons sont retirés.
     */
    protected function lignesDeListe(string $html): array
    {
        $lignes = [];
        foreach (preg_split('/<tr\b/i', $html) as $ligne) {
            preg_match_all('/filtrerapide&(?:amp;)?([A-Za-z_]+)=([^\'"]*)/', $ligne, $trouve, PREG_SET_ORDER);
            $valeurs = [];
            foreach ($trouve as [, $colonne, $valeur]) {
                $valeurs[$colonne] = html_entity_decode($valeur);
            }
            if ($valeurs) {
                $lignes[serialize($valeurs)] = $valeurs;
            }
        }
        return array_values($lignes);
    }

    /** Dates (AAAA-MM-JJ) des absences de cette personne, vues par l'administrateur, triées. */
    protected function datesDAbsence(string $nom): array
    {
        $dates = [];
        foreach ($this->lignesDeListe($this->navigateurDe('CHEF')->ouvrir('absence.php')) as $ligne) {
            if ($ligne['NOM'] === $nom) {
                $dates[] = $ligne['DATE_ABS'];
            }
        }
        sort($dates);
        return $dates;
    }
}
