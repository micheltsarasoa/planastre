<?php session_start();
include_once("./objet.class.php");

$astreintes = new objet("Pbastreintes","pbastreintes.php");

$astreintes->setTablename("none");
$astreintes->addKey("JOUR");
$astreintes->addKey("TMA");

//WSE 31/07/2020
// $astreintes->addKey("MATIN");
// $astreintes->addKey("APRES_MIDI");
// $astreintes->addAttribut("MATIN","CHECKBOX");
// $astreintes->addAttribut("APRES_MIDI","CHECKBOX");


//$astreintes->addKey("LISTE");
$astreintes->addAttribut("JOUR","DATE");
$astreintes->addAttribut("TMA","SELECT","tma");
//$astreintes->addAttribut("LISTE","SELECT");
//YC 27/03/2012
$astreintes->setTypeForm("LISTING");

//WSE 31/07/2020 : Mise en forme de la requête SQL et modification pour tenir compte des demi-journées (ajout de la ligne AND (absences.matin = 1 OR absences.apres_midi =1))
$sql1 = 'SELECT JOUR, TMA 
FROM 
(
	SELECT jours2.jour jour, TMA2.TMA tma , \'\' as Nb 
	FROM 
	(
		SELECT jour 				
		FROM calendrier 			
		WHERE jour >= CURDATE()		
	) 
	jours2, planastre.tma tma2 
	WHERE DAYOFWEEK(jours2.jour) BETWEEN 2 AND 6 	
		AND NOT EXISTS								
		(
		SELECT 1 
		FROM planastre.fermetures fe 
		WHERE fe.tma = tma2.TMA AND fe.date_ferm = jours2.jour
		) 
UNION 
	SELECT jour, tma, COUNT(NOM) 									
	FROM 
	(
		SELECT jours.jour, af.TMA tma , af.nom nom, af.niveau 	
		FROM 
		(
			SELECT cal0.JOUR AS jour 
			FROM planastre.calendrier cal0 
			WHERE jour >= CURDATE()
		) 
		jours, planastre.affectations af 
	WHERE DAYOFWEEK(jours.jour) BETWEEN 2 AND 6 
		AND NOT EXISTS 
		(
			SELECT absences.date_abs, absences.matin, absences.apres_midi, affectations.tma, affectations.nom 
			FROM planastre.absences absences, planastre.affectations affectations 
			WHERE absences.nom = AFFECTATIONS.NOM 
				AND absences.date_abs=jours.jour 
				AND affectations.tma=af.tma 
				AND affectations.nom = af.nom
				AND (absences.matin = 1 OR absences.apres_midi =1)
		) 
		AND NOT EXISTS 
		(
			SELECT 1 
			FROM planastre.fermetures fe 
			WHERE fe.tma = af.tma 
			AND fe.date_ferm = jours.jour
		) 
	) 
	t1 group by jour,tma 
)
T2 group by jour, tma having max(Nb) = 0';

//WSE fin modification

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

$astreintes->identifier();

$astreintes->addDiv($astreintes->form_selection($sqlName1,"&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Liste des jours où la tma n'a aucune personne:",60,20),40,20,2);
$astreintes->show();

?>