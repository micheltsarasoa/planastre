<?php session_start();
include_once("./objet.class.php");

$astreintes = new objet("Pbastreintes","pbastreintes.php");

$astreintes->setTablename("none");
$astreintes->addKey("JOUR");
$astreintes->addKey("TMA");
//$astreintes->addKey("LISTE");
$astreintes->addAttribut("JOUR","DATE");
$astreintes->addAttribut("TMA","SELECT","tma");
//$astreintes->addAttribut("LISTE","SELECT");
//YC 27/03/2012
$astreintes->setTypeForm("LISTING");

//		(select jour from calendrier where jour between STR_TO_DATE(?,\'%d/%m/%Y\') and STR_TO_DATE(?,\'%d/%m/%Y\')) jours2, planastre.tma tma2 
$sql1 = 'select JOUR, TMA from 
	(
		select jours2.jour jour, TMA2.TMA tma , \'\' as Nb from 
		(select jour from calendrier where jour >= CURDATE()) jours2, planastre.tma tma2 
		where DAYOFWEEK(jours2.jour) between 2 and 6  
	 	and not exists
			(select 1 from planastre.fermetures fe
			where fe.tma = tma2.TMA and fe.date_ferm = jours2.jour)
	union
		select jour, tma, COUNT(NOM) from 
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
	) T2 group by jour, tma having max(Nb) = 0';
$sqlName1 = "PBASTREINTES1";
$astreintes->addRequete($sqlName1,$sql1);
$sql2 = 'select JOUR, TMA from 
	(
		select jours2.jour jour, TMA2.TMA tma , \'\' as Nb from 
		(select jour from calendrier where jour >= CURDATE()) jours2, planastre.tma tma2 
		where DAYOFWEEK(jours2.jour) between 2 and 6  
	 	and not exists
			(select 1 from planastre.fermetures fe
			where fe.tma = tma2.TMA and fe.date_ferm = jours2.jour)
	union
		select jour, tma, COUNT(NOM) from 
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
	) T2 group by jour, tma having max(Nb) = 1';
$sqlName2 = "PBASTREINTES2";
$astreintes->addRequete($sqlName2,$sql2);
/*
$astreintes->addFiltre($sqlName,"","JOUR","DATE");
$astreintes->addFiltre($sqlName,"","TMA","TEXT");
$astreintes->addFiltre($sqlName,"","LISTE","TEXT");
*/
//$astreintes->insert();
//$astreintes->update();

$astreintes->identifier();

//$astreintes->addDroite($astreintes->form_filtres());
$astreintes->addDiv($astreintes->form_selection($sqlName1,"&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Liste des jours où la tma n'a aucune personne:",60,20),40,20,2);
//$astreintes->addDiv($astreintes->form_selection($sqlName2,"&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Liste des jours où la tma n'a qu'une seule personne",60,60),60,120,2,8);
$astreintes->show();
//echo $astreintes->form_modification($sql); 
//echo $astreintes->form_creation();

?>