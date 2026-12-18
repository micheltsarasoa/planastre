<?php session_start();
include_once("./objet.class.php");

$astreintes = new objet("Pbastreintes", "Pbastreintes.php");

$astreintes->setTablename("none");
$astreintes->addKey("JOUR");
$astreintes->addKey("TMA");
$astreintes->addKey("DemiJour");

$astreintes->addAttribut("JOUR", "DATE");
$astreintes->addAttribut("DemiJour", "SELECT");
$astreintes->addAttribut("TMA", "SELECT", "tma");

//YC 27/03/2012
$astreintes->setTypeForm("LISTING");

//WSE 31/07/2020 : Requête permettant de trouver les demi-journées problématiques
//JMS 18/12/2026 : sans les week-ends, les jours fériés et les jours de fermeture de la TMA (WHERE), comme le planning des attributions
$sql1 = "SELECT  CalendTMA.TMA, 
		CalendTMA.jour as JOUR,
		CalendTMA.DemiJour,
		Count(affectations.nom) - SUM(CASE WHEN (CalendTMA.demiJour='AM' AND absences.matin=1) OR (CalendTMA.demiJour='PM' AND absences.apres_midi=1) THEN 1 ELSE 0 END) as NbPers
FROM
	(SELECT TMA, ferie, jour, DemiJour 
		FROM (tma CROSS JOIN 
		(SELECT jour, 'AM' AS DemiJour, ferie FROM calendrier WHERE jour >= CURDATE() and jour <= ADDDATE(CURDATE(),90)
		UNION 
		SELECT jour, 'PM' AS  DemiJour, ferie  FROM calendrier WHERE jour >= CURDATE() and jour <= ADDDATE(CURDATE(),90))      
	AS CalDemiJour)
 )AS CalendTMA

LEFT OUTER JOIN fermetures ON fermetures.TMA = CalendTMA.TMA AND fermetures.date_ferm= CalendTMA.jour
LEFT OUTER JOIN affectations ON affectations.TMA = CalendTMA.TMA
LEFT OUTER JOIN absences ON absences.nom = affectations.nom AND  absences.date_abs = CalendTMA.jour

WHERE CalendTMA.ferie=0 AND ISNULL(fermetures.date_ferm) AND DAYOFWEEK(CalendTMA.jour) between 2 and 6

group by JOUR, demiJour, TMA

HAVING NbPers =0

ORDER BY JOUR, DemiJour";

//WSE fin modification

$sqlName1 = "PBASTREINTES1";


$astreintes->addRequete($sqlName1, $sql1);
$sql2 = 'select JOUR, TMA from 
	(
		select jours2.jour jour, tma2.TMA tma , \'\' as Nb from 
		(select jour from calendrier where jour >= CURDATE()) jours2, tma tma2 
		where DAYOFWEEK(jours2.jour) between 2 and 6  
	 	and not exists
			(select 1 from fermetures fe
			where fe.tma = tma2.TMA and fe.date_ferm = jours2.jour)
	union
		select jour, tma, COUNT(NOM) from 
			(select jours.jour, af.TMA tma , af.nom nom, af.niveau from  
				(SELECT cal0.JOUR as jour
				FROM calendrier cal0 where jour >= CURDATE()) jours, affectations af
				where DAYOFWEEK(jours.jour) between 2 and 6
				and not exists
				(select absences.date_abs, affectations.tma, affectations.nom from absences absences,
	 			affectations affectations where absences.nom = affectations.NOM and 
				absences.date_abs=jours.jour and affectations.tma=af.tma and affectations.nom = af.nom)
				and not exists
				(select 1 from fermetures fe
				 where fe.tma = af.tma and fe.date_ferm = jours.jour)
			)  t1 group by jour,tma
	) T2 group by jour, tma having max(Nb) = 1';
$sqlName2 = "PBASTREINTES2";
$astreintes->addRequete($sqlName2, $sql2);

$astreintes->identifier();

$astreintes->addDiv($astreintes->form_selection($sqlName1, "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Liste des jours où la tma n'a aucune personne:", 60, 20), 40, 20, 2);
$astreintes->show();
