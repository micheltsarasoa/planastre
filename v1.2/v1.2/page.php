<?php session_start(); 
include_once("./objet.class.php");

$objet = new objet("PAGES","page.php");
$objet->setTablename("pages");
$objet->addKey("PAGE");
$objet->addAttribut("ORDRE");
$objet->addAttribut("PAGE");
$objet->addAttribut("URL");
$objet->addAttribut("IMAGE");

$objet->identifier();

$sqlName = "page";
$sql = "SELECT ORDRE,PAGE,URL,IMAGE FROM pages order by pages.ORDRE ASC";

$objet->insert();
$objet->update();

$objet->addRequete($sqlName,$sql);

$objet->addDroite($objet->form_modification($sqlName)); 
$objet->addDroite($objet->form_creation());
$objet->addGauche($objet->form_selection($sqlName));


$objet->show();
?>