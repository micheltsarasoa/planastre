<?php
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Se connecter, se déconnecter, changer son mot de passe.
 *
 * Chaque test porte un titre lisible (TestDox), affiché par "phpunit --testdox".
 * En cas d'échec, le message dit le problème, ce qui était attendu et ce qui a été constaté (voir CasDeTest::verifier).
 */
final class ConnexionTest extends CasDeTest
{
    #[TestDox('Un visiteur non connecté voit le formulaire de connexion, et seulement les pages Accueil et A propos')]
    public function testUnVisiteurNonConnecteVoitLeFormulaireEtLesDeuxPagesPubliques(): void
    {
        $accueil = (new Navigateur())->ouvrir('index.php');

        $this->verifier(str_contains($accueil, "Formulaire d'identification"),
            "ÉCHEC : la page d'accueil n'affiche pas le formulaire de connexion à un visiteur non connecté.",
            'le formulaire de connexion', 'pas de formulaire');
        $this->verifierListe(['Accueil', 'A propos'], $this->menu($accueil),
            "FAILLE DE DROITS : le menu d'un visiteur non connecté n'est pas celui attendu.");
    }

    #[TestDox('Le formulaire de connexion étiquette ses champs : cliquer sur « Login » ou « Mot de passe » place le curseur dans le bon champ')]
    public function testLesChampsDuFormulaireDeConnexionSontEtiquetes(): void
    {
        $accueil = (new Navigateur())->ouvrir('index.php');

        foreach (['Login' => 'inputLogin', 'Mot de passe' => 'inputMdp'] as $etiquette => $champ) {
            $this->verifier(preg_match("#<label for=['\"]{$champ}['\"][^>]*>{$etiquette}</label>#", $accueil) === 1,
                "ÉCHEC : le texte « $etiquette » du formulaire de connexion n'est pas relié à son champ.",
                "une étiquette « $etiquette » reliée au champ $champ", "pas d'étiquette reliée");
        }
    }

    #[TestDox('MARTIN (utilisateur) se connecte avec son mot de passe')]
    public function testLeBonMotDePasseConnecte(): void
    {
        $navigateur = new Navigateur();
        $this->seConnecter($navigateur, 'MARTIN', 'mdp-martin');
        $compte = $this->compteConnecte($navigateur);

        $this->verifier($compte === 'MARTIN', 'ÉCHEC : ' . self::qui('MARTIN') . " n'a pas pu se connecter avec son mot de passe.",
            'connecté en tant que MARTIN', $compte === null ? "personne n'est connecté" : "connecté en tant que $compte");
        $this->verifier(!str_contains($navigateur->ouvrir('index.php'), "Formulaire d'identification"),
            "ÉCHEC : le formulaire de connexion reste affiché après la connexion.",
            'plus de formulaire de connexion', 'le formulaire est toujours là');
    }

    #[DataProvider('identifiantsRefuses')]
    #[TestDox('La connexion est refusée : $_dataName')]
    public function testDeMauvaisIdentifiantsSontRefuses(string $nom, string $motDePasse): void
    {
        $navigateur = new Navigateur();
        $reponse = $this->seConnecter($navigateur, $nom, $motDePasse);
        $compte = $this->compteConnecte($navigateur);

        $this->verifier($compte === null, "FAILLE : la connexion a été acceptée avec le nom « $nom » et le mot de passe « $motDePasse ».",
            'connexion refusée', "connecté en tant que $compte");
        $this->verifier(str_contains($reponse, 'Login ou mot de passe incorrect'),
            "ÉCHEC : la connexion avec le nom « $nom » et le mot de passe « $motDePasse » n'affiche pas le message de refus.",
            'le message « Login ou mot de passe incorrect »', "pas de message de refus (la page a peut-être planté)");
    }

    public static function identifiantsRefuses(): array
    {
        return [
            'mauvais mot de passe' => ['MARTIN', 'faux'],
            'mot de passe vide' => ['MARTIN', ''],
            'mot de passe d\'un autre compte' => ['MARTIN', 'mdp-dupont'],
            'compte inconnu' => ['INCONNU', 'mdp-martin'],
            'injection SQL dans le nom' => ["MARTIN' OR '1'='1", 'faux'],
            'injection SQL avec commentaire' => ["MARTIN' -- ", 'faux'],
            'injection SQL avec barre oblique' => ['MARTIN\\', ' OR 1=1 -- '],
        ];
    }

    #[TestDox('La déconnexion ferme la session de MARTIN (utilisateur)')]
    public function testLaDeconnexionFermeLaSession(): void
    {
        $navigateur = $this->navigateurDe('MARTIN');
        $navigateur->ouvrir('index.php?LOGOUT');
        $compte = $this->compteConnecte($navigateur);

        $this->verifier($compte === null, 'FAILLE : ' . self::qui('MARTIN') . ' est toujours connecté après la déconnexion.',
            "personne n'est connecté", "connecté en tant que $compte");
    }

    #[TestDox('MARTIN et DUPONT (utilisateurs), connectés dans deux navigateurs, ont chacun leur propre session')]
    public function testDeuxNavigateursOntDesSessionsSeparees(): void
    {
        $navigateurs = ['MARTIN' => $this->navigateurDe('MARTIN'), 'DUPONT' => $this->navigateurDe('DUPONT')];

        foreach ($navigateurs as $nom => $navigateur) {
            $compte = $this->compteConnecte($navigateur);
            $this->verifier($compte === $nom, "FAILLE : le navigateur de " . self::qui($nom) . " affiche une autre session.",
                "connecté en tant que $nom", $compte === null ? "personne n'est connecté" : "connecté en tant que $compte");
        }
    }

    #[TestDox('MARTIN (utilisateur) change son mot de passe, sans toucher à celui des autres')]
    public function testChangerSonMotDePasse(): void
    {
        $reponse = $this->navigateurDe('MARTIN')->envoyer('mdp.php', ['MDP1' => 'mdp-martin', 'MDP2' => 'nouveau', 'MDP3' => 'nouveau']);

        $this->verifier(str_contains($reponse, 'Mot de passe modifié avec succès'), "ÉCHEC : le changement de mot de passe n'est pas confirmé.",
            'le message « Mot de passe modifié avec succès »', 'pas de message de confirmation');
        $this->verifier($this->peutSeConnecter('MARTIN', 'nouveau'), 'ÉCHEC : ' . self::qui('MARTIN') . ' ne peut pas se connecter avec son nouveau mot de passe.',
            'connexion acceptée', 'connexion refusée');
        $this->verifier(!$this->peutSeConnecter('MARTIN', 'mdp-martin'), 'FAILLE : ' . self::qui('MARTIN') . ' peut encore se connecter avec son ancien mot de passe.',
            'connexion refusée', 'connexion acceptée');
        $this->verifier($this->peutSeConnecter('DUPONT', 'mdp-dupont'), 'ÉCHEC : le mot de passe de ' . self::qui('DUPONT') . ' a changé aussi.',
            'DUPONT se connecte toujours avec son mot de passe', 'connexion refusée');
    }

    #[DataProvider('changementsRefuses')]
    #[TestDox('Le changement de mot de passe est refusé : $_dataName')]
    public function testUnChangementDeMotDePasseIncorrectEstRefuse(string $ancien, string $nouveau, string $confirmation, string $message): void
    {
        $reponse = $this->navigateurDe('MARTIN')->envoyer('mdp.php', ['MDP1' => $ancien, 'MDP2' => $nouveau, 'MDP3' => $confirmation]);

        $this->verifier(str_contains($reponse, $message), "ÉCHEC : le refus du changement de mot de passe n'est pas expliqué.",
            "le message « $message »", 'pas ce message');
        $this->verifier($this->peutSeConnecter('MARTIN', 'mdp-martin'), 'FAILLE : le mot de passe de ' . self::qui('MARTIN') . ' a changé malgré le refus.',
            'MARTIN se connecte toujours avec son mot de passe', 'connexion refusée');
    }

    public static function changementsRefuses(): array
    {
        return [
            'ancien mot de passe faux' => ['faux', 'nouveau', 'nouveau', 'Mot de passe incorrect'],
            'confirmation différente' => ['mdp-martin', 'nouveau', 'autre', 'Les nouveaux mot de passe saisis sont différents'],
        ];
    }
}
