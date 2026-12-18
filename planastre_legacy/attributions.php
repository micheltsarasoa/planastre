<?php session_start();
header("Content-Type:text/html; charset=iso-8859-1");
include_once("./objet.class.php");

$attributions = new objet("attributions","attributions.php");

$attributions->addKey("ID");
$attributions->addAttribut("JOUR");
$attributions->addAttribut("TMA");
$attributions->addAttribut("MATIN");
$attributions->addAttribut("APRES_MIDI");

if($attributions->isAutoriser("TOUS"))
{
$tma = "SELECT affectations.TMA, count(*) as NB FROM affectations GROUP BY TMA ORDER BY TMA";
$tma_respo="SELECT TMA from responsables ORDER BY TMA;";
}
else
{
	$tma="select distinct TMA, count(*) AS NB from affectations 
Where TMA in (select TMA from affectations where affectations.nom='".$_SESSION["LOGIN"]."' UNION select TMA from responsables where responsables.nom='".$_SESSION["LOGIN"]."')
group by TMA";
	$tma_respo="SELECT TMA from responsables where responsables.nom='".$_SESSION["LOGIN"]."' ORDER BY TMA;"; 
}
$sqlName = "AFFECTATIONS";

$attributions->addRequete($sqlName,$tma);

$attributions->legende_pec();
$attributions->ajout_attribution();
$attributions->modif_commentaire();
$attributions->addPage($attributions->form_modif_commentaire());
$attributions->addPage($attributions->planning_pec($tma,$tma_respo));



$attributions->show();
