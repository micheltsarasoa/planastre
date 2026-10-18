<?php session_start(); 
include_once("./objet.class.php");

$objet = new objet("DROITS","droit.php");
$objet->setTablename("pages");
$objet->addKey("PAGE");
$objet->addAttribut("PAGE");
$objet->addAttribut("SUPPRIMER","SELECT","roles","ROLE");
$objet->addAttribut("AJOUTER","SELECT","roles","ROLE");
$objet->addAttribut("MODIFIER","SELECT","roles","ROLE");
$objet->addAttribut("FILTRER","SELECT","roles","ROLE");
$objet->addAttribut("SELECTIONNER","SELECT","roles","ROLE");
$objet->addAttribut("VISIBLE","SELECT","roles","ROLE");


$objet->identifier();

$sqlName = "droit";
$sql = "SELECT PAGE, SUPPRIMER, AJOUTER, MODIFIER, FILTRER, SELECTIONNER, VISIBLE FROM pages";

$objet->insert();
$objet->update();

$objet->addRequete($sqlName,$sql);

$objet->addDroite($objet->form_modification($sqlName)); 
//$objet->addDroite($objet->form_creation());
$objet->addGauche($objet->form_selection($sqlName));


$objet->show();