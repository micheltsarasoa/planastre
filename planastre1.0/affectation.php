<?php session_start();
include_once("./objet.class.php");

$affectation = new objet("affectation","affectation.php");

$affectation->setTablename("affectations");
$affectation->addKey("NOM");
$affectation->addKey("TMA");
$affectation->addAttribut("NOM","SELECT","users");
$affectation->addAttribut("TMA","SELECT","tma","TMA");
$affectation->addAttribut("NIVEAU");

if($affectation->isAutoriser("TOUS"))
{
$sql = "select * from affectations";
}
else
{
$sql = "select * from affectations where NOM = '".$_SESSION["LOGIN"]."'";
}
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
$affectation->delete();
$contenu = $affectation->form_selection($sqlName).$affectation->form_modification($sqlName).$affectation->form_creation();
$affectation->addPage($contenu);

$affectation->show();
?>