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
$objet->delete();
$objet->addRequete($sqlName,$sql);

$contenu = $objet->form_selection($sqlName).$objet->form_modification($sqlName).$objet->form_creation();

$objet->addPage($contenu);

$objet->show();
?>