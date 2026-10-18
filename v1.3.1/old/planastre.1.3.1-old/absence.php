<?php session_start();
include_once("./objet.class.php");

$absence = new objet("absence","absence.php");
$absence->create_logfile();

$absence->setTablename("absences");
$absence->addKey("NOM");
$absence->addKey("DATE_ABS");
//YC 02/05/2012 ajout where DATE_ABS >= CURDATE()
if($absence->isAutoriser("TOUS"))
{
$sql = "select NOM,DATE_ABS,TYPE_ABS,VALID_ABS,SAISI_PAR from absences where DATE_ABS >= CURDATE() ";
}
else
{
$sql = "select NOM,DATE_ABS,TYPE_ABS,VALID_ABS,SAISI_PAR from absences where DATE_ABS >= CURDATE() AND NOM = '".$_SESSION["LOGIN"]."'";
}
//MGRR 11/01/2013: Peut modifier la validation des absences pour l'ADMIN.
$absence->addAttribut("NOM","SELECT","users");
$absence->addAttribut("DATE_ABS","DATE");
$absence->addAttribut("TYPE_ABS","SELECT");
$absence->addAttribut("VALID_ABS","CHECKBOX");
$absence->addAttribut("SAISI_PAR");
$absence->addAttributMasque("SAISI_PAR",$_SESSION["LOGIN"]);

if(!$absence->isAutoriser("SUPPRIMER") && !$absence->isAutoriser("FILTRER"))
{
$sql .= "AND NOM = '";
$sql .= $_SESSION["LOGIN"];
$sql .= "'";

$absence->addAttributMasque("NOM",$_SESSION["LOGIN"]);
$absence->addAttributMasque("VALID_ABS",0);
}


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
//27/03/2013 MGRR Ajout de la fonction de validation des absences et la fonction de suppression.
$absence->valider();
$absence->delete();

//27/03/2013 MGRR Modification de l'affichage de la page
$contenu = $absence->form_selection($sqlName).$absence->form_modification($sqlName).$absence->form_creation();
$absence->addPage($contenu);

$absence->show();
$absence->close_logfile();
?>