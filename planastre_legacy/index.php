<?php session_start();
include_once("./objet.class.php");
$home = new objet("Home","index.php");
if($home->identifier())
{
$sqlAbs = "select JOUR from calendrier";
$sqlAbs2 = "select distinct TYPE_ABS from absences";
$sqlOrd = "select NOM from users";
$sqlOrd2 = $sqlOrd;

//On voit que l'équipe (si switch est à 1 et si on est administrateur et que le switch est à 0)
//if(($home->isAdmin() && (isset($_GET['SWITCHER']) && $_GET["SWITCHER"] == '1') OR (!isset($_GET['SWITCHER'])) AND ((isset($_GET["SWITCHER"]) && $_GET["SWITCHER"] == '1') OR ($home->isLogged() && !isset($_GET["SWITCHER"]) && !$home->isAdmin())))
if(($home->isLogged() AND !$home->isAdmin() AND !isset($_GET["SWITCHER"])) OR (isset($_GET["SWITCHER"]) && $_GET["SWITCHER"] == '1'))
{
	$sqlEquipe="select distinct NOM 
				from affectations 
				inner join (select distinct TMA from affectations where affectations.NOM = '".$_SESSION["LOGIN"]."')t1 on affectations.TMA = t1.TMA 
				UNION
				select NOM
				from users 
				where nom='".$_SESSION["LOGIN"]."'";
$sqlOrd = "select distinct NOM from affectations inner join (select distinct TMA from affectations where affectations.NOM = '".$_SESSION["LOGIN"]."')t1 on affectations.TMA = t1.TMA";
//YC 24/04/2012 ajout CONCAT( absences.VALID_ABS) as TYPE_ABS
$sqlData1 = "select absences.DATE_ABS AS 'JOUR', absences.NOM, CONCAT(absences.TYPE_ABS,absences.VALID_ABS) as TYPE_ABS, count(*) as 'nb' from absences 
inner join users on users.NOM = absences.NOM 
inner join calendrier on calendrier.JOUR = absences.DATE_ABS 
inner join (".$sqlOrd.")t2 on absences.NOM = t2.NOM
group by absences.DATE_ABS, absences.NOM, absences.TYPE_ABS having count(*) > 0
";
$sqlData = "
(
".$sqlData1."
)
UNION
(
SELECT calendrier.JOUR, users.NOM, 'JNO' as 'TYPE_ABS', '' as 'nb'
FROM calendrier, users 
WHERE (DAYOFWEEK(calendrier.JOUR) IN (1,7)) OR (calendrier.FERIE = 1)
order by calendrier.JOUR ASC
)";
//Evolution pour améliorer le traitement: AND calendrier.JOUR between DATE_ADD(calendrier.JOUR,INTERVAL -3 MONTH) AND DATE_ADD(calendrier.JOUR,INTERVAL 3 MONTH)
}
//On voit tout le monde
else
{
	$sqlEquipe = "SELECT DISTINCT NOM from affectations;";
$sqlData = "
(
select absences.DATE_ABS AS 'JOUR', absences.NOM, CONCAT(absences.TYPE_ABS,absences.VALID_ABS) as TYPE_ABS 
FROM absences 
order by absences.DATE_ABS ASC
)
UNION
(
SELECT calendrier.JOUR, users.NOM, 'JNO' as 'TYPE_ABS' 
FROM calendrier, users 
WHERE (DAYOFWEEK(calendrier.JOUR) IN (1,7)) OR (calendrier.FERIE = 1)
order by calendrier.JOUR ASC
)";
//Evolution pour améliorer le traitement: AND calendrier.JOUR between DATE_ADD(calendrier.JOUR,INTERVAL -3 MONTH) AND DATE_ADD(calendrier.JOUR,INTERVAL 3 MONTH)

//$sqlData = "select calendrier.JOUR, absences.* from calendrier left join absences on calendrier.JOUR = absences.DATE_ABS  inner join users on users.NOM = absences.NOM where calendrier.jour between CURDATE() and ADDDATE(CURDATE(),183)";
}
$sqlData2 = "select NOM,TYPE_ABS, count(*) AS 'NOMBRE' from absences where ";
//YC 06/04/2012 couleurs
//YC 02/05/2012 ajout gestion Maladie
$couleurs = array("JNO" => "#DDDDDD" ,"Mission1" => "indianred","Mission0" => "indianred","Temps Partiel1" => "mediumspringgreen","Temps Partiel0" => "mediumspringgreen","Congés1" => "mediumspringgreen","Congés0" => "mediumspringgreen","RTT1" => "mediumspringgreen","RTT0" => "mediumspringgreen","Maladie1" => "lightblue","Maladie0" => "lightblue");
$textes = array("Mission1" => "M","Temps Partiel1" => "A","Congés1" => "A","RTT1" => "A","Maladie1" => "A","Mission0" => "m","Temps Partiel0" => "a","Congés0" => "a","RTT0" => "a","Maladie0" => "a");
$home->addRequete("ABS",$sqlAbs);
$home->addRequete("ORD",$sqlOrd);
$home->addRequete("DATA",$sqlData);
/*
if(!$home->isFirefox())
{
$home->addDiv("<div class='alert alert-error'>
Attention: Cette application fonctionne de manière optimale avec Firefox. Vous pouvez télécharger Firefox <a href='http://www.mozilla.org/fr/download/?product=firefox-11.0&os=win&lang=fr'>ici</a>.
</div>");
}*/
if(!$home->isLogged())
{
$home->addPage($home->form_identification());
}
else
{
	//JMS 18/12/2026 : bouton placé à gauche du sélecteur de plage (.planning-switch)
	if((!isset($_GET["SWITCHER"]) AND $home->isAdmin()) || (isset($_GET["SWITCHER"]) && $_GET["SWITCHER"] == '0'))
	{
	$form = "<form method='get' action='index.php' class='planning-switch'><input type='hidden' name='SWITCHER' value='1'><input type='submit' value='Planning Equipe'></form>";
	}
	else
	{
	$form = "<form method='get' action='index.php' class='planning-switch'><input type='hidden' name='SWITCHER' value='0'><input type='submit' value='Planning Domaine'></form>";
	}
$home->legende_abs();
$home->addPage($form);
}
$home->addPage($home->planning_absences($sqlEquipe));
//$home->addPage($home->form_tableauCroise("ABS","JOUR","ORD","NOM","DATA","TYPE_ABS",$couleurs,$textes,"l d m",true,false,true,40,"ABS","JOUR"));
$home->show();
}
else
{
echo "<script>document.location.href='./index.php';</script>";
}
?>

