<?php session_start();
include_once("./objet.class.php");

$affectation = new objet("affectation","affectation.php");

$affectation->setTablename("affectations");
$affectation->addKey("NOM");
$affectation->addKey("TMA");
$affectation->addAttribut("NOM","SELECT","users");
$affectation->addAttribut("TMA","SELECT","tma","NOM");
$affectation->addAttribut("NIVEAU");

$sql = "select * from affectations";
$sqlName = "AFFECTATIONS";

$affectation->addRequete($sqlName,$sql);
/*
$affectation->addFiltre($sqlName,"affectations","NOM","TEXT");
$affectation->addFiltre($sqlName,"affectations","TMA","TEXT");
$affectation->addFiltre($sqlName,"affectations","NIVEAU","TEXT");
*/
$affectation->identifier();

$affectation->insert();
$affectation->update();
$affectation->addDroite($affectation->form_modification($sqlName)); 
$affectation->addDroite($affectation->form_creation());
/*
$affectation->addDroite($affectation->form_filtres());
*/
$affectation->addGauche($affectation->form_selection($sqlName));

$affectation->show();
?>