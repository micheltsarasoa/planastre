<?php session_start();
include_once("./objet.class.php");

$fermeture = new objet("fermeture","fermeture.php");

$fermeture->setTablename("fermetures");
$fermeture->addKey("TMA");
$fermeture->addKey("DATE_FERM");
$fermeture->addAttribut("TMA","SELECT","tma","NOM");
$fermeture->addAttribut("DATE_FERM","DATE");

$sql = "select * from fermetures";
$sqlName = "FERMETURE";
$fermeture->addRequete($sqlName,$sql);
/*
$fermeture->addFiltre($sqlName,"fermeture","TMA","TEXT");
$fermeture->addFiltre($sqlName,"fermeture","DATE_FERM","DATE");
*/
$fermeture->identifier();

$fermeture->insert();
$fermeture->update();
$fermeture->addDroite($fermeture->form_modification($sqlName)); 
$fermeture->addDroite($fermeture->form_creation());
//$fermeture->addDroite($fermeture->form_filtres());
$fermeture->addGauche($fermeture->form_selection($sqlName));

$fermeture->show();
?>
