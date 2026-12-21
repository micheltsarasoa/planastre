<?php
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Astreintes (page Astreintes) et jours sans personne disponible (page Pbastreintes).
 *
 * Règle : pour chaque TMA et chaque jour ouvré, les personnes disponibles sont celles affectées à la TMA
 * et sans absence ce jour-là, par ordre de niveau. Données de départ : ALPHA = MARTIN (niveau 1), DUPONT (2) ;
 * BETA = DUPONT (1), DURAND (2). Semaine de référence : mercredi férié, jeudi ALPHA fermée.
 */
final class AstreintesTest extends CasDeTest
{
    #[TestDox('Un jour ordinaire, chaque TMA liste ses personnes par ordre de niveau')]
    public function testUnJourOrdinaire(): void
    {
        $this->verifierAstreintes('lundi', ['ALPHA' => 'MARTIN-1/DUPONT-2', 'BETA' => 'DUPONT-1/DURAND-2']);
    }

    #[TestDox('Une personne absente n\'est pas proposée')]
    public function testUnePersonneAbsenteNEstPasProposee(): void
    {
        $this->absents(['MARTIN'], 'mardi');

        $this->verifierAstreintes('mardi', ['ALPHA' => 'DUPONT-2', 'BETA' => 'DUPONT-1/DURAND-2']);
    }

    #[TestDox('Une absence d\'une demi-journée retire la personne de toute la journée (règle de la v1)')]
    public function testUneDemiJourneeRetireToutLeJour(): void
    {
        $this->absents(['DUPONT'], 'mardi', apresMidi: false);

        $this->verifierAstreintes('mardi', ['ALPHA' => 'MARTIN-1', 'BETA' => 'DURAND-2']);
    }

    #[TestDox('Une TMA dont toutes les personnes sont absentes est signalée « personne de disponible »')]
    public function testPersonneDeDisponible(): void
    {
        $this->absents(['MARTIN', 'DUPONT'], 'lundi');

        $this->verifierAstreintes('lundi', ['ALPHA' => 'personne de disponible', 'BETA' => 'DURAND-2']);
    }

    #[DataProvider('joursFermes')]
    #[TestDox('Pas d\'astreinte : $_dataName')]
    public function testLesJoursFermes(string $jour, array $attendu): void
    {
        $this->verifierAstreintes($jour, $attendu);
    }

    public static function joursFermes(): iterable
    {
        yield 'le samedi' => ['samedi', ['ALPHA' => 'fermé', 'BETA' => 'fermé']];
        yield 'le dimanche' => ['dimanche', ['ALPHA' => 'fermé', 'BETA' => 'fermé']];
        yield 'un jour férié' => ['mercredi', ['ALPHA' => 'fermé', 'BETA' => 'fermé']];
        yield 'un jour de fermeture de la TMA, pour cette TMA seulement' => ['jeudi', ['ALPHA' => 'TMA fermée', 'BETA' => 'DUPONT-1/DURAND-2']];
    }

    #[TestDox('Pbastreintes : sans absence, aucune TMA n\'est signalée')]
    public function testSansAbsenceAucunJourSansPersonne(): void
    {
        $this->verifierJoursSansPersonne([]);
    }

    #[TestDox('Pbastreintes : une TMA sans personne disponible est signalée le matin et l\'après-midi')]
    public function testUneJourneeSansPersonne(): void
    {
        $this->absents(['MARTIN', 'DUPONT'], 'lundi');

        $this->verifierJoursSansPersonne([['lundi', 'AM', 'ALPHA'], ['lundi', 'PM', 'ALPHA']]);
    }

    #[TestDox('Pbastreintes : une absence du matin ne signale que le matin')]
    public function testUneDemiJourneeSansPersonne(): void
    {
        $this->absents(['MARTIN', 'DUPONT'], 'mardi', apresMidi: false);

        $this->verifierJoursSansPersonne([['mardi', 'AM', 'ALPHA']]);
    }

    #[TestDox('Pbastreintes : les jours fériés et les jours de fermeture de la TMA ne sont pas signalés')]
    public function testLesJoursFermesNeSontPasSignales(): void
    {
        $this->absents(['MARTIN', 'DUPONT'], 'lundi', 'vendredi');

        $this->verifierJoursSansPersonne([['lundi', 'AM', 'ALPHA'], ['lundi', 'PM', 'ALPHA'], ['mardi', 'AM', 'ALPHA'],
            ['mardi', 'PM', 'ALPHA'], ['vendredi', 'AM', 'ALPHA'], ['vendredi', 'PM', 'ALPHA']]);
    }

    /** Ces personnes posent elles-mêmes une absence (Congés) sur ces jours de la semaine de référence. */
    private function absents(array $noms, string $debut, ?string $fin = null, bool $apresMidi = true): void
    {
        foreach ($noms as $nom) {
            $this->poserAbsence($this->navigateurDe($nom), $nom, self::jourDeReference($debut), self::jourDeReference($fin ?? $debut), apresMidi: $apresMidi);
        }
    }

    private function verifierAstreintes(string $jour, array $attendu): void
    {
        $date = self::jourDeReference($jour);
        $page = $this->navigateurDe('CHEF')->ouvrir('astreintes.php?plage=mois&date=' . $date);
        $constate = [];
        foreach (array_keys($attendu) as $tma) {
            $constate[$tma] = $this->caseDAstreinte($page, $tma, $date);
        }
        $this->verifier($constate === $attendu, "ÉCHEC : les astreintes du $jour " . date('d/m/Y', strtotime($date)) . ' ne sont pas celles attendues.',
            self::enTexte($attendu), self::enTexte($constate));
    }

    /**
     * Contenu de la case d'une TMA pour un jour, sur la page Astreintes affichée au mois :
     * la liste NOM-NIVEAU, « fermé » (week-end ou férié), « TMA fermée » ou « personne de disponible ».
     */
    private function caseDAstreinte(string $page, string $tma, string $date): string
    {
        foreach (preg_split('/<tr\b/i', $page) as $ligne) {
            if (preg_match('#planning-nom">' . preg_quote($tma, '#') . '</th>#', $ligne)) {
                preg_match_all('#<td([^>]*)>#', $ligne, $cellules);
                $numero = (int) date('j', strtotime($date)) - 1; // une case par jour, depuis le 1er du mois
                $attributs = $cellules[1][$numero] ?? '';
                return match (true) {
                    str_contains($attributs, 'planning-we-td') => 'fermé',
                    str_contains($attributs, ': fermé"') => 'TMA fermée',
                    str_contains($attributs, '#FC4120') => 'personne de disponible',
                    (bool) preg_match('# : ([^"]*)"#', $attributs, $liste) => html_entity_decode($liste[1]),
                    default => '(case introuvable)',
                };
            }
        }
        return '(TMA absente de la page)';
    }

    /** Vérifie la liste de Pbastreintes : [jour de la semaine de référence, AM ou PM, TMA], dans l'ordre affiché. */
    private function verifierJoursSansPersonne(array $attendus): void
    {
        $attendu = array_map(fn ($l) => self::jourDeReference($l[0]) . " {$l[1]} {$l[2]}", $attendus);
        $constate = array_map(fn ($l) => "{$l['JOUR']} {$l['DemiJour']} {$l['TMA']}",
            $this->lignesDeListe($this->navigateurDe('CHEF')->ouvrir('Pbastreintes.php')));
        $this->verifier($constate === $attendu, "ÉCHEC : la liste des demi-journées sans personne disponible n'est pas celle attendue.",
            implode(', ', $attendu) ?: '(liste vide)', implode(', ', $constate) ?: '(liste vide)');
    }

    private static function enTexte(array $cases): string
    {
        return implode(', ', array_map(fn ($tma, $contenu) => "$tma : $contenu", array_keys($cases), $cases));
    }
}
