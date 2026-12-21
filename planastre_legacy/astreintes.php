<?php session_start();
include_once("./objet.class.php");

//JMS 18/12/2026 : même présentation que les autres plannings. Les requêtes sont dans planning_astreintes() (objet.class.php)
$astreintes = new objet("astreinte","astreintes.php");

$astreintes->setTablename("none");
$astreintes->identifier();
$astreintes->addPage($astreintes->planning_astreintes());
$astreintes->show();
//JMS fin modif

?>