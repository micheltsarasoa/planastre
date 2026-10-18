<?php session_start();
include_once("./objet.class.php");

$absence = new objet("absence","absence.php");

$absence->setTablename("absences");
$absence->addKey("NOM");
$absence->addKey("DATE_ABS");
if($absence->isAutoriser("MODIFIER"))
{
$absence->addAttribut("NOM","SELECT","users");
}
else
{
$absence->addAttribut("NOM");
$absence->addAttributMasque("NOM",$_SESSION["LOGIN"]);
}
$absence->addAttribut("DATE_ABS","DATE");
$absence->addAttribut("TYPE_ABS","SELECT");
$absence->addAttribut("VALID_ABS","CHECKBOX");
$absence->addAttribut("SAISI_PAR");
$absence->addAttributMasque("VALID_ABS",0);
$absence->addAttributMasque("SAISI_PAR",$_SESSION["LOGIN"]);

//YC 02/05/2012 ajout where DATE_ABS >= CURDATE()
$sql = "select NOM,DATE_ABS,TYPE_ABS,VALID_ABS,SAISI_PAR from absences where DATE_ABS >= CURDATE()";
$sqlName = "ABSENCES";
$absence->addRequete($sqlName,$sql);

$absence->addFiltre($sqlName,"absences","NOM","TEXT");
$absence->addFiltre($sqlName,"absences","DATE_ABS","DATE");
$absence->addFiltre($sqlName,"absences","DATE_ABS","DATE");
$absence->addFiltre($sqlName,"absences","TYPE_ABS","TEXT");
$absence->addFiltre($sqlName,"absences","VALID_ABS","TEXT");

$absence->identifier();

$absence->insert();
$absence->update();
$absence->valider();
$absence->addDroite($absence->form_modification($sqlName));
$absence->addDroite($absence->form_creation());
$absence->addDroite($absence->form_filtres());
$absence->addGauche($absence->form_selection($sqlName));

$absence->show();
 
?>