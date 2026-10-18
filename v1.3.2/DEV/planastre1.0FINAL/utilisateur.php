<?php session_start(); 
include_once("./objet.class.php");

$user = new objet("utilisateur","utilisateur.php");

$user->setTablename("users");
$user->addKey("NOM");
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

$user->addRequete($sqlName,$sql);
//$user->addFiltre($sqlName,"users","NOM","TEXT");
//$user->addFiltre($sqlName,"users","ROLE","TEXT");
$user->addPage($user->form_modification($sqlName));
$user->addPage($user->form_creation());
$user->addPage($user->form_selection($sqlName));


//$user->addDroite($user->form_filtres());

$user->show();
?>