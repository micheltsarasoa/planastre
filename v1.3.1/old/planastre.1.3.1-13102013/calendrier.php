<?php session_start();
include_once("./objet.class.php");

$calendrier = new objet("calendrier d'astreinte","calendrier.php");
//MGRR 11/10/2013: Permet de tenir automatiquement à jour: date aujourd'hui + 3 mois dans le calendrier
$calendrier->addDayInCalendar();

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

$calendrier->insert();
$calendrier->update();
$calendrier->delete();
$contenu = $calendrier->form_selection($sqlName).$calendrier->form_modification($sqlName).$calendrier->form_creation();
$calendrier->addPage($contenu);
//$calendrier->addDroite($calendrier->form_filtres());


$calendrier->show();
?>
