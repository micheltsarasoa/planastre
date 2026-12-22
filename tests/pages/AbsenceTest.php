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
    }

    #[TestDox('MARTIN (utilisateur) pose une période qui contient un jour déjà pris, non validé : on lui demande quoi faire, et rien n\'est encore enregistré')]
    public function testUnePeriodeQuiContientUnJourNonValideDemandeConfirmation(): void
    {
        $martin = $this->navigateurDe('MARTIN');
        $mardi = self::jourDeReference('mardi');
        $this->poserAbsence($martin, 'MARTIN', $mardi, $mardi, 'RTT');
        $avant = $this->datesDAbsence('MARTIN');
        $this->verifier(in_array($mardi, $avant, true), "ÉCHEC DE PRÉPARATION : l'absence du mardi de " . self::qui('MARTIN') . " n'a pas été enregistrée.",
            "une absence le $mardi", 'aucune absence ce jour-là');

        $reponse = $this->poserAbsence($martin, 'MARTIN', self::jourDeReference('lundi'), self::jourDeReference('vendredi'));

        foreach (['Écraser les jours non validés', 'Compléter les jours libres seulement', 'Annuler'] as $choix) {
            $this->verifier(str_contains($reponse, $choix), "ÉCHEC : l'écran de confirmation ne propose pas le choix « $choix ».",
                "un bouton « $choix »", 'pas ce bouton');
        }
        $mardiAffiche = date('d-m-Y', strtotime($mardi));
        $this->verifier(str_contains($reponse, $mardiAffiche), "ÉCHEC : l'écran de confirmation n'indique pas le jour déjà pris.",
            "le jour $mardiAffiche", 'ce jour n\'est pas affiché');
        $this->verifierListe($avant, $this->datesDAbsence('MARTIN'),
            "ÉCHEC : des absences ont été enregistrées avant que " . self::qui('MARTIN') . " ait choisi.");
    }

    #[TestDox('MARTIN (utilisateur) choisit « Écraser » : son jour non validé est remplacé par la nouvelle absence, et toute la période est en validation')]
    public function testEcraserRemplaceLeJourNonValideEtLaissePeriodeEnValidation(): void
    {
        $martin = $this->navigateurDe('MARTIN');
        $mardi = self::jourDeReference('mardi');
        $this->poserAbsence($martin, 'MARTIN', $mardi, $mardi, 'RTT');
        $confirmation = $this->poserAbsence($martin, 'MARTIN', self::jourDeReference('lundi'), self::jourDeReference('vendredi'), 'Congés');

        $this->choisir($martin, $confirmation, 'ecraser');

        $semaine = array_map(fn ($jour) => self::jourDeReference($jour), ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi']);
        foreach ($semaine as $date) {
            $trouvee = $this->absence('MARTIN', $date);
            $constate = $trouvee === null ? 'aucune absence ce jour-là'
                : "type : {$trouvee['TYPE_ABS']}, validée : {$trouvee['VALID_ABS']}, saisie par : {$trouvee['SAISI_PAR']}";
            $this->verifier($constate === 'type : Congés, validée : 0, saisie par : MARTIN',
                "ÉCHEC : le $date n'a pas la nouvelle absence de " . self::qui('MARTIN') . ", en validation.",
                'type : Congés, validée : 0, saisie par : MARTIN', $constate);
        }
    }

    #[TestDox('MARTIN (utilisateur) choisit « Compléter » : son jour déjà pris reste tel quel, seuls les jours libres sont ajoutés')]
    public function testCompleterGardeLeJourDejaPrisEtAjouteLesJoursLibres(): void
    {
        $martin = $this->navigateurDe('MARTIN');
        $mardi = self::jourDeReference('mardi');
        $this->poserAbsence($martin, 'MARTIN', $mardi, $mardi, 'RTT');
        $confirmation = $this->poserAbsence($martin, 'MARTIN', self::jourDeReference('lundi'), self::jourDeReference('vendredi'), 'Congés');

        $this->choisir($martin, $confirmation, 'completer');

        foreach (['lundi' => 'Congés', 'mardi' => 'RTT', 'mercredi' => 'Congés', 'jeudi' => 'Congés', 'vendredi' => 'Congés'] as $jour => $type) {
            $trouvee = $this->absence('MARTIN', self::jourDeReference($jour));
            $this->verifier(($trouvee['TYPE_ABS'] ?? null) === $type,
                "ÉCHEC : après « Compléter », le $jour de " . self::qui('MARTIN') . " n'a pas l'absence attendue.",
                "type : $type", $trouvee === null ? 'aucune absence ce jour-là' : "type : {$trouvee['TYPE_ABS']}");
        }
    }

    #[TestDox('MARTIN (utilisateur) choisit « Compléter » alors que tous les jours sont déjà pris : rien n\'est ajouté, et on le lui dit')]
    public function testCompleterSansJourLibreLeSignale(): void
    {
        $martin = $this->navigateurDe('MARTIN');
        $this->poserAbsence($martin, 'MARTIN', self::jourDeReference('lundi'), self::jourDeReference('vendredi'), 'RTT');
        $confirmation = $this->poserAbsence($martin, 'MARTIN', self::jourDeReference('lundi'), self::jourDeReference('vendredi'), 'Congés');

        $reponse = $this->choisir($martin, $confirmation, 'completer');

        $message = 'Aucun jour libre dans cette période, rien n\'a été ajouté.';
        $this->verifier(str_contains(html_entity_decode($reponse, ENT_QUOTES), $message), "ÉCHEC : " . self::qui('MARTIN') . " n'est pas prévenu que rien n'a été ajouté.",
            "le message « $message »", 'pas ce message');
        $trouvee = $this->absence('MARTIN', self::jourDeReference('mardi'));
        $this->verifier(($trouvee['TYPE_ABS'] ?? null) === 'RTT', "ÉCHEC : « Compléter » a modifié un jour déjà pris.",
            'type : RTT', $trouvee === null ? 'aucune absence ce jour-là' : "type : {$trouvee['TYPE_ABS']}");
    }

    #[TestDox('MARTIN (utilisateur) choisit « Annuler » : rien n\'est enregistré, et le formulaire revient rempli avec sa saisie')]
    public function testAnnulerNEnregistreRienEtGardeLaSaisie(): void
    {
        $martin = $this->navigateurDe('MARTIN');
        $mardi = self::jourDeReference('mardi');
        $this->poserAbsence($martin, 'MARTIN', $mardi, $mardi, 'Congés');
        $avant = $this->datesDAbsence('MARTIN');
        // Saisie différente des valeurs par défaut du formulaire, pour voir qu'elle est bien reprise.
        // Le type doit exister dans la table absences (la liste des types en est tirée) : Mission, pas en tête de liste.
        $confirmation = $this->poserAbsence($martin, 'MARTIN', self::jourDeReference('lundi'), self::jourDeReference('vendredi'), 'Mission',
            apresMidi: false, jours: ['lun', 'mar', 'jeu'], commentaire: 'vacances');

        $reponse = $this->choisir($martin, $confirmation, 'annuler');

        $this->verifierListe($avant, $this->datesDAbsence('MARTIN'), "ÉCHEC : « Annuler » a quand même enregistré ou supprimé des absences.");
        $formulaire = $this->formulaireDeCreation($reponse);
        $this->verifier($formulaire !== null && $formulaire['visible'], "ÉCHEC : après « Annuler », le formulaire de saisie n'est pas rouvert.",
            'le formulaire de création affiché', $formulaire === null ? 'pas de formulaire de création' : 'formulaire masqué');
        $lundi = strtotime(self::jourDeReference('lundi'));
        $vendredi = strtotime(self::jourDeReference('vendredi'));
        $attendu = ['dateDebut' => date('d-m-Y', $lundi), 'dateFin' => date('d-m-Y', $vendredi), 'TYPE_ABS' => 'Mission',
            'MATIN' => '1', 'APRES_MIDI' => '0', 'COMMENTAIRE' => 'vacances', 'jours cochés' => 'lun mar jeu'];
        $constate = $formulaire['valeurs'] ?? [];
        $this->verifier($constate === $attendu, "ÉCHEC : après « Annuler », le formulaire ne reprend pas la saisie de " . self::qui('MARTIN') . ".",
            self::enTexte($attendu), self::enTexte($constate));
    }

    #[TestDox('MARTIN (utilisateur) choisit « Écraser » : son jour validé est gardé tel quel, seul le jour non validé est remplacé')]
    public function testEcraserGardeLeJourValide(): void
    {
        $martin = $this->navigateurDe('MARTIN');
        $mardi = self::jourDeReference('mardi');
        $jeudi = self::jourDeReference('jeudi');
        $this->poserAbsence($martin, 'MARTIN', $mardi, $mardi, 'Mission', commentaire: 'mission-validee');
        $this->valider('MARTIN', $mardi);
        $this->poserAbsence($martin, 'MARTIN', $jeudi, $jeudi, 'Mission');
        $confirmation = $this->poserAbsence($martin, 'MARTIN', self::jourDeReference('lundi'), self::jourDeReference('vendredi'), 'Congés');

        $mardiAffiche = date('d-m-Y', strtotime($mardi));
        $this->verifier(str_contains($confirmation, "$mardiAffiche : Mission (validée, sera gardée telle quelle)"),
            "ÉCHEC : l'écran de confirmation n'annonce pas que le jour validé sera gardé.",
            "la ligne « $mardiAffiche : Mission (validée, sera gardée telle quelle) »", 'pas cette ligne');

        $this->choisir($martin, $confirmation, 'ecraser');

        $trouvee = $this->absence('MARTIN', $mardi);
        $attendu = 'type : Mission, validée : 1, commentaire : mission-validee';
        $constate = $trouvee === null ? 'aucune absence ce jour-là'
            : "type : {$trouvee['TYPE_ABS']}, validée : {$trouvee['VALID_ABS']}, commentaire : {$trouvee['COMMENTAIRE']}";
        $this->verifier($constate === $attendu, 'FAILLE DE DROITS : ' . self::qui('MARTIN') . ' a pu écraser son absence validée.', $attendu, $constate);
        $this->verifier(($this->absence('MARTIN', $jeudi)['TYPE_ABS'] ?? null) === 'Congés',
            "ÉCHEC : le jour non validé de " . self::qui('MARTIN') . " n'a pas été écrasé.", 'type : Congés le jeudi', 'autre type ou aucune absence');
    }

    #[TestDox('MARTIN (utilisateur) pose une période qui ne contient qu\'un jour validé : pas de question, les jours libres sont ajoutés et le jour validé est gardé')]
    public function testPeriodeAvecSeulementUnJourValideEstEnregistreeSansConfirmation(): void
    {
        $martin = $this->navigateurDe('MARTIN');
        $mardi = self::jourDeReference('mardi');
        $this->poserAbsence($martin, 'MARTIN', $mardi, $mardi, 'Mission');
        $this->valider('MARTIN', $mardi);

        $reponse = $this->poserAbsence($martin, 'MARTIN', self::jourDeReference('lundi'), self::jourDeReference('vendredi'), 'Congés');

        $this->verifier(!str_contains($reponse, 'Écraser les jours non validés'), "ÉCHEC : l'écran de confirmation est affiché alors qu'aucun jour ne peut être écrasé.",
            "pas d'écran de confirmation", "l'écran de confirmation");
        foreach (['lundi' => 'Congés0', 'mardi' => 'Mission1', 'mercredi' => 'Congés0', 'jeudi' => 'Congés0', 'vendredi' => 'Congés0'] as $jour => $typeEtValidation) {
            $trouvee = $this->absence('MARTIN', self::jourDeReference($jour));
            $constate = $trouvee === null ? 'aucune absence' : $trouvee['TYPE_ABS'] . $trouvee['VALID_ABS'];
            $this->verifier($constate === $typeEtValidation, "ÉCHEC : le $jour de " . self::qui('MARTIN') . " n'a pas l'absence attendue (type suivi de 1 si validée, 0 sinon).",
                $typeEtValidation, $constate);
        }
    }

    #[TestDox('CHEF (administrateur) saisit pour MARTIN (utilisateur) et choisit « Écraser » : le jour validé de MARTIN est gardé tel quel')]
    public function testLAdministrateurNEcrasePasUnJourValide(): void
    {
        $martin = $this->navigateurDe('MARTIN');
        $mardi = self::jourDeReference('mardi');
        $jeudi = self::jourDeReference('jeudi');
        $this->poserAbsence($martin, 'MARTIN', $mardi, $mardi, 'Mission', commentaire: 'mission-validee');
        $this->valider('MARTIN', $mardi);
        $this->poserAbsence($martin, 'MARTIN', $jeudi, $jeudi, 'Mission');
        $chef = $this->navigateurDe('CHEF');
        $confirmation = $this->poserAbsence($chef, 'MARTIN', self::jourDeReference('lundi'), self::jourDeReference('vendredi'), 'Congés');

        $this->choisir($chef, $confirmation, 'ecraser');

        $trouvee = $this->absence('MARTIN', $mardi);
        $attendu = 'type : Mission, validée : 1, commentaire : mission-validee';
        $constate = $trouvee === null ? 'aucune absence ce jour-là'
            : "type : {$trouvee['TYPE_ABS']}, validée : {$trouvee['VALID_ABS']}, commentaire : {$trouvee['COMMENTAIRE']}";
        $this->verifier($constate === $attendu, 'ÉCHEC : ' . self::qui('CHEF') . ' a écrasé une absence validée de ' . self::qui('MARTIN') . '.', $attendu, $constate);
        $this->verifier(($this->absence('MARTIN', $jeudi)['TYPE_ABS'] ?? null) === 'Congés',
            "ÉCHEC : le jour non validé de " . self::qui('MARTIN') . " n'a pas été écrasé par " . self::qui('CHEF') . ".", 'type : Congés le jeudi', 'autre type ou aucune absence');
    }

    #[TestDox('DUPONT (responsable de la TMA BETA) choisit « Écraser » sur ses propres absences : le jour écrasé est validé automatiquement, les jours libres restent en validation')]
    public function testLeResponsableEcraseEtLeJourEcraseEstValideAutomatiquement(): void
    {
        $dupont = $this->navigateurDe('DUPONT');
        $this->poserAbsence($dupont, 'DUPONT', self::jourDeReference('mardi'), self::jourDeReference('mardi'), 'Mission');
        $confirmation = $this->poserAbsence($dupont, 'DUPONT', self::jourDeReference('lundi'), self::jourDeReference('vendredi'), 'Congés');

        $this->choisir($dupont, $confirmation, 'ecraser');

        foreach (['lundi' => 'Congés0', 'mardi' => 'Congés1', 'mercredi' => 'Congés0', 'jeudi' => 'Congés0', 'vendredi' => 'Congés0'] as $jour => $typeEtValidation) {
            $trouvee = $this->absence('DUPONT', self::jourDeReference($jour));
            $constate = $trouvee === null ? 'aucune absence' : $trouvee['TYPE_ABS'] . $trouvee['VALID_ABS'];
            $this->verifier($constate === $typeEtValidation,
                "ÉCHEC : le $jour de " . self::qui('DUPONT') . " n'a pas l'état attendu (type suivi de 1 si validée, 0 sinon). Seul le jour écrasé (mardi) doit être validé automatiquement.",
                $typeEtValidation, $constate);
        }
    }

    #[TestDox('CHEF (administrateur) saisit pour MARTIN (utilisateur) et choisit « Écraser » : le jour écrasé est validé automatiquement, les jours libres restent en validation')]
    public function testLAdministrateurEcrasePourUnAutreEtLeJourEcraseEstValideAutomatiquement(): void
    {
        // CHEF est aussi responsable de la TMA ALPHA, mais il saisit ici pour MARTIN : c'est son rôle d'administrateur qui compte
        $this->poserAbsence($this->navigateurDe('MARTIN'), 'MARTIN', self::jourDeReference('mardi'), self::jourDeReference('mardi'), 'Mission');
        $chef = $this->navigateurDe('CHEF');
        $confirmation = $this->poserAbsence($chef, 'MARTIN', self::jourDeReference('lundi'), self::jourDeReference('vendredi'), 'Congés');

        $this->choisir($chef, $confirmation, 'ecraser');

        foreach (['lundi' => 'Congés0', 'mardi' => 'Congés1', 'mercredi' => 'Congés0', 'jeudi' => 'Congés0', 'vendredi' => 'Congés0'] as $jour => $typeEtValidation) {
            $trouvee = $this->absence('MARTIN', self::jourDeReference($jour));
            $constate = $trouvee === null ? 'aucune absence' : $trouvee['TYPE_ABS'] . $trouvee['VALID_ABS'] . ', saisie par ' . $trouvee['SAISI_PAR'];
            $this->verifier($constate === "$typeEtValidation, saisie par CHEF",
                "ÉCHEC : le $jour de " . self::qui('MARTIN') . " n'a pas l'état attendu après la saisie de " . self::qui('CHEF')
                . " (type suivi de 1 si validée, 0 sinon). Seul le jour écrasé (mardi) doit être validé automatiquement.",
                "$typeEtValidation, saisie par CHEF", $constate);
        }
    }

    #[TestDox('Après l\'enregistrement, le récapitulatif donne, jour par jour, ce qui a été ajouté, remplacé ou gardé, avec l\'état de validation')]
    public function testLeRecapitulatifDetailleChaqueJour(): void
    {
        $dupont = $this->navigateurDe('DUPONT');
        $lundi = self::jourDeReference('lundi');
        $this->poserAbsence($dupont, 'DUPONT', $lundi, $lundi, 'Mission');
        $this->valider('DUPONT', $lundi);
        $this->poserAbsence($dupont, 'DUPONT', self::jourDeReference('mardi'), self::jourDeReference('mardi'), 'Mission');
        $confirmation = $this->poserAbsence($dupont, 'DUPONT', $lundi, self::jourDeReference('vendredi'), 'Congés');

        $reponse = $this->choisir($dupont, $confirmation, 'ecraser');

        $affiche = fn (string $jour) => date('d-m-Y', strtotime(self::jourDeReference($jour)));
        $this->verifierListe([
            $affiche('lundi') . ' : gardé tel quel (Mission, validée)',
            $affiche('mardi') . ' : remplacé, validé automatiquement',
            $affiche('mercredi') . ' : ajouté, en validation',
            $affiche('jeudi') . ' : ajouté, en validation',
            $affiche('vendredi') . ' : ajouté, en validation',
        ], $this->lignesDuRecapitulatif($reponse),
            "ÉCHEC : le récapitulatif montré à " . self::qui('DUPONT') . " ne détaille pas correctement chaque jour de la période.");
    }

    /** Lignes de la liste du récapitulatif affiché après une saisie d'absence, en texte. */
    private function lignesDuRecapitulatif(string $html): array
    {
        if (!preg_match("#<ul class='recapitulatif-jours'>(.*?)</ul>#su", $html, $liste)) {
            return [];
        }
        preg_match_all('#<li>(.*?)</li>#su', $liste[1], $lignes);
        return array_map(fn ($ligne) => html_entity_decode(strip_tags($ligne), ENT_QUOTES), $lignes[1]);
    }

    #[TestDox('Si l\'enregistrement échoue en cours de route, rien n\'est modifié : le jour écrasé n\'est pas perdu, et on le dit à la personne')]
    public function testUnEnregistrementQuiEchoueNeModifieRien(): void
    {
        $martin = $this->navigateurDe('MARTIN');
        $mardi = self::jourDeReference('mardi');
        $this->poserAbsence($martin, 'MARTIN', $mardi, $mardi, 'Mission', commentaire: 'a-garder');
        $avant = $this->datesDAbsence('MARTIN');
        $confirmation = $this->poserAbsence($martin, 'MARTIN', self::jourDeReference('lundi'), self::jourDeReference('vendredi'), 'Congés');
        // Valeur refusée par la base pour la demi-journée du matin : l'ajout échoue après la suppression du jour écrasé
        $confirmation = str_replace("name='MATIN' value='1'", "name='MATIN' value='matin'", $confirmation);

        $reponse = $this->choisir($martin, $confirmation, 'ecraser');

        $this->verifierListe($avant, $this->datesDAbsence('MARTIN'), "ÉCHEC : un enregistrement qui a échoué a quand même modifié les absences de " . self::qui('MARTIN') . ".");
        $this->verifier(($this->absence('MARTIN', $mardi)['COMMENTAIRE'] ?? null) === 'a-garder', "ÉCHEC : le jour à écraser a été perdu alors que l'enregistrement a échoué.",
            "l'absence du mardi intacte (commentaire a-garder)", "l'absence du mardi a changé ou disparu");
        $message = "L'enregistrement a échoué, rien n'a été modifié.";
        $this->verifier(str_contains(html_entity_decode($reponse, ENT_QUOTES), $message), "ÉCHEC : " . self::qui('MARTIN') . " n'est pas prévenu que l'enregistrement a échoué.",
            "le message « $message »", 'pas ce message');
    }

    /** L'administrateur valide l'absence de cette personne ce jour-là, par le lien « Valider » de la liste. */
    private function valider(string $nom, string $date): void
    {
        $this->navigateurDe('CHEF')->ouvrir("absence.php?valider&NOM=$nom&DATE_ABS=$date");
        $this->verifier(($this->absence($nom, $date)['VALID_ABS'] ?? null) === '1', "ÉCHEC DE PRÉPARATION : l'absence de " . self::qui($nom) . " du $date n'a pas pu être validée.",
            'absence validée', 'absence non validée');
    }

    /**
     * Formulaire « Formulaire de création » de la page Absences, lu comme un navigateur le verrait :
     * 'visible' (bool) et 'valeurs' (dates au format JJ-MM-AAAA, listes, commentaire, jours cochés). Null s'il est absent.
     */
    private function formulaireDeCreation(string $html): ?array
    {
        if (!preg_match("#<div id='1' style='([^']*)'>(?:(?!<div id='1').)*?Formulaire de création(.*?)</form>#su", $html, $trouve)) {
            return null;
        }
        $choisi = function (string $nom) use ($trouve): string {
            preg_match("#<select name='$nom'[^>]*>(.*?)</select>#s", $trouve[2], $liste);
            return preg_match("#<option value='([^']*)' ?selected#", $liste[1] ?? '', $option) ? $option[1] : '(rien)';
        };
        preg_match("#name='COMMENTAIRE' value='([^']*)'#", $trouve[2], $commentaire);
        preg_match_all("#name='(lun|mar|mer|jeu|ven)' type='checkbox' checked#", $trouve[2], $coches);
        return [
            'visible' => str_contains($trouve[1], 'visibility:visible'),
            'valeurs' => [
                'dateDebut' => $choisi('dateDebut_jour') . '-' . $choisi('dateDebut_mois') . '-' . $choisi('dateDebut_annee'),
                'dateFin' => $choisi('dateFin_jour') . '-' . $choisi('dateFin_mois') . '-' . $choisi('dateFin_annee'),
                'TYPE_ABS' => $choisi('TYPE_ABS'), 'MATIN' => $choisi('MATIN'), 'APRES_MIDI' => $choisi('APRES_MIDI'),
                'COMMENTAIRE' => html_entity_decode($commentaire[1] ?? '(rien)', ENT_QUOTES), 'jours cochés' => implode(' ', $coches[1]),
            ],
        ];
    }

    /**
     * Clique sur un bouton de l'écran « Des jours de cette période sont déjà pris », comme le ferait la personne :
     * renvoie les champs cachés de l'écran avec le choix ("ecraser", "completer" ou "annuler"). Renvoie la page affichée.
     */
    private function choisir(Navigateur $navigateur, string $confirmation, string $choix): string
    {
        $this->verifier(preg_match("#<form[^>]*>(.*?name='choixChevauchement' value='$choix'.*?)</form>#s", $confirmation, $formulaire) === 1,
            "ÉCHEC DE PRÉPARATION : l'écran de confirmation n'est pas affiché ou n'a pas le bouton « $choix ».",
            "un écran de confirmation avec le bouton « $choix »", 'pas cet écran');
        preg_match_all("#<input type='hidden' name='([^']*)' value='([^']*)'>#", $formulaire[1], $champs, PREG_SET_ORDER);
        $valeurs = [];
        foreach ($champs as [, $nom, $valeur]) {
            $valeurs[html_entity_decode($nom, ENT_QUOTES)] = html_entity_decode($valeur, ENT_QUOTES);
        }
        return $navigateur->envoyer('absence.php', $valeurs + ['choixChevauchement' => $choix]);
    }

    #[TestDox('MARTIN (utilisateur) supprime sa propre absence validée par le lien « Supprimer » de la liste')]
    public function testLAuteurSupprimeSonAbsenceValideeParLaListe(): void
    {
        $martin = $this->navigateurDe('MARTIN');
        $mardi = self::jourDeReference('mardi');
        $this->poserAbsence($martin, 'MARTIN', $mardi, $mardi, 'Mission');
        $this->valider('MARTIN', $mardi);

        // Le lien « Supprimer » de la ligne du mardi, tel que MARTIN le voit dans sa liste.
        // La liste est affichée deux fois (entête fixe) : chaque ligne du mardi doit avoir le lien.
        $lignesDuMardi = array_filter(preg_split('/<tr\b/i', $martin->ouvrir('absence.php')), fn ($ligne) => str_contains($ligne, "filtrerapide&DATE_ABS=$mardi"));
        $liens = array_map(fn ($ligne) => preg_match("#href='(absence\.php\?suppression&[^']*)'>Supprimer</a>#", $ligne, $trouve) ? $trouve[1] : null, $lignesDuMardi);
        $this->verifier($liens && !in_array(null, $liens, true), "ÉCHEC : la liste de " . self::qui('MARTIN') . " n'a pas de lien « Supprimer » sur son absence validée.",
            "un lien « Supprimer » sur chaque ligne du $mardi", count($lignesDuMardi) . ' ligne(s) du mardi, dont ' . count(array_filter($liens)) . ' avec le lien');
        $martin->ouvrir(html_entity_decode(reset($liens)));

        $this->verifier($this->absence('MARTIN', $mardi) === null, "ÉCHEC : " . self::qui('MARTIN') . " n'a pas pu supprimer sa propre absence validée.",
            "l'absence du $mardi supprimée", "l'absence est toujours là");
    }

    #[TestDox('MARTIN (utilisateur) ne peut pas supprimer l\'absence validée de DUPONT (responsable de la TMA BETA) par l\'adresse du lien « Supprimer »')]
    public function testLAbsenceValideeDUnAutreNePeutPasEtreSupprimeeParLeLien(): void
    {
        // L'absence non validée d'un autre reste supprimable ainsi : faille connue, laissée en l'état (voir DroitsTest).
        // Ce test vérifie que le besoin 4 ne l'a pas élargie aux absences validées.
        $date = self::absenceDeDupontDuJeuDeDonnees();
        $this->valider('DUPONT', $date);

        $this->navigateurDe('MARTIN')->ouvrir("absence.php?suppression&NOM=DUPONT&DATE_ABS=$date");

        $this->verifier($this->absence('DUPONT', $date) !== null, 'FAILLE DE DROITS : ' . self::qui('MARTIN') . ' a pu supprimer l\'absence validée de ' . self::qui('DUPONT') . '.',
            "l'absence validée de DUPONT reste en place", "l'absence a été supprimée");
    }

    #[TestDox('MARTIN (utilisateur) ne peut pas supprimer son absence passée, même par l\'adresse du lien « Supprimer »')]
    public function testUneAbsencePasseeNePeutPasEtreSupprimee(): void
    {
        // Absence du jeu de données : congé validé de MARTIN le lundi de la semaine dernière.
        // La liste des absences ne montre que les absences à venir : on la retrouve dans le planning de cette semaine-là.
        $lundiPasse = date('Y-m-d', strtotime('today -' . ((int) date('N') - 1 + 7) . ' days')); // même calcul que le jeu de données
        $this->verifier($this->absenceAuPlanning('MARTIN', $lundiPasse), "ÉCHEC DE PRÉPARATION : l'absence passée de " . self::qui('MARTIN') . " n'est pas au planning.",
            "« C » le $lundiPasse", 'pas d\'absence ce jour-là');

        $this->navigateurDe('MARTIN')->ouvrir("absence.php?suppression&NOM=MARTIN&DATE_ABS=$lundiPasse");

        $this->verifier($this->absenceAuPlanning('MARTIN', $lundiPasse), "ÉCHEC : " . self::qui('MARTIN') . " a pu supprimer son absence passée.",
            "« C » le $lundiPasse : l'absence est toujours là", "l'absence a disparu du planning");
    }

    #[TestDox('DUPONT (responsable de la TMA BETA) n\'a pas de validation automatique quand il écrase l\'absence d\'un autre')]
    public function testLeResponsableNaPasDeValidationAutomatiquePourUnAutre(): void
    {
        // Saisir pour un autre est une faille connue, laissée en l'état (voir DroitsTest, « ajouter une absence à DUPONT ») :
        // ce test vérifie seulement qu'un responsable n'en tire pas la validation automatique, réservée à ses propres absences.
        $mardi = self::jourDeReference('mardi');
        $this->poserAbsence($this->navigateurDe('MARTIN'), 'MARTIN', $mardi, $mardi, 'Mission');
        $dupont = $this->navigateurDe('DUPONT');
        $confirmation = $this->poserAbsence($dupont, 'MARTIN', $mardi, $mardi, 'Congés');

        $this->choisir($dupont, $confirmation, 'ecraser');

        $trouvee = $this->absence('MARTIN', $mardi);
        $this->verifier(($trouvee['VALID_ABS'] ?? null) !== '1', 'FAILLE DE DROITS : ' . self::qui('DUPONT') . ' a validé automatiquement une absence de ' . self::qui('MARTIN') . '.',
            "l'absence de MARTIN reste en validation", "l'absence de MARTIN est validée");
    }

    /** Vrai si le planning de la semaine de ce jour, vu par l'administrateur, montre une absence validée « C » pour cette personne. */
    private function absenceAuPlanning(string $nom, string $jour): bool
    {
        foreach (preg_split('/<tr\b/i', $this->navigateurDe('CHEF')->ouvrir("index.php?plage=3mois&date=$jour")) as $ligne) {
            if (preg_match('#planning-nom"[^>]*>' . preg_quote($nom, '#') . '</th>#', $ligne)) {
                preg_match_all('#<td[^>]*>(.*?)</td>#s', $ligne, $cellules);
                // Le planning commence au 1er du mois, deux cases par jour : on ne lit que celles de ce jour
                $duJour = array_slice($cellules[1], 2 * ((int) substr($jour, 8) - 1), 2);
                return in_array('C', array_map(fn ($c) => trim(preg_match('#value="([^"]*)"#', $c, $b) ? $b[1] : strip_tags($c)), $duJour), true);
            }
        }
        return false;
    }

    #[TestDox('MARTIN (utilisateur) supprime par période une période qui contient sa propre absence validée')]
    public function testLAuteurSupprimeSonAbsenceValideeParPeriode(): void
    {
        $martin = $this->navigateurDe('MARTIN');
        $mardi = self::jourDeReference('mardi');
        $this->poserAbsence($martin, 'MARTIN', $mardi, $mardi, 'Mission');
        $this->valider('MARTIN', $mardi);

        $martin->envoyer('absence.php', ['typeSupMulti' => 'suppressionMulti', 'NOM' => 'MARTIN']
            + $this->champDate('dateDebut', strtotime(self::jourDeReference('lundi')))
            + $this->champDate('dateFin', strtotime(self::jourDeReference('vendredi'))));

        $this->verifier($this->absence('MARTIN', $mardi) === null, "ÉCHEC : la suppression par période n'a pas retiré l'absence validée de " . self::qui('MARTIN') . ".",
            "l'absence du $mardi supprimée", "l'absence est toujours là");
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
