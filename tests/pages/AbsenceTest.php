<?php
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Saisir, valider et supprimer des absences (page Absences).
 *
 * Les dates viennent de la semaine de référence du jeu de données (CasDeTest::jourDeReference) :
 * le mercredi y est un jour férié. Chaque résultat est vérifié dans la liste des absences vue par l'administrateur.
 */
final class AbsenceTest extends CasDeTest
{
    #[TestDox('DUPONT (utilisateur) pose une absence d\'une journée : elle est enregistrée telle que saisie, non validée')]
    public function testUneAbsenceDUneJourneeEstEnregistree(): void
    {
        $mardi = self::jourDeReference('mardi');
        $reponse = $this->poserAbsence($this->navigateurDe('DUPONT'), 'DUPONT', $mardi, $mardi, 'RTT', commentaire: 'rendez-vous');

        $this->verifier(str_contains($reponse, "Vous avez ajouté une période d'absence"), "ÉCHEC : l'enregistrement n'est pas confirmé.",
            'le message « Vous avez ajouté une période d\'absence »', 'pas de message de confirmation');
        $attendu = ['NOM' => 'DUPONT', 'DATE_ABS' => $mardi, 'TYPE_ABS' => 'RTT', 'VALID_ABS' => '0', 'SAISI_PAR' => 'DUPONT',
            'MATIN' => '1', 'APRES_MIDI' => '1', 'COMMENTAIRE' => 'rendez-vous'];
        $trouvee = $this->absence('DUPONT', $mardi);
        $this->verifier($trouvee === $attendu, "ÉCHEC : l'absence enregistrée n'est pas celle saisie.",
            self::enTexte($attendu), $trouvee === null ? 'aucune absence ce jour-là' : self::enTexte($trouvee));
    }

    #[TestDox('Une période est enregistrée jour par jour, sans le samedi ni le dimanche, jours fériés compris')]
    public function testUnePeriodeEstEnregistreeSansLeWeekEnd(): void
    {
        // Du lundi au lundi suivant ; le mercredi est férié
        $lundiSuivant = date('Y-m-d', strtotime(self::jourDeReference('lundi') . ' +7 days'));
        $this->poserAbsence($this->navigateurDe('DUPONT'), 'DUPONT', self::jourDeReference('lundi'), $lundiSuivant);

        $this->verifierListe(
            [self::jourDeReference('lundi'), self::jourDeReference('mardi'), self::jourDeReference('mercredi'),
                self::jourDeReference('jeudi'), self::jourDeReference('vendredi'), $lundiSuivant, self::absenceDeDupontDuJeuDeDonnees()],
            $this->datesDAbsence('DUPONT'),
            "ÉCHEC : les jours enregistrés pour la période ne sont pas ceux attendus."
        );
    }

    #[TestDox('Seuls les jours de la semaine cochés sont enregistrés')]
    public function testSeulsLesJoursCochesSontEnregistres(): void
    {
        $this->poserAbsence($this->navigateurDe('DUPONT'), 'DUPONT', self::jourDeReference('lundi'), self::jourDeReference('vendredi'),
            jours: ['lun', 'jeu']);

        $this->verifierListe(
            [self::jourDeReference('lundi'), self::jourDeReference('jeudi'), self::absenceDeDupontDuJeuDeDonnees()],
            $this->datesDAbsence('DUPONT'),
            "ÉCHEC : d'autres jours que le lundi et le jeudi cochés ont été enregistrés, ou il en manque."
        );
    }

    #[TestDox('Une absence du matin seulement est enregistrée comme telle')]
    public function testUneDemiJourneeEstEnregistree(): void
    {
        $mardi = self::jourDeReference('mardi');
        $reponse = $this->poserAbsence($this->navigateurDe('DUPONT'), 'DUPONT', $mardi, $mardi, apresMidi: false);

        $trouvee = $this->absence('DUPONT', $mardi);
        $this->verifier($trouvee !== null && $trouvee['MATIN'] === '1' && $trouvee['APRES_MIDI'] === '0',
            "ÉCHEC : l'absence du matin n'est pas enregistrée comme une demi-journée.", 'matin : 1, après-midi : 0',
            $trouvee === null ? 'aucune absence ce jour-là' : "matin : {$trouvee['MATIN']}, après-midi : {$trouvee['APRES_MIDI']}");
        $this->verifier(str_contains($reponse, 'le matin.'), "ÉCHEC : la confirmation ne dit pas que l'absence porte sur le matin.",
            'une confirmation qui se termine par « le matin »', 'autre texte ou pas de confirmation');
    }

    #[DataProvider('saisiesRefusees')]
    #[TestDox('La saisie est refusée, avec un message, et rien n\'est enregistré : $_dataName')]
    public function testUneSaisieIncorrecteEstRefusee(string $debut, string $fin, bool $matin, bool $apresMidi, string $message): void
    {
        $avant = $this->datesDAbsence('DUPONT');

        $reponse = $this->poserAbsence($this->navigateurDe('DUPONT'), 'DUPONT', $debut, $fin, matin: $matin, apresMidi: $apresMidi);

        $this->verifier(str_contains($reponse, $message), "ÉCHEC : le refus n'est pas expliqué à l'utilisateur.",
            "le message « $message »", 'pas ce message');
        $this->verifierListe($avant, $this->datesDAbsence('DUPONT'), "ÉCHEC : la saisie refusée a quand même enregistré des absences.");
    }

    public static function saisiesRefusees(): iterable
    {
        $jour = fn (string $decalage) => date('Y-m-d', strtotime("today $decalage"));
        yield 'date de fin avant la date de début' => [self::jourDeReference('mardi'), self::jourDeReference('lundi'), true, true,
            'La date de début doit être inférieure ou égale à la date de fin'];
        yield 'date de début passée' => [$jour('-1 day'), $jour('+1 day'), true, true,
            'La date de début doit être supérieure ou égale à aujourd'];
        yield 'période de plus d\'un an' => [$jour('+1 day'), $jour('+1 year +2 days'), true, true,
            'La durée ne peut dépasser un an'];
        yield 'date de fin au-delà d\'un an' => [$jour('+360 days'), $jour('+370 days'), true, true,
            'Les dates doivent être inférieure au'];
        yield 'ni matin ni après-midi' => [self::jourDeReference('lundi'), self::jourDeReference('lundi'), false, false,
            'Sélectionner au moins une demi-journée'];
        // Règle de la v1, que le besoin 4 doit changer (remplacer ou compléter l'absence existante)
        yield 'période qui contient déjà une absence' => [$jour('+38 days'), $jour('+44 days'), true, true,
            'Une absence est déjà enregistrée pour cet utilisateur dans cette periode'];
    }

    #[TestDox('DUPONT (utilisateur) ne peut plus supprimer son absence une fois qu\'elle est validée')]
    public function testUneAbsenceValideeNePeutPlusEtreSupprimeeParSonAuteur(): void
    {
        $date = self::absenceDeDupontDuJeuDeDonnees();
        $this->navigateurDe('CHEF')->ouvrir("absence.php?valider&NOM=DUPONT&DATE_ABS=$date");
        $this->verifier(($this->absence('DUPONT', $date)['VALID_ABS'] ?? null) === '1', "ÉCHEC DE PRÉPARATION : l'absence de DUPONT n'a pas pu être validée.",
            'absence validée', 'absence non validée');

        $this->navigateurDe('DUPONT')->ouvrir("absence.php?suppression&NOM=DUPONT&DATE_ABS=$date");

        $this->verifier($this->absence('DUPONT', $date) !== null, 'FAILLE DE DROITS : ' . self::qui('DUPONT') . ' a pu supprimer son absence validée.',
            "l'absence validée reste en place", "l'absence a été supprimée");
    }

    #[TestDox('La suppression par période ne retire que les absences de la période')]
    public function testLaSuppressionParPeriodeNeRetireQueLaPeriode(): void
    {
        $dupont = $this->navigateurDe('DUPONT');
        $this->poserAbsence($dupont, 'DUPONT', self::jourDeReference('lundi'), self::jourDeReference('vendredi'));

        $dupont->envoyer('absence.php', ['typeSupMulti' => 'suppressionMulti', 'NOM' => 'DUPONT']
            + $this->champDate('dateDebut', strtotime(self::jourDeReference('mardi')))
            + $this->champDate('dateFin', strtotime(self::jourDeReference('jeudi'))));

        $this->verifierListe(
            [self::jourDeReference('lundi'), self::jourDeReference('vendredi'), self::absenceDeDupontDuJeuDeDonnees()],
            $this->datesDAbsence('DUPONT'),
            "ÉCHEC : la suppression du mardi au jeudi n'a pas retiré exactement ces jours."
        );
    }

    /** Date de l'absence de DUPONT du jeu de données (J+41). */
    private static function absenceDeDupontDuJeuDeDonnees(): string
    {
        return date('Y-m-d', strtotime('today +41 days'));
    }

    /** Absence de cette personne ce jour-là, vue par l'administrateur, ou null. */
    private function absence(string $nom, string $date): ?array
    {
        foreach ($this->lignesDeListe($this->navigateurDe('CHEF')->ouvrir('absence.php')) as $ligne) {
            if ($ligne['NOM'] === $nom && $ligne['DATE_ABS'] === $date) {
                return $ligne;
            }
        }
        return null;
    }

    private static function enTexte(array $valeurs): string
    {
        return implode(', ', array_map(fn ($cle, $valeur) => "$cle : $valeur", array_keys($valeurs), $valeurs));
    }
}
