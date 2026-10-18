<?php session_start();
include_once("./objet.class.php");

$astreintes = new objet("astreinte","astreintes.php");

$astreintes->setTablename("none");
$astreintes->addKey("JOUR");
$astreintes->addKey("TMA");
$astreintes->addKey("LISTE");
$astreintes->addAttribut("JOUR","DATE");
$astreintes->addAttribut("TMA","SELECT","tma");
$astreintes->addAttribut("LISTE","SELECT");

//		(select jour from calendrier where jour between STR_TO_DATE(?,\'%d/%m/%Y\') and STR_TO_DATE(?,\'%d/%m/%Y\')) jours2, planastre.tma tma2 
$sql = 'select JOUR, TMA AS NOM, max(Nb) LISTE from 
	(
		select jours2.jour jour, TMA2.nom tma , \'\' as Nb from 
		(select jour from calendrier where jour between CURDATE() and ADDDATE(CURDATE(),90)) jours2, planastre.tma tma2 
		where DAYOFWEEK(jours2.jour) between 2 and 6  
	 	and not exists
			(select 1 from planastre.fermetures fe
			where fe.tma = tma2.nom and fe.date_ferm = jours2.jour)
	union
		select jour, tma AS NOM, GROUP_CONCAT(CONCAT(NOM,\'-\',NIVEAU) ORDER BY NIVEAU SEPARATOR \'/\') from 
			(select jours.jour, af.TMA tma , af.nom nom, af.niveau from  
				(SELECT cal0.JOUR as jour
				FROM planastre.calendrier cal0 where jour >= CURDATE()) jours, planastre.affectations af
				where DAYOFWEEK(jours.jour) between 2 and 6
				and not exists
				(select absences.date_abs, affectations.tma, affectations.nom from planastre.absences absences,
	 			planastre.affectations affectations where absences.nom = AFFECTATIONS.NOM and 
				absences.date_abs=jours.jour and affectations.tma=af.tma and affectations.nom = af.nom)
				and not exists
				(select 1 from planastre.fermetures fe
				 where fe.tma = af.tma and fe.date_ferm = jours.jour)
			)  t1 group by jour,tma
	) T2 group by jour, tma having max(Nb) <=0';
$astreintes->addRequete("ASTREINTE",$sql);
//$astreintes->insert();
//$astreintes->update();

$astreintes->identifier();

$sqlAbs = "select NOM from tma";
$sqlOrd = "select JOUR from calendrier where FERIE = '0' and DAYOFWEEK(JOUR) between 2 and 6 and jour >= CURDATE()";
$sqlData = $sql;
$couleurs = array();
$textes = array();

$astreintes->addRequete("TMA",$sqlAbs);
$astreintes->addRequete("DATE",$sqlOrd);
$astreintes->addFiltre("DATE","calendrier","JOUR","DATE");
$astreintes->addFiltre("DATE","calendrier","JOUR","DATE");
$astreintes->addFiltre("ASTREINTE","users","LISTE","TEXT");
$filtres = $astreintes->form_filtres();

$astreintes->addDiv($astreintes->form_tableauCroise("TMA","NOM","DATE","JOUR","ASTREINTE","LISTE",$couleurs,$textes,"l_d_F",false,false,true,"DATE","JOUR"),100,100,0,0);
if($astreintes->isIE())
{
$astreintes->addDiv($filtres,100,100,0,50);
}
else
{
$astreintes->addDiv($filtres,100,100,0,0);
}
$astreintes->addFiltre("TMA","calendrier","JOUR","DATE");

$astreintes->show();
//echo $astreintes->form_modification($sql); 
//echo $astreintes->form_creation();

?>