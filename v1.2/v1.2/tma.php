<?php session_start();
include_once("./objet.class.php");

$tma = new objet("tma","tma.php");

$tma->setTablename("tma");
$tma->addKey("NOM");
$tma->addKey("LOGICIEL");
$tma->addAttribut("NOM");
$tma->addAttribut("LOGICIEL");
$tma->addAttribut("VERSION");

$sql = "select * from tma";
$sqlName = "TMA";
$tma->addRequete($sqlName,$sql);
/*
$tma->addFiltre($sqlName,"tma","NOM","TEXT");
$tma->addFiltre($sqlName,"tma","LOGICIEL","TEXT");
$tma->addFiltre($sqlName,"tma","VERSION","TEXT");
*/
$tma->identifier();


$tma->insert();
$tma->update();
$tma->addGauche($tma->form_selection($sqlName));
$tma->addDroite($tma->form_modification($sqlName)); 
$tma->addDroite($tma->form_creation());
//$tma->addDroite($tma->form_filtres());


$tma->show();
?>