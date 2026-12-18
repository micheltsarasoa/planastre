<?php session_start();
include_once("./objet.class.php");

$responsable = new objet("responsable","responsables.php");

$responsable->setTablename("responsables");
$responsable->addKey("NOM");
$responsable->addKey("TMA");
$responsable->addAttribut("NOM","SELECT","users");
$responsable->addAttribut("TMA","SELECT","tma","TMA");

if($responsable->isAutoriser("TOUS"))
{
	$sql = "select * from responsables ORDER BY NOM";
}
else
{
	$sql = "select * from responsables where NOM = '".$_SESSION["LOGIN"]."' ORDER BY NOM";
}
$sqlName = "RESPONSABLES";

$responsable->addRequete($sqlName,$sql);

$responsable->identifier();

$responsable->insert();
$responsable->update();
$responsable->delete();
$contenu = $responsable->form_selection($sqlName).$responsable->form_modification($sqlName).$responsable->form_creation();
$responsable->addPage($contenu);

$responsable->show();
?>