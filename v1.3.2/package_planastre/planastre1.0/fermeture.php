<?php session_start();
include_once("./objet.class.php");

$fermeture = new objet("fermeture","fermeture.php");

$fermeture->setTablename("fermetures");
$fermeture->addKey("TMA");
$fermeture->addKey("DATE_FERM");
$fermeture->addAttribut("TMA","SELECT","tma","TMA");
$fermeture->addAttribut("DATE_FERM","DATE");

$sql = "select * from fermetures where DATE_FERM >= CURDATE()";
$sqlName = "FERMETURE";
$fermeture->addRequete($sqlName,$sql);
/*
$fermeture->addFiltre($sqlName,"fermeture","TMA","TEXT");
$fermeture->addFiltre($sqlName,"fermeture","DATE_FERM","DATE");
*/
$fermeture->identifier();

$fermeture->insert();
$fermeture->update();
$fermeture->delete();
$contenu = $fermeture->form_selection($sqlName).$fermeture->form_modification($sqlName).$fermeture->form_creation();
$fermeture->addPage($contenu);


$fermeture->show();
?>
