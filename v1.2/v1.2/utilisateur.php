<?php session_start(); 
include_once("./objet.class.php");

$user = new objet("utilisateur","utilisateur.php");

$user->setTablename("users");
$user->addKey("NOM");
$user->addAttribut("NOM");
$user->addAttribut("ROLE","SELECT","roles","ROLE");
$user->addAttribut("MDP","MD5");
$user->addAttributMasque("MDP","mdp");

$sql = "select NOM,ROLE,MDP from users";
$sqlName = "UTILISATEUR";

$user->identifier();

$user->insert();
$user->update();

$user->addRequete($sqlName,$sql);
//$user->addFiltre($sqlName,"users","NOM","TEXT");
//$user->addFiltre($sqlName,"users","ROLE","TEXT");
$user->addDroite($user->form_modification($sqlName)); 
$user->addDroite($user->form_creation());
//$user->addDroite($user->form_filtres());
$user->addGauche($user->form_selection($sqlName));


$user->show();
?>