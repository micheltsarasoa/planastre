<?php
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Planning des absences (page d'accueil).
 *
 * Chaque case du planning est une demi-journée. Elle contient la lettre du type d'absence,
 * en minuscule tant que l'absence n'est pas validée, ou « fermé » (case grise) le week-end et les jours fériés.
 */
final class PlanningTest extends CasDeTest
{
    #[DataProvider('typesDAbsence')]
    #[TestDox('Lettre affichée pour une absence $_dataName')]
    public function testChaqueTypeDAbsenceASaLettre(string $type, bool $validee, string $lettre): void
    {
        $mardi = self::jourDeReference('mardi');
        $this->poserAbsence($this->navigateurDe('DUPONT'), 'DUPONT', $mardi, $mardi, $type);
        if ($validee) {
            $this->navigateurDe('CHEF')->ouvrir("absence.php?valider&NOM=DUPONT&DATE_ABS=$mardi");
        }

        $cases = $this->casesDe('DUPONT', $this->planningDeLaSemaine('CHEF'));

        $this->verifier(($cases["$mardi AM"] ?? null) === $lettre && ($cases["$mardi PM"] ?? null) === $lettre,
            "ÉCHEC : le planning n'affiche pas la bonne lettre pour une absence « $type » " . ($validee ? 'validée' : 'non validée') . '.',
            "« $lettre » le matin et l'après-midi", '« ' . ($cases["$mardi AM"] ?? '?') . ' » le matin, « ' . ($cases["$mardi PM"] ?? '?') . " » l'après-midi");
    }

    public static function typesDAbsence(): iterable
    {
        $lettres = ['Congés' => ['c', 'C'], 'RTT' => ['r', 'R'], 'Maladie' => ['M', 'M'], 'Mission Interne' => ['Mi', 'Mi'],
            'Mission Externe' => ['Me', 'Me'], 'Temps Partiel' => ['TP', 'TP']];
        foreach ($lettres as $type => [$nonValidee, $validee]) {
            yield "« $type » non validée : $nonValidee" => [$type, false, $nonValidee];
            yield "« $type » validée : $validee" => [$type, true, $validee];
        }
    }

    #[TestDox('Une absence du matin n\'occupe que la case du matin')]
    public function testUneAbsenceDuMatinNOccupeQueLeMatin(): void
    {
        $mardi = self::jourDeReference('mardi');
        $this->poserAbsence($this->navigateurDe('DUPONT'), 'DUPONT', $mardi, $mardi, apresMidi: false);

        $cases = $this->casesDe('DUPONT', $this->planningDeLaSemaine('CHEF'));

        $this->verifier(($cases["$mardi AM"] ?? null) === 'c' && ($cases["$mardi PM"] ?? null) === '',
            "ÉCHEC : l'absence du matin n'est pas affichée sur la seule case du matin.", "« c » le matin, case vide l'après-midi",
            '« ' . ($cases["$mardi AM"] ?? '?') . ' » le matin, « ' . ($cases["$mardi PM"] ?? '?') . " » l'après-midi");
    }

    #[TestDox('Le week-end et les jours fériés sont grisés, les autres jours sont libres')]
    public function testLeWeekEndEtLesJoursFeriesSontGrises(): void
    {
        $cases = $this->casesDe('MARTIN', $this->planningDeLaSemaine('CHEF'));

        $attendu = [];
        foreach (['lundi' => '', 'mardi' => '', 'mercredi' => 'fermé', 'jeudi' => '', 'vendredi' => '', 'samedi' => 'fermé', 'dimanche' => 'fermé'] as $jour => $contenu) {
            $attendu[self::jourDeReference($jour) . ' AM'] = $contenu;
            $attendu[self::jourDeReference($jour) . ' PM'] = $contenu;
        }
        $this->verifier($cases === $attendu, 'ÉCHEC : les cases grisées de la semaine ne sont pas celles attendues (mercredi férié, samedi, dimanche).',
            self::enTexte($attendu), self::enTexte($cases));
    }

    #[DataProvider('equipesVisibles')]
    #[TestDox('$_dataName')]
    public function testChacunVoitLesBonnesPersonnes(string $nom, string $choix, array $personnes): void
    {
        $this->verifierListe($personnes, $this->personnes($this->planningDeLaSemaine($nom, $choix)),
            'ÉCHEC : les personnes affichées sur le planning ne sont pas celles attendues.');
    }

    public static function equipesVisibles(): iterable
    {
        $tous = ['DUPONT', 'DURAND', 'MARTIN'];
        yield ucfirst(self::qui('')) . ' voit le planning de toutes les personnes affectées (choix voulu)' => ['', '', $tous];
        yield self::qui('MARTIN') . ' voit par défaut son équipe : les personnes de ses TMA' => ['MARTIN', '', ['DUPONT', 'MARTIN']];
        yield self::qui('MARTIN') . ' voit toutes les personnes affectées avec « Planning Domaine »' => ['MARTIN', '0', $tous];
        yield self::qui('CHEF') . ' voit par défaut toutes les personnes affectées' => ['CHEF', '', $tous];
        yield self::qui('CHEF') . ', affecté à aucune TMA, ne voit que lui-même avec « Planning Equipe »' => ['CHEF', '1', ['CHEF']];
    }

    #[DataProvider('periodes')]
    #[TestDox('Période affichée : $_dataName')]
    public function testLaPeriodeAfficheeEstLaBonne(string $parametres, string $titre, string $precedent, string $suivant): void
    {
        $page = $this->navigateurDe('CHEF')->ouvrir("index.php?$parametres");

        preg_match('#plage-nav">.*?<strong>(.*?)</strong>#s', $page, $trouve);
        $this->verifier(($trouve[1] ?? null) === $titre, 'ÉCHEC : le titre de la période affichée est faux.', $titre, $trouve[1] ?? 'pas de titre');
        foreach (['Précédent' => $precedent, 'Suivant' => $suivant] as $fleche => $date) {
            preg_match('#plage-nav">.*?href="[^"]*date=([0-9-]+)[^"]*" title="' . $fleche . '"#s', $page, $lien);
            $this->verifier(($lien[1] ?? null) === $date, "ÉCHEC : la flèche « $fleche » ne mène pas à la bonne période.",
                "la période du $date", isset($lien[1]) ? "la période du {$lien[1]}" : 'pas de flèche');
        }
    }

    public static function periodes(): iterable
    {
        yield 'un mois' => ['plage=mois&date=2027-02-10', 'Févr. 2027', '2027-01-01', '2027-03-01'];
        yield 'trois mois, par défaut' => ['date=2026-12-05', 'Déc. 2026 – févr. 2027', '2026-11-01', '2027-01-01'];
        yield 'six mois' => ['plage=6mois&date=2027-02-10', 'Févr. – juil. 2027', '2027-01-01', '2027-03-01'];
    }

    /** Planning de la semaine de référence, vu par ce compte ('' : non connecté). $choix : SWITCHER ('1' équipe, '0' domaine). */
    private function planningDeLaSemaine(string $nom, string $choix = ''): string
    {
        $parametres = 'plage=3mois&date=' . self::jourDeReference('lundi') . ($choix === '' ? '' : "&SWITCHER=$choix");
        return $this->navigateurDe($nom)->ouvrir("index.php?$parametres");
    }

    /** Noms des lignes du planning, dans l'ordre affiché. */
    private function personnes(string $planning): array
    {
        preg_match_all('#class="planning-th planning-nom"[^>]*>([^<]*)</th>#', $planning, $trouve);
        return $trouve[1];
    }

    /**
     * Cases de cette personne sur le planning de la semaine de référence : "AAAA-MM-JJ AM" => contenu.
     * Contenu : la lettre de l'absence, « fermé » pour une case grise, ou '' pour une case libre.
     */
    private function casesDe(string $nom, string $planning): array
    {
        $cases = [];
        foreach (preg_split('/<tr\b/i', $planning) as $ligne) {
            if (!preg_match('#planning-nom"[^>]*>' . preg_quote($nom, '#') . '</th>#', $ligne)) {
                continue;
            }
            preg_match_all('#<td([^>]*)>(.*?)</td>#s', $ligne, $cellules, PREG_SET_ORDER);
            foreach ($cellules as [, $attributs, $contenu]) {
                $texte = preg_match('#<input[^>]*value="([^"]*)"#', $contenu, $bouton) ? $bouton[1] : strip_tags($contenu);
                $texte = str_contains($attributs, 'planning-we-td') ? 'fermé' : trim($texte);
                $largeur = preg_match('/colspan=(\d+)/', $attributs, $c) ? (int) $c[1] : 1;
                for ($i = 0; $i < $largeur; $i++) {
                    $numero = count($cases);
                    $jour = date('Y-m-d', strtotime(date('Y-m-01', strtotime(self::jourDeReference('lundi'))) . ' +' . intdiv($numero, 2) . ' days'));
                    $cases[$jour . ($numero % 2 ? ' PM' : ' AM')] = $texte;
                }
            }
        }
        // Le planning commence au 1er du mois : on ne garde que la semaine de référence
        $debut = self::jourDeReference('lundi') . ' AM';
        $fin = self::jourDeReference('dimanche') . ' PM';
        return array_filter($cases, fn ($cle) => $cle >= $debut && $cle <= $fin, ARRAY_FILTER_USE_KEY);
    }

    private static function enTexte(array $cases): string
    {
        return implode(', ', array_map(fn ($case, $contenu) => "$case : " . ($contenu === '' ? 'libre' : $contenu), array_keys($cases), $cases)) ?: '(aucune case)';
    }
}
