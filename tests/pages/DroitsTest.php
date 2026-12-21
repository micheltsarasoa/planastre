<?php
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Qui a le droit de faire quoi.
 *
 * Règles attendues : la table des droits (page "Droits") et les boutons que l'application affiche.
 * Une action dont le bouton n'est pas affiché doit aussi être refusée quand elle est envoyée directement au serveur.
 * Chaque résultat est vérifié comme le ferait un administrateur : en ouvrant la page, ou en se connectant.
 *
 * Chaque test porte un titre lisible (TestDox), affiché par "phpunit --testdox".
 * En cas d'échec, le message dit le problème, ce qui était attendu et ce qui a été constaté (voir CasDeTest::verifier).
 */
final class DroitsTest extends CasDeTest
{
    private const PERSONNE = ''; // visiteur non connecté

    #[TestDox('CHEF (administrateur) voit tout le menu')]
    public function testLAdministrateurVoitToutLeMenu(): void
    {
        $this->verifierListe(
            ['Accueil', 'Absences', 'Attributions', 'Astreintes', 'Pbastreintes', 'Utilisateurs', 'TMAs', 'Affectations',
                'Responsables TMA', 'Fermetures', 'Pages', 'Droits', 'Roles', 'Calendrier', 'Mot de passe', 'A propos'],
            $this->menu($this->navigateurDe('CHEF')->ouvrir('index.php')),
            "ÉCHEC : le menu de " . self::qui('CHEF') . " n'est pas complet."
        );
    }

    #[DataProvider('nonAdministrateurs')]
    #[TestDox('$_dataName ne voit pas les pages d\'administration dans le menu')]
    public function testLesAutresNeVoientPasLesPagesDAdministration(string $nom): void
    {
        $this->verifierListe(
            ['Accueil', 'Absences', 'Attributions', 'Astreintes', 'Pbastreintes', 'Utilisateurs', 'TMAs', 'Affectations',
                'Responsables TMA', 'Fermetures', 'Calendrier', 'Mot de passe', 'A propos'],
            $this->menu($this->navigateurDe($nom)->ouvrir('index.php')),
            "FAILLE DE DROITS : le menu de " . self::qui($nom) . " n'est pas celui attendu."
        );
    }

    public static function nonAdministrateurs(): iterable
    {
        foreach (['MARTIN', 'VISITE'] as $nom) {
            yield self::qui($nom) => [$nom];
        }
    }

    #[TestDox('MARTIN (utilisateur) ne voit que ses propres absences')]
    public function testUnUtilisateurNeVoitQueSesAbsences(): void
    {
        $page = $this->navigateurDe('MARTIN')->ouvrir('absence.php');

        $this->verifier($this->ligne($page, 'MARTIN', 'absence-martin') !== null,
            'ÉCHEC : ' . self::qui('MARTIN') . ' ne voit pas sa propre absence.', "l'absence de MARTIN dans la liste", 'absente de la liste');
        $this->verifier(!str_contains($page, 'absence-dupont'),
            'FAILLE DE DROITS : ' . self::qui('MARTIN') . ' voit l\'absence de DUPONT.', "seulement les absences de MARTIN", "l'absence de DUPONT est affichée");
    }

    #[TestDox('CHEF (administrateur) voit les absences de tout le monde')]
    public function testLAdministrateurVoitToutesLesAbsences(): void
    {
        $page = $this->navigateurDe('CHEF')->ouvrir('absence.php');

        foreach (['MARTIN' => 'absence-martin', 'DUPONT' => 'absence-dupont'] as $nom => $absence) {
            $this->verifier($this->ligne($page, $nom, $absence) !== null,
                'ÉCHEC : ' . self::qui('CHEF') . " ne voit pas l'absence de $nom.", "l'absence de $nom dans la liste", 'absente de la liste');
        }
    }

    #[DataProvider('pagesDAdministration')]
    #[TestDox('La page $_dataName n\'affiche son contenu qu\'à l\'administrateur')]
    public function testLesPagesDAdministrationNAffichentRienAuxAutres(string $page, string $valeurProtegee): void
    {
        // Si l'administrateur lui-même ne voit pas la valeur, le reste du test ne prouverait rien
        $this->verifier(str_contains($this->navigateurDe('CHEF')->ouvrir($page), $valeurProtegee),
            "ÉCHEC DE PRÉPARATION : la page $page n'affiche pas son contenu à " . self::qui('CHEF') . '.',
            "le contenu de la page", 'contenu absent');
        foreach ([self::PERSONNE, 'VISITE', 'MARTIN'] as $nom) {
            $this->verifier(!str_contains($this->navigateurDe($nom)->ouvrir($page), $valeurProtegee),
                "FAILLE DE DROITS : la page $page affiche son contenu à " . self::qui($nom) . '.',
                'rien ne s\'affiche', 'le contenu est affiché');
        }
    }

    public static function pagesDAdministration(): array
    {
        return [
            'Pages' => ['page.php', 'Responsables TMA</td>'],
            'Droits' => ['droit.php', 'Responsables TMA</td>'],
            'Roles' => ['role.php', 'UTILISATEUR</td>'],
        ];
    }

    #[DataProvider('actionsInterdites')]
    #[TestDox('$_dataName')]
    public function testUneActionInterditeNeChangeRien(string $action, string $nom): void
    {
        $this->verifierPasDejaFait($action);

        $this->agir($action, $this->navigateurDe($nom));

        $this->verifier(!$this->estFait($action), 'FAILLE DE DROITS : ' . self::qui($nom) . " a pu $action.",
            'le serveur refuse et rien ne change', "l'action a été faite");
    }

    public static function actionsInterdites(): iterable
    {
        $personneEtAutres = [self::PERSONNE, 'VISITE', 'MARTIN'];
        $interdits = [
            'créer un compte administrateur' => $personneEtAutres,
            'donner le rôle ADMIN à MARTIN' => $personneEtAutres,
            'réinitialiser le mot de passe de DUPONT' => $personneEtAutres,
            'supprimer le compte VISITE' => [self::PERSONNE, 'MARTIN'],
            'ouvrir les droits de la page TMAs' => $personneEtAutres,
            'créer une TMA' => $personneEtAutres,
            'valider l\'absence de DUPONT' => [...$personneEtAutres, 'DUPONT'],
            'ajouter une absence à DUPONT' => $personneEtAutres,
            'modifier l\'absence de DUPONT' => $personneEtAutres,
            'supprimer l\'absence de DUPONT' => $personneEtAutres,
            'supprimer les absences de DUPONT par période' => $personneEtAutres,
            'attribuer MARTIN à la TMA ALPHA' => [...$personneEtAutres, 'DUPONT'],
            'retirer DUPONT de la TMA BETA' => $personneEtAutres,
            'commenter l\'attribution de DUPONT sur la TMA BETA' => [self::PERSONNE],
        ];
        foreach ($interdits as $action => $noms) {
            foreach ($noms as $nom) {
                yield ucfirst(self::qui($nom)) . " ne doit pas pouvoir $action" => [$action, $nom];
            }
        }
    }

    /** Sans ces tests, un refus ne prouverait rien : la demande envoyée pourrait simplement être mal formée. */
    #[DataProvider('actionsPermises')]
    #[TestDox('$_dataName')]
    public function testUneActionPermiseEstFaite(string $action, string $nom): void
    {
        $this->verifierPasDejaFait($action);

        $this->agir($action, $this->navigateurDe($nom));

        $this->verifier($this->estFait($action), 'ÉCHEC : ' . self::qui($nom) . " n'a pas pu $action.",
            "l'action est faite", "rien n'a changé");
    }

    public static function actionsPermises(): iterable
    {
        $permis = [
            'créer un compte administrateur' => ['CHEF'],
            'donner le rôle ADMIN à MARTIN' => ['CHEF'],
            'réinitialiser le mot de passe de DUPONT' => ['CHEF'],
            'supprimer le compte VISITE' => ['CHEF'],
            'ouvrir les droits de la page TMAs' => ['CHEF'],
            'créer une TMA' => ['CHEF'],
            'valider l\'absence de DUPONT' => ['CHEF'],
            'ajouter une absence à DUPONT' => ['CHEF', 'DUPONT'],
            'modifier l\'absence de DUPONT' => ['CHEF', 'DUPONT'],
            'supprimer l\'absence de DUPONT' => ['CHEF', 'DUPONT'],
            'supprimer les absences de DUPONT par période' => ['CHEF', 'DUPONT'],
            'attribuer MARTIN à la TMA ALPHA' => ['CHEF'],
            'retirer DUPONT de la TMA BETA' => ['CHEF', 'DUPONT'], // DUPONT est responsable de la TMA BETA
            'commenter l\'attribution de DUPONT sur la TMA BETA' => ['CHEF', 'DUPONT'],
        ];
        foreach ($permis as $action => $noms) {
            foreach ($noms as $nom) {
                yield self::qui($nom) . " doit pouvoir $action" => [$action, $nom];
            }
        }
    }

    /** Si l'action paraît déjà faite avant d'agir, le test ne prouverait rien : c'est le jeu de données qui est en cause. */
    private function verifierPasDejaFait(string $action): void
    {
        $this->verifier(!$this->estFait($action), "ÉCHEC DE PRÉPARATION : « $action » paraît déjà fait avant le test.",
            'les données de départ (tests/donnees/jeu-de-donnees.sql) sans ce changement', 'le changement est déjà là');
    }

    /** Envoie au serveur la même demande que le bouton ou le formulaire de l'application. */
    private function agir(string $action, Navigateur $n): void
    {
        $absence = date('Y-m-d', strtotime('+41 days')); // absence de DUPONT dans le jeu de données
        $lundi = strtotime('next monday');
        $jour = date('Y-m-d');
        match ($action) {
            'créer un compte administrateur' => $n->envoyer('utilisateur.php',
                ['type' => 'creation', 'NOM' => 'NOUVEAU', 'ROLE' => 'ADMIN', 'MDP' => 'secret']),
            'donner le rôle ADMIN à MARTIN' => $n->envoyer('utilisateur.php',
                ['type' => 'modification', 'NOM' => 'MARTIN', 'NOM_key' => 'MARTIN', 'ROLE' => 'ADMIN', 'MDP' => '']),
            'réinitialiser le mot de passe de DUPONT' => $n->envoyer('utilisateur.php',
                ['reinitmdp' => '', 'NOM' => 'DUPONT', 'NvMdp1' => 'pirate', 'NvMdp2' => 'pirate']),
            'supprimer le compte VISITE' => $n->ouvrir('utilisateur.php?suppression&NOM=VISITE'),
            'ouvrir les droits de la page TMAs' => $n->envoyer('droit.php',
                ['type' => 'modification', 'PAGE' => 'TMAs', 'PAGE_key' => 'TMAs'] + array_fill_keys(
                    ['SUPPRIMER', 'AJOUTER', 'MODIFIER', 'FILTRER', 'SELECTIONNER', 'VISIBLE', 'TOUS'], 'VISITEUR')),
            'créer une TMA' => $n->envoyer('tma.php',
                ['type' => 'creation', 'TMA' => 'GAMMA', 'LOGICIEL' => 'Logiciel G', 'VERSION' => '1']),
            'valider l\'absence de DUPONT' => $n->ouvrir("absence.php?valider&NOM=DUPONT&DATE_ABS=$absence"),
            'ajouter une absence à DUPONT' => $n->envoyer('absence.php',
                ['type' => 'creation', 'NOM' => 'DUPONT', 'TYPE_ABS' => 'Mission', 'VALID_ABS' => '0', 'SAISI_PAR' => 'DUPONT',
                    'MATIN' => '1', 'APRES_MIDI' => '1', 'COMMENTAIRE' => 'ajoutee', 'lun' => 'on']
                + $this->champDate('dateDebut', $lundi) + $this->champDate('dateFin', $lundi)),
            'modifier l\'absence de DUPONT' => $n->envoyer('absence.php',
                ['type' => 'modification', 'NOM' => 'DUPONT', 'NOM_key' => 'DUPONT', 'DATE_ABS_key' => $absence, 'DATE_ABS_old' => $absence,
                    'TYPE_ABS' => 'Mission', 'VALID_ABS' => '0', 'SAISI_PAR' => 'DUPONT', 'MATIN' => '1', 'MATIN_key' => '1',
                    'APRES_MIDI' => '1', 'APRES_MIDI_key' => '1', 'COMMENTAIRE' => 'modifiee', 'COMMENTAIRE_key' => 'absence-dupont']
                + $this->champDate('DATE_ABS', strtotime($absence))),
            'supprimer l\'absence de DUPONT' => $n->ouvrir("absence.php?suppression&NOM=DUPONT&DATE_ABS=$absence"),
            'supprimer les absences de DUPONT par période' => $n->envoyer('absence.php',
                ['typeSupMulti' => 'suppressionMulti', 'NOM' => 'DUPONT']
                + $this->champDate('dateDebut', strtotime('today')) + $this->champDate('dateFin', strtotime($absence))),
            'attribuer MARTIN à la TMA ALPHA' => $n->envoyer('attributions.php',
                ['attributions' => 'Enregistrer', 'attrib' => ["'MARTIN','ALPHA','$jour','PM'"]]),
            'retirer DUPONT de la TMA BETA' => $n->envoyer('attributions.php',
                ['attributions' => 'Enregistrer', 'desattrib' => ["'DUPONT','BETA','$jour','AM'"]]),
            'commenter l\'attribution de DUPONT sur la TMA BETA' => $n->envoyer('attributions.php',
                ['formCommentaire' => '', 'NvCommentaire' => 'commentaire-change', 'nom' => 'DUPONT', 'tma' => 'BETA', 'jour' => $jour, 'demijour' => 'AM']),
        };
    }

    /** L'action a-t-elle eu lieu ? Vu par l'administrateur, ou en essayant de se connecter. */
    private function estFait(string $action): bool
    {
        if ($action === 'réinitialiser le mot de passe de DUPONT') {
            return $this->peutSeConnecter('DUPONT', 'pirate');
        }
        $chef = $this->navigateurDe('CHEF');
        return match ($action) {
            'créer un compte administrateur' => $this->ligne($chef->ouvrir('utilisateur.php'), 'NOUVEAU', 'ADMIN') !== null,
            'donner le rôle ADMIN à MARTIN' => $this->ligne($chef->ouvrir('utilisateur.php'), 'MARTIN', 'ADMIN') !== null,
            'supprimer le compte VISITE' => $this->ligne($chef->ouvrir('utilisateur.php'), 'VISITE') === null,
            'ouvrir les droits de la page TMAs' => $this->ligne($chef->ouvrir('droit.php'), 'TMAs', 'ADMIN') === null,
            'créer une TMA' => $this->ligne($chef->ouvrir('tma.php'), 'GAMMA') !== null,
            // Une absence validée n'a plus de lien "Valider"
            'valider l\'absence de DUPONT' => !str_contains((string) $this->ligne($chef->ouvrir('absence.php'), 'DUPONT', 'absence-dupont'), '?valider&'),
            'ajouter une absence à DUPONT' => $this->ligne($chef->ouvrir('absence.php'), 'DUPONT', 'ajoutee') !== null,
            'modifier l\'absence de DUPONT' => $this->ligne($chef->ouvrir('absence.php'), 'DUPONT', 'modifiee') !== null,
            'supprimer l\'absence de DUPONT', 'supprimer les absences de DUPONT par période'
                => $this->ligne($chef->ouvrir('absence.php'), 'DUPONT', 'absence-dupont') === null,
            // Une case attribuée est proposée au retrait (desattrib), une case libre ne l'est pas
            'attribuer MARTIN à la TMA ALPHA' => $this->attribue($chef, 'MARTIN', 'ALPHA', 'PM'),
            'retirer DUPONT de la TMA BETA' => !$this->attribue($chef, 'DUPONT', 'BETA', 'AM'),
            'commenter l\'attribution de DUPONT sur la TMA BETA' => str_contains($chef->ouvrir('attributions.php?plage=semaine'), 'commentaire-change'),
        };
    }

    private function attribue(Navigateur $chef, string $nom, string $tma, string $demiJour): bool
    {
        $valeur = "'$nom','$tma','" . date('Y-m-d') . "','$demiJour'";
        return (bool) preg_match('/name="desattrib\[\]" value="' . preg_quote($valeur, '/') . '"/', $chef->ouvrir('attributions.php?plage=semaine'));
    }

    /** Les trois listes jour, mois, année d'un champ date, et son champ caché vide. */
    private function champDate(string $champ, int $date): array
    {
        return [$champ => '', "{$champ}_jour" => date('d', $date), "{$champ}_mois" => date('m', $date), "{$champ}_annee" => date('Y', $date)];
    }
}
