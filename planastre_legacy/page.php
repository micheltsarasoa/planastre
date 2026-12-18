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
$objet->delete();
$objet->addRequete($sqlName,$sql);

$contenu = $objet->form_selection($sqlName).$objet->form_modification($sqlName).$objet->form_creation();
$objet->addPage($contenu);

$objet->show();
?>