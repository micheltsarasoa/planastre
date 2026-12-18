<?php session_start(); 
include_once("./objet.class.php");

$user = new objet("utilisateur","utilisateur.php");

//Nom de la table correspondant à l'objet
$user->setTablename("users");

//Tableau contenant les clés primaires
$user->addKey("NOM");

//Ajoute un attribut à l'objet : les attributs correspondent en général aux champs d'une table
$user->addAttribut("NOM");
$user->addAttribut("ROLE","SELECT","roles","ROLE");
$user->addAttribut("MDP","MD5");
$user->addAttributMasque("MDP","");

if($user->isAutoriser("TOUS"))
{
$sql = "select NOM,ROLE,MDP from users";
}
else
{
$sql = "select NOM,ROLE,MDP from users where NOM = '".$_SESSION["LOGIN"]."'";
}
$sqlName = "UTILISATEUR";

$user->identifier();

$user->insert();
$user->update();
$user->delete();

//WSE 15/07/2020 : ajout de la fonction de réinitialisation du mot de passe :
$user->reinit_mdp();
//WSE fin modif

$user->addRequete($sqlName,$sql);
//$user->addFiltre($sqlName,"users","NOM","TEXT");
//$user->addFiltre($sqlName,"users","ROLE","TEXT");

$user->addPage($user->form_modification($sqlName));
$user->addPage($user->form_creation());
$user->addPage($user->form_selection($sqlName));

//WSE 02/07/2020 : ajout du formulaire de réinitialisation de mdp
$user->addPage($user->form_reinit_mdp($sqlName));
//WSE fin modif




//$user->addDroite($user->form_filtres());

$user->show();
?>