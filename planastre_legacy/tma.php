<?php session_start();
ob_start(); //JMS 18/12/2026 : nécessaire pour l'export CSV
include_once("./objet.class.php");

$tma = new objet("tma","tma.php");

$tma->setTablename("tma");
$tma->addKey("TMA");
$tma->addKey("LOGICIEL");
$tma->addAttribut("TMA");
$tma->addAttribut("LOGICIEL");
$tma->addAttribut("VERSION");

$sql = "select * from tma";
$sqlName = "TMA";
$tma->addRequete($sqlName,$sql);
/*
$tma->addFiltre($sqlName,"tma","TMA","TEXT");
$tma->addFiltre($sqlName,"tma","LOGICIEL","TEXT");
$tma->addFiltre($sqlName,"tma","VERSION","TEXT");
*/
$tma->identifier();


$tma->insert();
$tma->update();
//JMS 18/12/2026 : suppression de la TMA complète avec confirmation
$tma->telechargerExportTma();
$tma->deleteTma();
//JMS fin modif
$contenu = $tma->form_selection($sqlName).$tma->form_modification($sqlName).$tma->form_creation();
$tma->addPage($contenu);

$tma->show();
?>