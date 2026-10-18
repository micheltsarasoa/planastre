<?php session_start();
include_once("./objet.class.php");
$calendrier = new objet("calendrier d'astreinte","calendrier.php");

$calendrier->setTablename("calendrier");
$calendrier->addKey("JOUR");
$calendrier->addKey("FERIE");
$calendrier->addAttribut("JOUR","DATE");
$calendrier->addAttribut("FERIE","CHECKBOX");

$sql = "select * from calendrier where JOUR >= CURDATE()";
$sqlName = "CALENDRIER";
$calendrier->addRequete($sqlName,$sql);
$calendrier->addFiltre($sqlName,"calendrier","JOUR","DATE");
$calendrier->addFiltre($sqlName,"calendrier","JOUR","DATE");
$calendrier->addFiltre($sqlName,"calendrier","FERIE","TEXT");
$calendrier->identifier();

//WSE 15/07/2020 : suppression de la fonction insert() remplacée par la fonction insertMultiCal();
//$calendrier->insert();
$calendrier->insertMultiCal();
//WSE fin modif

$calendrier->update();
$calendrier->delete();

$contenu = $calendrier->form_selection($sqlName).$calendrier->form_modification($sqlName).$calendrier->form_creation();
$calendrier->addPage($contenu);

$calendrier->show();
?>
