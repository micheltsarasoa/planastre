<?php session_start();
include_once("./objet.class.php");

$calendrier = new objet("calendrier d'astreinte","calendrier.php");

$calendrier->setTablename("calendrier");
$calendrier->addKey("JOUR");
$calendrier->addKey("FERIE");
$calendrier->addAttribut("JOUR","DATE");
$calendrier->addAttribut("FERIE","CHECKBOX");

$sql = "select * from calendrier";
$sqlName = "CALENDRIER";
$calendrier->addRequete($sqlName,$sql);
$calendrier->addFiltre($sqlName,"calendrier","JOUR","DATE");
$calendrier->addFiltre($sqlName,"calendrier","JOUR","DATE");
$calendrier->addFiltre($sqlName,"calendrier","FERIE","TEXT");
$calendrier->identifier();

$calendrier->insert();
$calendrier->update();
$calendrier->addDroite($calendrier->form_modification($sqlName)); 
$calendrier->addDroite($calendrier->form_creation());
$calendrier->addDroite($calendrier->form_filtres());
$calendrier->addGauche($calendrier->form_selection($sqlName));

$calendrier->show();
?>
