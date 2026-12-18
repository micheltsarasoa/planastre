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
$objet->addAttribut("TOUS","SELECT","roles","ROLE");

$objet->identifier();

$sqlName = "droit";
$sql = "SELECT PAGE, SUPPRIMER, AJOUTER, MODIFIER, FILTRER, SELECTIONNER, VISIBLE, TOUS FROM pages";

$objet->insert();
$objet->update();
$objet->delete();

$objet->addRequete($sqlName,$sql);
$contenu = $objet->form_selection($sqlName).$objet->form_modification($sqlName).$objet->form_creation();
$objet->addPage($contenu);

$objet->show();