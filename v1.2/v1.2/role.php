<?php session_start(); 
include_once("./objet.class.php");

$objet = new objet("ROLE","role.php");
$objet->setTablename("roles");
$objet->addKey("ROLE");
$objet->addAttribut("ROLE");
$objet->addAttribut("NIVEAU");

$objet->identifier();

$sqlName = "role";
$sql = "SELECT ROLE, NIVEAU FROM roles";

$objet->insert();
$objet->update();

$objet->addRequete($sqlName,$sql);

$objet->addDroite($objet->form_modification($sqlName)); 
$objet->addDroite($objet->form_creation());
$objet->addGauche($objet->form_selection($sqlName));


$objet->show();
?>