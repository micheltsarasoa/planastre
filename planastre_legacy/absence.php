<?php session_start();

header("Content-Type:text/html; charset=iso-8859-1");
include_once("./objet.class.php");


$absence = new objet("absence","absence.php");

$absence->setTablename("absences");
$absence->addKey("NOM");
$absence->addKey("DATE_ABS");
$absence->addKey("MATIN");
$absence->addKey("APRES_MIDI");
//WSE 27/11/2020 : Ajout des commentaires
$absence->addKey("COMMENTAIRE");

//YC 02/05/2012 ajout where DATE_ABS >= CURDATE()
if($absence->isAutoriser("TOUS"))
{
//WSE 08/07/2020 : ajout de MATIN et APRES_MIDI pour intégrer les nouvelles colonnes
//WSE 27/11/2020 : + Ajout des commentaires
$sql = "select NOM,DATE_ABS,TYPE_ABS,VALID_ABS,SAISI_PAR, MATIN, APRES_MIDI,COMMENTAIRE from absences where DATE_ABS >= CURDATE() ";
}
else
{
//WSE 08/07/2020 : ajout de MATIN et APRES_MIDI pour intégrer les nouvelles colonnes
//WSE 27/11/2020 : + Ajout des commentaires
$sql = "select NOM,DATE_ABS,TYPE_ABS,VALID_ABS,SAISI_PAR,MATIN,APRES_MIDI,COMMENTAIRE from absences where DATE_ABS >= CURDATE() AND NOM = '".$_SESSION["LOGIN"]."'";
}


//MGRR 11/01/2013: Peut modifier la validation des absences pour l'ADMIN.
$absence->addAttribut("NOM","SELECT","users");
$absence->addAttribut("DATE_ABS","DATE");
$absence->addAttribut("TYPE_ABS","SELECT","absences");
$absence->addAttribut("VALID_ABS","CHECKBOX");
$absence->addAttribut("SAISI_PAR");
$absence->addAttributMasque("SAISI_PAR",$_SESSION["LOGIN"]);
$absence->addAttributMasque("VALID_ABS",0);
//WSE 08/07/2020 : ajout des colonnes matin et après-midi
$absence->addAttribut("MATIN","CHECKBOX");
$absence->addAttribut("APRES_MIDI","CHECKBOX");
//WSE 27/11/2020 ajout des commentaire sur les absences
$absence->addAttribut("COMMENTAIRE","TEXT");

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
$absence->addFiltre($sqlName,"absences","commentaire","TEXT");

$absence->identifier();

//WSE 15/07/2020: suppression de la fonction insert sur la page des absences, remplacée par la fonction insertMultiAbs()
//$absence->insert();
$absence->insertMultiAbs(); //insertion multiple des absences

$absence->update();

//27/03/2013 MGRR Ajout de la fonction de validation des absences et la fonction de suppression.
$absence->valider();
$absence->delete();

//WSE 15/07/2020 : ajout de la fonction de suppression multiple des absences
$absence->deleteMultiAbs();

$absence->addPage($absence->form_selection($sqlName));
$absence->addPage($absence->form_modification($sqlName));
$absence->addPage($absence->form_creation());

//WSE 10/07/2020 : Ajout du formulaire de suppression multiple des absences
$absence->addPage($absence->form_suppression("SUPP_ABSENCES"));

$absence->show();
?>