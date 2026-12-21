<?php
include_once("./datetimefr.class.php");
class objet
{
	var $nom; //Nom de l'objet
	var $tablename;//Nom de la table correspondant à l'objet
	var $attributs = array();//Tableau des attributs contenant le type de champs de l'attribut (DATE, CHECKBOX, SELECT, TEXT)
	var $attributTable = array();//Tableau des attributs contenant le nom des tables
	var $attributMasques = array();//Tableau des attributs à masquer
	var $keys = array();//Tableau contenant les clés primaires
	var $join = array();//Tableau contenant les jointures *Non utilisé*
	var $url;//Url de l'objet
	var $fieldType = array();//Tableau contenant les types de champs dans la base de données
	var $dbh;//Objet PDO pour connexion à la base de données
	//YC 27/03/2012 
	var $typeForm;
	var $menu = "";//Html de l'emplacement MENU
	var $BlocGauche = false;//Détermine si le bloc à gauche est affiché
	var $BlocDroite = false;//Détermine si le bloc à droite est affiché
	var $BlocPage = false;//Détermine si le bloc Page (toute la largeur de la page) est affiché
	var $BlocDiv = false;//Détermine s'il y a des blocs div à afficher.
	var $tableDiv = array();//Table de div
	var $gauche = "";//Html de l'emplacement Gauche
	var $droite = "";//Html de l'emplacement Droite
	var $page = "";//Html de l'emplacement Page
	var $role;//Role de l'utilisateur connecté
	var $autorisations = array();//Tableau contenant les autorisations
	var $filtres = array();//Tableau contenant les filtres sur le nom d'une requête
	var $isFiltre = false;
	var $requetes = array();//Tableau contenant la liste des requêtes.
	var $dsn;
	var $login;
	var $mdp;
	
	var $logfile;
	
	/*Objet(string nom)
	Constructeur de Objet:
	Initialise le nom de l'objet, mets toutes les autorisations à 0, et récupère le role de l'utilisateur s'il est connecté.
	lecture: autoriser(), isLogged()
	ecriture: nom, role
	*/
	function __construct($nom,$url)
	{
		$this->nom = $nom;
		$this->url = $url;
		
		$this->dsn = 'mysql:host=localhost;dbname=planastre_db;charset=utf8';
		$this->login = 'planastre_user';
		$this->mdp = file_get_contents('/etc/planastre/db-password');
	
		if ($this->mdp === false) {
        		throw new RuntimeException('Lecture du mot de passe MariaDB impossible.');
    		}
	
		$this->dbh = new PDO($this->dsn, $this->login, $this->mdp);
		$this->dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

		if($this->isLogged())
		{
			$this->role = $_SESSION["ROLE"];
		}
	$this->autoriser();
	}
	/*
	Génère un fichier crypté contenant les informations de connexion à la base de donnée à partir d'un fichier source en csv contenant
	dsn,login,mot de passe
	*/
	function encrypt($source = "./source.txt",$file = "./cle.txt", $key = "spc integration")
	{
		if(file_exists($source))
		{
		$text = file_get_contents($source);
		$iv_size = mcrypt_get_iv_size(MCRYPT_RIJNDAEL_256, MCRYPT_MODE_ECB);
		$iv = mcrypt_create_iv($iv_size, MCRYPT_RAND);
		$crypttext = mcrypt_encrypt(MCRYPT_RIJNDAEL_256, $key, $text, MCRYPT_MODE_ECB, $iv);
		file_put_contents($file,$crypttext);
		unlink($source);
		}
	}
	/*
	Transforme la chaine cryptée en chaine de caractère dsn,login,mot de passe.
	*/
	function decrypt($file = "./cle.txt", $key = "spc integration")
	{
		$key=$key."\0";
		$text = file_get_contents($file);
		$iv_size = mcrypt_get_iv_size(MCRYPT_RIJNDAEL_256, MCRYPT_MODE_ECB);
		$iv = mcrypt_create_iv($iv_size, MCRYPT_RAND);
		$decrypttext = mcrypt_decrypt(MCRYPT_RIJNDAEL_256, $key, $text, MCRYPT_MODE_ECB, $iv);
		return $decrypttext;
	}
	/*void addGauche(string form = "")
	Ajoute le contenu en paramètre dans le bloc de Gauche.
	lecture: NA
	ecriture: BlocGauche, Gauche
	*/
	function addGauche($form = "")
	{
		if($form != "")
		{
		$this->BlocGauche = true;
		$this->gauche .= $form."<br>";
		}
	}
	/*void addDroite(string form = "")
	Ajoute le contenu en paramètre dans le bloc de Droite.
	lecture: NA
	ecriture: BlocDroite, Droite
	*/
	function addDroite($form = "")
	{
		if($form != "")
		{
		$this->BlocDroite = true;
		$this->droite .= $form."<br>";
		}
	}
	/*void addPage(string form = "")
	Ajoute le contenu en paramètre dans le bloc Page.
	lecture: NA
	ecriture: BlocPage, Page
	*/
	function addPage($form = "")
	{
		if($form != "")
		{
		$this->BlocPage = true;
		$this->page .= $form."<br>";
		}
	}
	/*
	Ajoute le contenu dans un div dont on peut paramétrer la taille et la position dans la fenêtre.
	*/
	function addDiv($contenu = "",$width = 100,$height = 100,$left = 0,$top = 0)
	{
	array_push($this->tableDiv,"<div class='row' style='width:".$width."%;height:".$height."%;margin-left:".$left."%;margin-top:".$top."%;'>".$contenu."</div>");
	$this->BlocDiv = true;
	}
	/*void addMenu(void)
	Ajoute le menu (barre en haut de la page)
	c'est la class navbar qui est utilisé pour afficher le menu.
	Il contient tout les liens vers les pages du site.
	Seuls les liens Accueil et A propos sont accessibles sans authentification.
	Quand le lien correspond à la page courante, ce dernier est mis en surbrillance.
	lecture: url
	ecriture: menu
	*/
	function addMenu()
	{
	$menu = "
		<div class='navbar'>
		<div class='navbar-inner'>
		<div class='container'>
		<ul class='nav'>";
		
		if(isset($_SESSION["LOGIN"]))
		{
		$login = $_SESSION["LOGIN"];
		$sql1 = "SELECT roles.NIVEAU FROM users INNER JOIN roles ON users.ROLE = roles.ROLE WHERE users.NOM = '".$login."' ";
		$sql2 = "SELECT pages.PAGE,pages.URL,pages.IMAGE,roles.NIVEAU FROM pages INNER JOIN roles ON pages.VISIBLE = roles.ROLE INNER JOIN (".$sql1.")t on t.NIVEAU >= roles.NIVEAU ORDER BY pages.ORDRE ASC";
			foreach  ($this->dbh->query($sql2) as $row)
			{
				$menu .= "<li";
				if($this->url == $row["URL"])
				{
				$menu .= " class='active'";
				}
				$menu .="><a href='./".$row['URL']."'><span class='".$row['IMAGE']."'></span>&nbsp;".$row['PAGE']."</a></li>";
			}
		$menu .= "<li><a href='./index.php?LOGOUT'><span class='icon-off icon-white'></span>&nbsp;Déconnexion (".$_SESSION["LOGIN"].")</a></li>";	
		}
		else
		{
		$menu .= "<li";
		if($this->url == "index.php")
		{
		$menu .= " class='active'";
		}
		$menu .= "><a href='./index.php'><span class='icon-home icon-white'></span>&nbsp;Accueil</a></li>";
		$menu .= "<li";
		if($this->url == "version.php")
		{
		$menu .= " class='active'";
		}
		$menu .= "><a href='./version.php'><span class='icon-info-sign icon-white'></span>&nbsp;A propos</a></li>";
		}
		$menu .="
		<ul>
		</div>
		</div>
		</div>";
		return $menu;
	}
	/*void addKey(string $key)
	Ajoute une clé primaire (pré requis: doit correspondre à un attribut)
	lecture: NA
	ecriture: keys
	*/
	function addKey($key)
	{
		array_push($this->keys,$key);
	}
	/*
	Détermine si keyname est une clé
	*/
	function isKey($keyname)
	{
		foreach($this->keys as $key)
		{
			if($key == $keyname)
			{
			return true;
			}
		}
		return false;
	}
	/*void addAttribut(string attribut, string type, string tablename)
	Ajoute un attribut à l'objet : les attributs correspondent en général aux champs d'une table ou d'une requête
	Le type peut être TEXT (texte), SELECT (menu déroulant), CHECBOX (valeur 0 ou 1), DATE (date)
	tablename détermine le nom de la table vers lequel l'attribut doit récupéré ses données (surtout utilisé pour les menus déroulants)
	11/04/2012 MGRR: Prise en compte du nom du champ car peut être différent dans la table mère.
	lecture: tablename
	ecriture: attributs, attributTable
	*/
	function addAttribut($attribut,$type = "NULL",$tablename = "",$fieldname = "")
	{
		$this->attributs[$attribut] = $type;
		if($tablename == "" && $fieldname == "")
		{
		$this->attributTable[$attribut] = array($this->tablename,$attribut);
		}
		elseif($tablename == "")
		{
		$this->attributTable[$attribut] = array($this->tablename,$attribut);
		}
		elseif($fieldname == "")
		{
		$this->attributTable[$attribut] = array($tablename,$attribut);
		}
		else
		{
		$this->attributTable[$attribut] = array($tablename,$fieldname);
		}
	}
	/*void addAttributMAsque(string attribut, string valeur_par_default)
	Détermine les attributs à masquer dans les formulaires.
	Permet d'affecter à ses attributs une valeur par défaut.
	lecture: NA
	ecriture: attributMasques
	*/
	function addAttributMasque($attribut,$valeur_par_default = 0)
	{
		$this->attributMasques[$attribut] = $valeur_par_default;
	}
	/*void autoriser(int supprimer,int ajouter,int modifier,int filtrer,int selectionner)
	Cette fonction est le firewall de l'application. Elle bloque l'accès à des fonctionnalités de l'application en fonction du niveau de role.
	Plus le niveau de role est élevé plus l'utilisateur a accès à des parties de l'application.
	lecture: NA
	ecriture: autorisations.
	04/06/2013	MGRR	Ajout du droit TOUS
	*/
	function autoriser()
	{
		$this->autorisations["SUPPRIMER"] = false;//capacité de supprimer
		$this->autorisations["AJOUTER"] = false;//capacité d'ajouter
		$this->autorisations["MODIFIER"] = false;//capacité de modifier toutes les valeurs
		$this->autorisations["FILTRER"] = false;//capacité de modifier ses valeurs uniquement
		$this->autorisations["SELECTIONNER"] = false;//capacité de sélectionner
		$this->autorisations["TOUS"] = false;//capacité d'impact sur toutes les données.
		$supprimer = "";
		$ajouter = "";
		$modifier = "";
		$filtrer = "";
		$selectionner = "";
		$tous = "";
		if(isset($_SESSION["LOGIN"]))
		{
		$login = $_SESSION["LOGIN"];
		$sql1 = "SELECT SUPPRIMER, AJOUTER, MODIFIER, FILTRER, SELECTIONNER, TOUS FROM pages WHERE URL = '".$this->url."'";
			foreach($this->dbh->query($sql1) as $row)
			{
				$supprimer = $row["SUPPRIMER"];
				$ajouter = $row["AJOUTER"];
				$modifier = $row["MODIFIER"];
				$filtrer = $row["FILTRER"];
				$selectionner = $row["SELECTIONNER"];
				$tous = $row["TOUS"];
			}
			$sql2 = "SELECT roles.ROLE FROM roles INNER JOIN (SELECT roles.NIVEAU FROM users INNER JOIN roles ON users.ROLE = roles.ROLE WHERE users.NOM = '".$login."')t on roles.NIVEAU <= t.NIVEAU";
			foreach($this->dbh->query($sql2) as $row2)
			{

				if(isset($row2["ROLE"]) && $row2["ROLE"] == $supprimer)
				{
				$this->autorisations["SUPPRIMER"] = true;
				}
				if(isset($row2["ROLE"]) && $row2["ROLE"] == $ajouter)
				{
				$this->autorisations["AJOUTER"] = true;
				}
				if(isset($row2["ROLE"]) && $row2["ROLE"] == $modifier)
				{
				$this->autorisations["MODIFIER"] = true;
				}
				if(isset($row2["ROLE"]) && $row2["ROLE"] == $filtrer)
				{
				$this->autorisations["FILTRER"] = true;
				}
				if(isset($row2["ROLE"]) && $row2["ROLE"] == $selectionner)
				{
				$this->autorisations["SELECTIONNER"] = true;
				}
				if(isset($row2["ROLE"]) && $row2["ROLE"] == $tous)
				{
				$this->autorisations["TOUS"] = true;
				}
			}
		}
	}
	function isAutoriser($droit = "MODIFIER")
	{
	return $this->autorisations[$droit];
	}
	function isAdmin()
	{
	return $this->role == "ADMIN";
	}
	/*string calendrier(string nom, date datevalue)
	retourne l'html d'un calendrier composé de 3 menu déroulant:
	le premier correspond aux jours de 1 à 31. Ceci sera stocké dans $nom_jour.
	le second correspond aux mois de 1 à 12. Ceci sera stocké dans $nom_mois.
	le dernier correspond aux années de 2010 à 2030. Ceci sera stocké dans $nom_annee
	si une date est passé en paramètre, le calendrier sera initialisé à cette date sinon il sera initialisé à la date d'aujourd'hui.
	lecture: NA
	ecriture: NA
	*/
	function calendrier($nom, $datevalue = "")
	{
	$date = new datetime($datevalue);
	$tabDate = getDate($date->getTimestamp());
	$form = "<input type='hidden' name='".$nom."' value=''>";
	//JMS 18/12/2026 : js/calendrier.js masque les trois listes de ce bloc et les remplit depuis un calendrier
	$form .= "<span class='cal-champ'>";
	$form .= "<select name='".$nom."_jour' style='width:55px;'>";
	for($i=1;$i<32;$i++)
	{
	if($i < 10)
	{
	$form .= "<option value='0".$i."' ";
	}
	else
	{
	$form .= "<option value='".$i."' ";
	}
	
		if($tabDate["mday"] == $i)
		{
		$form .= "selected";
		}
	$form .= ">".$i."</option>";
	}
	$form .= "</select>";
	$form .= "<select name='".$nom."_mois' style='width:55px;'>";
	for($i=1;$i<13;$i++)
	{
	if($i < 10)
	{
	$form .= "<option value='0".$i."' ";
	}
	else
	{
	$form .= "<option value='".$i."' ";
	}
	
		if($tabDate["mon"] == $i)
		{
		$form .= "selected";
		}
	$form .= ">".$i."</option>";
	}
	$form .= "</select>";
	$form .= "<select name='".$nom."_annee' style='width:65px;'>";
	for($i=date("Y");$i<date("Y")+10;$i++)
	{
	$form .= "<option value='".$i."' ";
		if($tabDate["year"] == $i)
		{
		$form .= "selected";
		}
	$form .=">".$i."</option>";
	}
	$form .= "</select></span>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
	return $form;
	}
	/*JMS 18/12/2026 : jours fériés à griser dans le calendrier de saisie, au format AAAA-MM-JJ.
	Jusqu'au dernier jour de la table calendrier, ce sont ceux de la table (comme dans les plannings).
	Au-delà, les 11 jours fériés nationaux sont calculés.
	*/
	function jours_feries()
	{
		$annee = (int)date("Y");
		$dernier = (string)$this->dbh->query("SELECT MAX(JOUR) FROM calendrier")->fetchColumn();
		$requete = $this->dbh->prepare("SELECT JOUR FROM calendrier WHERE FERIE = 1 AND JOUR >= ?");
		$requete->execute(array($annee."-01-01"));
		$feries = $requete->fetchAll(PDO::FETCH_COLUMN);

		for($a=$annee;$a<$annee+10;$a++)
		{
			foreach($this->feries_nationaux($a) as $jour)
			{
				if($jour > $dernier)
				{
					$feries[] = $jour;
				}
			}
		}
		return $feries;
	}
	/*JMS 18/12/2026 : les 11 jours fériés nationaux d'une année, au format AAAA-MM-JJ*/
	function feries_nationaux($a)
	{
		$jours = array();
		foreach(array("01-01","05-01","05-08","07-14","08-15","11-01","11-11","12-25") as $jour)
		{
			$jours[] = $a."-".$jour;
		}
		//Dimanche de Pâques (calendrier grégorien)
		$siecle = intdiv($a,100);
		$lune = (19*($a%19) + $siecle - intdiv($siecle,4) - intdiv($siecle-intdiv($siecle+8,25)+1,3) + 15) % 30;
		$semaine = (32 + 2*($siecle%4) + 2*intdiv($a%100,4) - $lune - ($a%100)%4) % 7;
		$correction = intdiv($a%19 + 11*$lune + 22*$semaine,451);
		$n = $lune + $semaine - 7*$correction + 114;
		$paques = new DateTimeImmutable($a."-".intdiv($n,31)."-".($n%31+1));
		foreach(array(1,39,50) as $ecart)//Lundi de Pâques, Ascension, lundi de Pentecôte
		{
			$jours[] = $paques->modify("+".$ecart." days")->format("Y-m-d");
		}
		return $jours;
	}
	/*JMS 18/12/2026 : 1 si le jour (AAAA-MM-JJ) est un jour férié national, sinon 0 (colonne FERIE)*/
	function est_ferie($jour)
	{
		return (int)in_array($jour,$this->feries_nationaux((int)substr($jour,0,4)));
	}
	/*JMS 18/12/2026 : prolonge la table calendrier pour couvrir les 24 prochains mois, jours fériés compris.
	Appelée à chaque connexion. Ajoute seulement les jours après le dernier jour saisi : les jours existants ne sont jamais modifiés.
	Une erreur est écrite dans le journal de PHP, sans empêcher la connexion.
	*/
	function prolonger_calendrier()
	{
		try
		{
			$fin = new DateTimeImmutable("today +24 months");
			$dernier = $this->dbh->query("SELECT MAX(JOUR) FROM calendrier")->fetchColumn();
			$jour = $dernier ? new DateTimeImmutable($dernier." +1 day") : new DateTimeImmutable("today");
			$valeurs = array();
			$feries = array();
			for(;$jour<=$fin;$jour=$jour->modify("+1 day"))
			{
				$a = (int)$jour->format("Y");
				if(!isset($feries[$a]))
				{
					$feries[$a] = $this->feries_nationaux($a);
				}
				$date = $jour->format("Y-m-d");
				$valeurs[] = "('".$date."',".(int)in_array($date,$feries[$a]).")";
			}
			if(count($valeurs) > 0)
			{
				//IGNORE : deux connexions simultanées peuvent ajouter les mêmes jours
				$this->dbh->exec("INSERT IGNORE INTO calendrier (JOUR,FERIE) VALUES ".implode(",",$valeurs));
			}
		}
		catch(Exception $e)
		{
			error_log("Planastre : prolongation du calendrier impossible : ".$e->getMessage());
		}
	}
	//JMS fin modif
	/*void setTablename(string tablename)
	Modifie le nom de la table de l'objet.
	lecture: NA
	ecriture: tablename
	*/
	function setTablename($tablename)
	{
	$this->tablename = $tablename;
	}
	/*void setUrl(string url)
	Modifie l'url de l'objet
	lecture: NA
	ecriture: url
	*/
	function setUrl($url)
	{
	$this->url = $url;
	}
	/*void setFieldType(array type)
	Modifie la liste des types de l'objet
	lecture: NA
	ecriture: FieldType
	*/
	function setFieldType($type)
	{
	$this->FieldType = $type;
	}
	/*void setDbh(PDOconnection dbh)
	Modifie la connexion à la base de données.
	lecture: NA
	ecriture: dbh
	*/
	function setDbh($dbh)
	{
	$this->dbh = $dbh;
	}
	//YC 27/03/2012 ajout fonction
	function setTypeForm($typeForm)
	{
	$this->typeForm = $typeForm;
	}
	/*string convertDate(string str, string format, boolean formatCourt)
	Si la chaine de caractère n'est pas une date elle est retournée
	Si c'est une date valide, et en fonction du format et du type de format(court ou long) la date est transformée et retournée.
	lecture: NA
	ecriture: NA
	*/
	function convertDate($str = "",$format = 'l d F Y',$formatCourt = false)
	{
		if($this->isDateValid($str) && $str != "SRT")
		{
		$date = new DateTimeFr($str);
			if($formatCourt)
			{
			return $date->formatCourt($format);
			}
			else
			{
			return $date->format($format);
			}
		}
		else
		{
		return $str;
		}
	}
	/*void addRequete(string queryname, string queryvalue)
	Ajoute une requête dans l'objet et la nomme pour la retrouver.
	lecture : NA
	ecriture : requetes.
	*/
	function addRequete($queryname,$queryvalue)
	{
		$this->requetes[$queryname] = array($queryvalue);
	}
	/*void addFiltre(string queryname, string tablename, string fieldname, string type)
	Ajoute un filtre sur une requête nommé queryname et sur le champ tablename.fieldname de type (TEXT, DATE, SELECT, CHECKBOX)
	lecture: NA
	ecriture: filtres
	*/
	function addFiltre($queryname,$tablename,$fieldname,$type)
	{
		array_push($this->filtres,array($queryname,$tablename,$fieldname,$type));
	}
	/*string form_filtres(void)
	Génère le formulaire des filtres. Prend en compte les paramètres passés en URL.
	Vérifie que l'utilisateur a l'autorisation de filtrer sur l'objet.
	*/
	function form_filtres()
	{
	
		if($this->autorisations["FILTRER"])
		{
		$this->isFiltre = true;
		if(isset($_GET["type"]) && $_GET["type"] == "filtre")
		{
		$nbfiltre = $_GET["nbfiltre"];

			
			for($i=0;$i<$nbfiltre;$i++)
			{
				if(isset($_GET["valid".$i]))
				{
				$pardeb = $_GET["pardeb".$i];
				$parfin = $_GET["parfin".$i];
				
				$queryname = $_GET["filtre".$i];
				$field = $_GET["filtrefieldname".$i];
				$signe = $_GET["filtresigne".$i];
					if($_GET["filtrevalue".$i] == "")
					{
					$jour = $_GET["filtrevalue".$i."_jour"];
					$mois = $_GET["filtrevalue".$i."_mois"];
					$annee = $_GET["filtrevalue".$i."_annee"];
					$value = $annee."-".$mois."-".$jour;
					}
					else
					{
					$value = $_GET["filtrevalue".$i];
					}
					if(isset($_GET["and".$i]) && count($this->requetes[$queryname])>1)
					{
					$text = " ".$_GET["and".$i]." ".$pardeb.$field." ".$signe." '".$value."'".$parfin." ";
					}
					else
					{
					$text = $pardeb.$field." ".$signe." '".$value."'".$parfin." ";
					}
					if(!isset($this->requetes[$queryname]))
					{
					throw new Exception("Erreur form_filtre: ".$queryname);
					}
					else
					{
					array_push($this->requetes[$queryname],$text);
					}
				}
			}
		}
	
	
	$form = "<form class='form-horizontal' method='get' action='".$this->url."'>";
	

	$nb = count($this->filtres);
	$form .= "<input type='hidden' name='nbfiltre' value='".$nb."'>";
		for($i=0;$i<$nb;$i++)
		{
		
		$queryname = $this->filtres[$i][0];
		$tablename = $this->filtres[$i][1];
		$fieldname = $this->filtres[$i][2];
		$type = $this->filtres[$i][3];

		$form .= "<input type='hidden' name='filtre".$i."' value='".$queryname."'>";
		if($i == 0)
		{
		$temp = $queryname;
		$form .= "<legend>Formulaire filtre: ".$queryname."</legend><input type='hidden' name='type' value='filtre'>";
		$form .= "<div class='control-group'>";	
		$form .= "<div class='control'>";
		$form .= "<textarea readonly='readonly' style='width:100%;'>".$this->generateSql($queryname)."</textarea>";
		$form .= "</div>";
		$form .= "</div>";
		}
		elseif($temp != $queryname)
		{
		$temp = $queryname;
		$form .= "<legend>Formulaire filtre: ".$queryname."</legend><input type='hidden' name='type' value='filtre'>";
		$form .= "<div class='control-group'>";	
		$form .= "<div class='control'>";
		$form .= "<textarea readonly='readonly' style='width:100%;'>".$this->generateSql($queryname)."</textarea>";
		$form .= "</div>";
		$form .= "</div>";
		}		
		else
		{
		$form .= "<div class='control-group'>";	
		$form .= "<div class='control'>";
		$form .= "<select name='and".$i."' style='width:60px;'><option value='and'>AND</option><option value='or'>OR</option></select>&nbsp;";
		$form .= "</div>";	
		$form .= "</div>";
		}
		
		$form .= "<div class='control-group'>";	
		$form .= "<div class='control'>";
		$form .= "<input type='checkbox' name='valid".$i."' ";
		if(isset($_GET["valid".$i]))
		{
		$form .= "checked";
		}
		$form .= ">&nbsp;";
		$form .= "<select name='pardeb".$i."' style='width:40px'><option value=' '> </option><option value='('>(</option><option value=')'>)</option></select>&nbsp;";
		$form .= "<input type='text' class='input-xlarge' style='height:30px;width:".(strlen($fieldname)*15)."px;' value='".$fieldname."' readonly='readonly'>";
		$form .= "<input type='hidden' name='filtrefieldname".$i."' value='".$fieldname."'>";
		$form .= "&nbsp;<select name='filtresigne".$i."' style='width:55px;'>";
		$form .= "<option value='='";
		if(isset($_GET["filtresigne".$i]) && $_GET["filtresigne".$i] == "=")
		{
		$form .= "selected";
		}
		$form .= ">=</option>";
		$form .= "<option value='>'";
		if(isset($_GET["filtresigne".$i]) && $_GET["filtresigne".$i] == ">")
		{
		$form .= "selected";
		}
		$form .= ">></option>";
		$form .= "<option value='<'";
		if(isset($_GET["filtresigne".$i]) && $_GET["filtresigne".$i] == "<")
		{
		$form .= "selected";
		}
		$form .= "><</option>";
		$form .= "<option value='>='";
		if(isset($_GET["filtresigne".$i]) && $_GET["filtresigne".$i] == ">=")
		{
		$form .= "selected";
		}
		$form .= ">>=</option>";
		$form .= "<option value='<='";
		if(isset($_GET["filtresigne".$i]) && $_GET["filtresigne".$i] == "<=")
		{
		$form .= "selected";
		}
		$form .= "><=</option>";
		$form .= "<option value='like'";
		if(isset($_GET["filtresigne".$i]) && $_GET["filtresigne".$i] == "like")
		{
		$form .= "selected";
		}
		$form .= ">like</option>";
		$form .= "</option>";
		$form .= "</select>";
			switch($type)
			{
				case "TEXT":
				$form .= "&nbsp;<input id='inputfiltre".$i."' type='text' class='input-xlarge' style='height:30px;width:35%;' name='filtrevalue".$i."'";
				if(isset($_GET["filtrevalue".$i]) && $_GET["filtrevalue".$i] != "")
				{
				$form .= "value='".htmlspecialchars($_GET["filtrevalue".$i])."'";
				}
				$form .= ">";
				break;
				case "DATE":
				if(isset($_GET["filtrevalue".$i."_jour"]) && isset($_GET["filtrevalue".$i."_mois"]) && isset($_GET["filtrevalue".$i."_annee"]))
				{
					$jour = $_GET["filtrevalue".$i."_jour"];
					$mois = $_GET["filtrevalue".$i."_mois"];
					$annee = $_GET["filtrevalue".$i."_annee"];
					$value = $annee."-".$mois."-".$jour;
					$form .= $this->calendrier("filtrevalue".$i,$value);
				}
				else
				{
					$form .= $this->calendrier("filtrevalue".$i);
				}
				break;
			}
		$form .= "&nbsp;<select name='parfin".$i."' style='width:40px;'><option value=' '> </option><option value='('>(</option><option value=')'>)</option></select>";
		$form .= "</div>";	
		$form .= "</div>";
			
		}
		
		$form .= "<div class='controls'><button class='btn btn-large' type='submit'>Filtrer</button></div>";
	$form .= "</form>";
	return $form;
	}
	else
	{
	return "";
	}
	}
	function form_modification_mdp()
	{
		if(isset($_POST["MDP1"]) && isset($_POST["MDP2"]) && isset($_POST["MDP3"]))
		{
		$mdp1 = md5($_POST["MDP1"]);
		$mdp2 = md5($_POST["MDP2"]);
		$mdp3 = md5($_POST["MDP3"]);
		$login = $_SESSION["LOGIN"];
		$sqlverif = "select count(*) as 'nb' from users where users.NOM = '".$login."' AND users.MDP = '".$mdp1."'";
			if($mdp2 == $mdp3)
			{
				foreach($this->dbh->query($sqlverif) as $row)
				{
					$nb = $row['nb'];
				}
				if($nb > 0)
				{
				$sqlupdate = "update users set users.MDP='".$mdp2."' where users.NOM='".$login."'";
				$this->dbh->beginTransaction();
				$count = $this->dbh->exec($sqlupdate);
				$this->dbh->commit();
				echo "<script>alert('Mot de passe modifié avec succès');</script>";
				}
				else
				{
				echo "<script>alert('Mot de passe incorrect');</script>";
				}
			}
			else
			{
			echo "<script>alert('Les nouveaux mot de passe saisis sont différents');</script>";
			}
		}
		$form = "<form class='form-horizontal' method='post' action='".$this->url."'>";
		$form .= "<legend>Formulaire de réinitialisation de mot de passe</legend><input type='hidden' name='type' value='modifmdp'>";
		$form .= "<table><tr><td>";
		$form .= "&nbsp;&nbsp;&nbsp;Ancien mot de passe&nbsp;&nbsp;&nbsp;&nbsp;";
		$form .= "</td><td>";
		$form .= "<input id='inputMdp1' type='password' class='input-large' style='height:30px;' name='MDP1'>";
		$form .= "</td></tr><tr><td>";
		$form .= "&nbsp;&nbsp;&nbsp;Nouveau mot de passe&nbsp;&nbsp;&nbsp;&nbsp;";
		$form .= "</td><td>";
		$form .= "<input id='inputMdp2' type='password' class='input-large' style='height:30px;' name='MDP2'>";
		$form .= "</td></tr><tr><td>";
		$form .= "&nbsp;&nbsp;&nbsp;Resaisir le nouveau mot de passe&nbsp;&nbsp;&nbsp;&nbsp;";
		$form .= "</td><td>";
		$form .= "<input id='inputMdp3' type='password' class='input-large' style='height:30px;' name='MDP3'>";
		$form .= "</td></tr><tr><td></td></tr><tr><td></td><td>";
		$form .= "&nbsp;&nbsp;&nbsp;&nbsp;<button class='btn btn-large' type='submit'>Modifier</button>";
		$form .= "</td></tr></table>";
		$form .= "</div></form><br>";
		return $form;
	}
	/*string form_identification(void)
	Génère le formulaire d'indentification.
	*/
	function form_identification()
	{
	//JMS 21/12/2026 : titre à gauche et champs en haut à droite (styles .form-identification de css/bootstrap.css) ;
	//les étiquettes sont reliées à leur champ, et la balise div est désormais fermée
	$form = "<form class='form-identification' method='post' action='".$this->url."'>";
	$form .= "<legend>Formulaire d'identification</legend><input type='hidden' name='type' value='identification'>";
	$form .= "<div class='identification-champs'>";
	$form .= "<label for='inputLogin'>Login</label>";
	$form .= "<input id='inputLogin' type='text' class='input-large' name='LOGIN'>";
	$form .= "<label for='inputMdp'>Mot de passe</label>";
	$form .= "<input id='inputMdp' type='password' class='input-large' name='MDP'>";
	$form .= "<button class='btn' type='submit'>Se connecter</button>";
	$form .= "</div></form>";
	//JMS fin modif
	return $form;
	}
	
	/*string form_creation(void)
	Génère le formulaire de création
	*/
	function form_creation()
	{
		if($this->autorisations["AJOUTER"])
		{	
			/*WSE 07/07/2020 : début modification pour ne pas ouvrir systématiquement le formulaire de création dans le calendrier et dans les absences
			ajout de && $this->nom != "calendrier d'astreinte" */
			//JMS 21/12/2026 : besoin 4, le formulaire des absences est rouvert, rempli, quand la personne a choisi « Annuler »
			if((isset($_POST["type"]) && $_POST["type"] == "creation" && $this->nom != "calendrier d'astreinte" && $this->nom != "absence") || $this->saisieAnnulee())
			//WSE fin modif
			{
				$form = "<div id='1' style='background-color:#FFFFFF;position:absolute;right:40%;top:20%;z-index:10;border-style:solid;border-color:black;visibility:visible;'>";
			}
			else
			{
				$form = "<div id='1' style='background-color:#FFFFFF;position:absolute;right:40%;top:20%;z-index:10;border-style:solid;border-color:black;visibility:hidden;'>";
			}
			$form .= "<p align='right'><input type='button' onclick=\"window.document.getElementById('1').style.visibility='hidden';\" value='X'>&nbsp;&nbsp;</p>";
			$form .= "<form class='form-horizontal' method='post' action='".$this->url."'>";
			$form .= "<legend>&nbsp;&nbspFormulaire de création</legend><input type='hidden' name='type' value='creation'>";
			$keys = array_keys($this->attributs);
			$nb = count($keys);
			$dateinc = 0;
			
			for($i=0;$i<$nb;$i++)
			{
				if(isset($this->attributMasques[$keys[$i]]))
				{
					$form .= "<input type='hidden' name=".$keys[$i]." value='".$this->attributMasques[$keys[$i]]."'>";
				}
				elseif(isset($this->attributs[$keys[$i]]))
				{
					switch($this->attributs[$keys[$i]])
				{
					case "DATE":
						// WSE 06/07/2020 : modification pour l'insertion de deux dates dans le formulaire de création du calendrier
						if($this->nom!="calendrier d'astreinte" && $this->nom!="absence")
						{
						//fin modif
							$form .= "<div class='control-group'><label class='control-label' for='input".$i."'>".$keys[$i]."</label><div class='controls'>";
							if(isset($_POST["type"]) && $_POST["type"] == "creation")
							{
							//MGRR 11/01/2013: Gestion de l'incrémentation des dates
							$jour = $_POST[$keys[$i]."_jour"];
							$mois = $_POST[$keys[$i]."_mois"];
							$annee = $_POST[$keys[$i]."_annee"];
							$dateTemp = new datetime($annee."-".$mois."-".$jour);
							date_add($dateTemp,new DateInterval("P1D"));//Ajoute 1 jour
							while(date_format($dateTemp,"N") > 5 && $this->attributTable[$keys[$i]][0] != "calendrier")//Suppression du samedi et dimanche
							{
							date_add($dateTemp,new DateInterval("P1D"));//Ajoute 1 jour
							}
							$form .= $this->calendrier($keys[$i],date_format($dateTemp,"Y-m-d"));
							//Fin Modif MGRR 11/01/2013
							}
							else
							{
							$form .= $this->calendrier($keys[$i]);
							}
							$form .= "</div></div>";
						
						//WSE 06/07/2020 : modification pour l'insertion de deux dates dans les formulaires de création du calendrier et des absences
						}
						else
						{
							if ($this->nom=="absence")
							{
								$dateDef = date("d-m-Y");
								$dateFinDef = $dateDef;
								//JMS 21/12/2026 : besoin 4, après « Annuler », les dates saisies sont reprises
								if ($this->saisieAnnulee())
								{
									$dateDef = $_POST["dateDebut_jour"]."-".$_POST["dateDebut_mois"]."-".$_POST["dateDebut_annee"];
									$dateFinDef = $_POST["dateFin_jour"]."-".$_POST["dateFin_mois"]."-".$_POST["dateFin_annee"];
								}
								//JMS fin modif
							}
							else
							{
								//Recherche de la dernière date du calendrier pour la mettre en valeur par défaut
								$sql = "SELECT MAX(jour) FROM calendrier";
								foreach  ($this->dbh->query($sql) as $row)
								{
									$dateDef = date("d-m-Y", strtotime($row['MAX(jour)']));				
								}
								$dateDef = date('d-m-Y', strtotime('+1 day',strtotime($dateDef)));
								$dateFinDef = $dateDef;
							}
								
							// Ajout des champs dans le formulaire
							$form .= "<div class='control-group'><label class='control-label' for='input".$i."'>Date de début :</label><div class='controls'>";
							$form .= $this->calendrier("dateDebut",$dateDef);
							$form .= "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</div></div>";
							$form .= "<div class='control-group'><label class='control-label' for='input".$i."'>Date de fin :</label><div class='controls'>";
							$form .= $this->calendrier("dateFin",$dateFinDef);
							$form .= "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</div></div></br><br><br>";
							
						}
						//Fin modif WSE 06/07/2020

					break;
						
					case "SELECT":
						if(!$this->autorisations["TOUS"] && ($this->attributTable[$keys[$i]][0] == "users" || $this->attributTable[$keys[$i]][0] == "affectations" || $this->attributTable[$keys[$i]][0] == "absences") && $this->attributTable[$keys[$i]][1] != "TYPE_ABS")
						{
							$where = " WHERE NOM = '".$_SESSION["LOGIN"]."'";
						}
						else
						{
							$where = "";
						}
						$sql = "select distinct ".$this->attributTable[$keys[$i]][1]." from ".$this->attributTable[$keys[$i]][0].$where." order by ".$this->attributTable[$keys[$i]][1]." ASC";
						$form .= "<div class='control-group'><label class='control-label' for='input".$i."'>".$keys[$i]."</label><div class='controls'><select name='".$keys[$i]."'style='width:120px'>";
						foreach  ($this->dbh->query($sql) as $row)
						{
							$form .= "<option value='".$row[$this->attributTable[$keys[$i]][1]]."' ";
							if(isset($_POST[$keys[$i]]) && $row[$this->attributTable[$keys[$i]][1]] == $_POST[$keys[$i]])
							{
								$form .= "selected";
							}
							$form .= ">".$row[$this->attributTable[$keys[$i]][1]]."</option>";
						}
						$form .= "</select>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</div></div>";
						break;
						
						case "CHECKBOX":
						//WSE 06/07/2020 : suppression du bouton "férié" du formulaire de création de jours.
						if($this->nom != "calendrier d'astreinte")
						{
						//Fin modif
							$form .= "<div class='control-group'><label class='control-label' for='input".$i."'>".$keys[$i]."</label><div class='controls'><select name='".$keys[$i]."' style='width:75px'><option value='0' ";
							//JMS 21/12/2026 : besoin 4, après « Annuler », « Non » reste sélectionné s'il avait été choisi
							if($this->saisieAnnulee() && isset($_POST[$keys[$i]]) && $_POST[$keys[$i]] == 0)
							{
								$form .= "selected>Non</option><option value='1'>Oui</option></select>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</div></div>";
							}
							//JMS fin modif
							elseif(isset($_POST["type"]) && $_POST["type"] == "creation" && $_POST[$keys[$i]] == 1)
							{
								$form .= ">Non</option><option value='1' selected>Oui</option></select>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</div></div>";
							}
							else
							{
								$form .= ">Non</option><option value='1' selected>Oui</option></select>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</div></div>";
							}
						}
						break;
						
					default:
					//WSE : ajout de maxlength
						if($keys[$i] == 'URL'){
							$maxlength=100;
						}
						else{
							$maxlength=50;
						}
					//
						$form .= "<div class='control-group'><label class='control-label' for='input".$i."'>".$keys[$i]."</label><div class='controls'><input class='input-xlarge' style='height:30px' type='text' maxlength='".$maxlength."' name='".$keys[$i]."'";
						if(isset($_POST["type"]) && $_POST["type"] == "creation")
						{
							$form .= " value='".$_POST[$keys[$i]]."'";
						}

						$form .= "></div></div>";
				}
			}
			else
			{
			$form .= "<div class='control-group'><label class='control-label' for='input".$i."'>".$keys[$i]."</label><div class='controls'><input class='input-xlarge' style='height:30px;' id='input".$i."' type='text' name='".$keys[$i]."'></div></div>";
			}
		}
		
		// WSE 08/07/2020 : champ de sélection des jours de la semaine.
		if ($this->nom=="absence")
		{
			//JMS 21/12/2026 : besoin 4, après « Annuler », seuls les jours cochés dans la saisie le restent
			$coche = array();
			foreach (array("lun", "mar", "mer", "jeu", "ven") as $jour)
			{
				$coche[$jour] = (!$this->saisieAnnulee() || isset($_POST[$jour])) ? " checked" : "";
			}
			$form .= "<p> &nbsp&nbsp&nbsp&nbspVeuillez sélectionner vos jours d'absence :</p><div>
			&nbsp;&nbsp&nbsp&nbspLun  <input id='lun' name='lun' type='checkbox'".$coche["lun"]."/> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
			Mar  <input id='mar' name='mar' type='checkbox'".$coche["mar"]."/>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp 
			Mer  <input id='mer' name='mer' type='checkbox'".$coche["mer"]."/> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp
			Jeu  <input id='jeu' name='jeu' type='checkbox'".$coche["jeu"]."/> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp
			Ven  <input id='ven' name='ven' type='checkbox'".$coche["ven"]."/> </div>";
			//JMS fin modif
		}
		$form.="</br>";
		//WSE fin modif
		
		$form .= "<div class='controls'><button class='btn btn-large' style='margin-top:10px' type='submit'>Créer</button></div>";
		
		$form .= "</form></div>";
		return $form;
		}
		else
		{
		$form = "<div id='1' style='background-color:#FFFFFF;position:absolute;right:40%;top:30%;z-index:10;border-style:solid;border-color:black;visibility:hidden;'>";
		$form .= "<p align='center'>Vous n'avez pas de droit de créer";
		$form .= "<br><input type='button' value='OK' onclick=\"window.document.getElementById('1').style.visibility='hidden';\"></p></div>";
		return $form;
		}
	}
	
	function form_tableauCroise($sqlAbsName = "",$absKey = "",$sqlOrdName = "", $ordKey = "",$sqlDataName = "",$dataKey = "",$couleurs = array(),$textes = array(),$formatDate = "d m",$formatDateCourt = false,$scrollwidth = false,$scrollheight = false,$scrollvalue = 40,$filtreSqlName = "",$filtreFieldName = "")
	{
	$intervalle_dates = array();
		if(isset($_GET["type"]) && $_GET["type"] == "filtre" && !$this->isFiltre)
		{
		$nbfiltre = $_GET["nbfiltre"];

			
			for($i=0;$i<$nbfiltre;$i++)
			{
				if(isset($_GET["valid".$i]))
				{
				$pardeb = $_GET["pardeb".$i];
				$parfin = $_GET["parfin".$i];
				
				$queryname = $_GET["filtre".$i];
				$field = $_GET["filtrefieldname".$i];
				$signe = $_GET["filtresigne".$i];
					if($_GET["filtrevalue".$i] == "")
					{
					$jour = $_GET["filtrevalue".$i."_jour"];
					$mois = $_GET["filtrevalue".$i."_mois"];
					$annee = $_GET["filtrevalue".$i."_annee"];
					$value = $annee."-".$mois."-".$jour;
					array_push($intervalle_dates,$value);
					}
					else
					{
					$value = $_GET["filtrevalue".$i];
					}
					if(isset($_GET["and".$i]) && count($this->requetes[$queryname])>1)
					{
					$text = " ".$_GET["and".$i]." ".$pardeb.$field." ".$signe." '".$value."'".$parfin." ";
					}
					else
					{
					$text = $pardeb.$field." ".$signe." '".$value."'".$parfin." ";
					}
					if(!isset($this->requetes[$queryname]))
					{
					throw new Exception("Erreur form_filtre: ".$queryname);
					}
					else
					{
					array_push($this->requetes[$queryname],$text);
					}
				}
			}
		}
		elseif($filtreSqlName != "")
		{
		$text = $filtreFieldName." BETWEEN CURDATE() AND ADDDATE(CURDATE(),183)";
		array_push($this->requetes[$filtreSqlName],$text);
		}
		if(!$this->isFiltre)
		{
			$nb_intervalle_dates = count($intervalle_dates);
			if($nb_intervalle_dates >= 2)
			{
			$Pdate1 = new DateTime($intervalle_dates[0]);
			$Pdate1->add(new DateInterval('P1M'));
			$Mdate1 = new DateTime($intervalle_dates[0]);
			$Mdate1->sub(new DateInterval('P1M'));
			$Pdate2 = new DateTime($intervalle_dates[1]);
			$Pdate2->add(new DateInterval('P1M'));
			$Mdate2 = new DateTime($intervalle_dates[1]);
			$Mdate2->sub(new DateInterval('P1M'));
			}
			else
			{
			$Pdate1 = new DateTime();
			$Pdate1->add(new DateInterval('P1M'));
			$Mdate1 = new DateTime();
			$Mdate1->sub(new DateInterval('P1M'));
			$Pdate2 = new DateTime();
			$Pdate2->add(new DateInterval('P7M'));
			$Mdate2 = new DateTime();
			$Mdate2->sub(new DateInterval('P5M'));
			}
			$jour_Pdate1 = $Pdate1->format('d');
			$mois_Pdate1 = $Pdate1->format('m');
			$annee_Pdate1 = $Pdate1->format('Y');
			$jour_Mdate1 = $Mdate1->format('d');
			$mois_Mdate1 = $Mdate1->format('m');
			$annee_Mdate1 = $Mdate1->format('Y');
			$jour_Pdate2 = $Pdate2->format('d');
			$mois_Pdate2 = $Pdate2->format('m');
			$annee_Pdate2 = $Pdate2->format('Y');
			$jour_Mdate2 = $Mdate2->format('d');
			$mois_Mdate2 = $Mdate2->format('m');
			$annee_Mdate2 = $Mdate2->format('Y');
		}
	$matrice = array(); 
	$matriceAbs = array();
	$matriceOrd = array();
	$matriceData = array();
	

	$sqlAbs = $this->generateSql($sqlAbsName);
	$sqlOrd = $this->generateSql($sqlOrdName);
	$sqlData = $this->generateSql($sqlDataName);
		$nbAbs = 0;
		$colAbs = 0;
		
		foreach($this->dbh->query($sqlAbs) as $row)
		{
			$nbAbs = floor(count($row)/2);
			for($i=0;$i<$nbAbs;$i++)
			{
				$matriceAbs[$i][$colAbs] = $this->convertDate($row[$i],$formatDate,$formatDateCourt);
			}
			$colAbs++;
		}
		$nbOrd = 0;
		$ligneOrd = 0;
		foreach($this->dbh->query($sqlOrd) as $row)
		{
			$nbOrd = floor(count($row)/2);
			for($i=0;$i<$nbOrd;$i++)
			{
				if(!isset($matriceOrd[$ligneOrd]))
				{
				
				$matriceOrd[$ligneOrd] = array();
				}
				array_push($matriceOrd[$ligneOrd],$this->convertDate($row[$i],$formatDate,$formatDateCourt));
			}
			$ligneOrd++;
		}
		foreach($this->dbh->query($sqlData) as $row)
		{
			$rowOrdKey = $this->convertDate($row[$ordKey],$formatDate,$formatDateCourt);
			$rowAbsKey = $this->convertDate($row[$absKey],$formatDate,$formatDateCourt);
			$rowDataKey = $this->convertDate($row[$dataKey],$formatDate,$formatDateCourt);
				if(!isset($matriceData[$rowOrdKey][$rowAbsKey]))
				{
					if(count($textes) == 0)
					{
					$matriceData[$rowOrdKey][$rowAbsKey] = array("white",$rowDataKey,$rowAbsKey,$rowOrdKey,$rowDataKey);
					}
					elseif(isset($couleurs[$rowDataKey]) && isset($textes[$rowDataKey]))
					{
					$matriceData[$rowOrdKey][$rowAbsKey] = array($couleurs[$rowDataKey],$textes[$rowDataKey],$rowAbsKey,$rowOrdKey,$rowDataKey);
					}
					elseif(isset($couleurs[$rowDataKey]))
					{
					$matriceData[$rowOrdKey][$rowAbsKey] = array($couleurs[$rowDataKey],"",$rowAbsKey,$rowOrdKey,$rowDataKey);
					}
					elseif(isset($textes[$rowDataKey]))
					{
					$matriceData[$rowOrdKey][$rowAbsKey] = array("",$textes[$rowDataKey],$rowAbsKey,$rowOrdKey,$rowDataKey);
					}
					else
					{
					$matriceData[$rowOrdKey][$rowAbsKey] = array("white","",$rowAbsKey,$rowOrdKey,$rowDataKey);
					}
				}
				else
				{
				//$matriceData[$row[$ordKey]][$row[$absKey]] .= ",".$row[$dataKey]; 
				}
		}	
		
	$ColAbs = count($matriceAbs);
	$colOrd = $nbOrd;
	$ligneAbs = $nbAbs;
	$ligneOrd = count($matriceOrd);
	$ligne = $ligneAbs + $ligneOrd;
	$col = $colAbs + $colOrd;
	$data_form = "";
	$form1 = "<table>";
	
		for($i=0;$i<$ligne;$i++)
		{
		$form1 .= "<tr>";
			for($j=0;$j<$col-1;$j++)
			{
				if($i < $ligneAbs && $j < $colOrd)
				{
				$form1 .= "<th bgcolor='white' style='border-bottom:1px solid gray;border-top:1px solid white;height:45px;'>";
					if(!$this->isFiltre)
					{
					$form1 .= "<a href='".$this->url."?";
					$form1 .= "nbfiltre=2&filtre0=".$filtreSqlName."&type=filtre&valid0=on&pardeb0=+&filtrefieldname0=".$filtreFieldName."&filtresigne0=>%3D&filtrevalue0=&filtrevalue0_jour=".$jour_Mdate1."&filtrevalue0_mois=".$mois_Mdate1."&filtrevalue0_annee=".$annee_Mdate1."&parfin0=+";
					$form1 .= "&filtre1=".$filtreSqlName."&and1=and&valid1=on&pardeb1=+&filtrefieldname1=".$filtreFieldName."&filtresigne1=<%3D&filtrevalue1=&filtrevalue1_jour=".$jour_Mdate2."&filtrevalue1_mois=".$mois_Mdate2."&filtrevalue1_annee=".$annee_Mdate2."&parfin1=+";
					$form1 .= "'><i class='icon-backward'></i></a>&nbsp;&nbsp;";
					$form1 .= "<a href='".$this->url."?";
					$form1 .= "nbfiltre=2&filtre0=".$filtreSqlName."&type=filtre&valid0=on&pardeb0=+&filtrefieldname0=".$filtreFieldName."&filtresigne0=>%3D&filtrevalue0=&filtrevalue0_jour=".$jour_Pdate1."&filtrevalue0_mois=".$mois_Pdate1."&filtrevalue0_annee=".$annee_Pdate1."&parfin0=+";
					$form1 .= "&filtre1=".$filtreSqlName."&and1=and&valid1=on&pardeb1=+&filtrefieldname1=".$filtreFieldName."&filtresigne1=<%3D&filtrevalue1=&filtrevalue1_jour=".$jour_Pdate2."&filtrevalue1_mois=".$mois_Pdate2."&filtrevalue1_annee=".$annee_Pdate2."&parfin1=+";
					$form1 .= "'><i class='icon-forward'></i></a></i>";
					}
				$form1 .= "</th>";
				}
				elseif($i < $ligneAbs)
				{
					//YC 06/04/2012 font
					$form1 .= "<th style='border:1px solid gray;background-color:#DDDDDD;height:45px;";
					
					$form1 .= "'><font face='Calibri' size='2'>".$matriceAbs[$i][$j-$colOrd]."</font></th>";
				}
				elseif($j < $colOrd)
				{
					//YC 06/04/2012 font
					$form1 .= "<th bgcolor='white' style='";
					if($scrollwidth)
					{
					$form1 .= "visibility:hidden;";
					}
					elseif($scrollheight)
					{
					$form1 .= "border:1px solid white;";
					}
					$form1 .= "'><font face='Calibri' size='2' color='white'>".$matriceOrd[$i-$ligneAbs][$j]."</font></th>";
				}
				else
				{
				$matriceOrdValue = $this->convertDate($matriceOrd[$i-$ligneAbs][0],$formatDate,$formatDateCourt);
				$matriceAbsValue = $this->convertDate($matriceAbs[0][$j-$colOrd],$formatDate,$formatDateCourt);
					if(isset($matriceData[$matriceOrdValue][$matriceAbsValue]))
					{
					$tab = $matriceData[$matriceOrdValue][$matriceAbsValue];
					$form1 .= "<td align='center' bgcolor='".$tab[0]."' style='";
						if($scrollheight)
						{
						$form1 .= "border:1px solid grey;";
						}
						elseif($scrollwidth)
						{
						$form1 .= "border:1px solid grey;";
						}
					$form1 .= "'>";
					//YC 06/04/2012 font
					$form1 .= "<font face='Calibri' color='grey' size='2'>";
					$form1 .= "<b>".$tab[1]."</b>";
					//YC 06/04/2012 font
					$form1 .="</font></td>";
					}
					else
					{
					$form1 .= "<td style='";
						if($scrollheight)
						{
						$form1 .= "border:1px solid grey;";
						}
						elseif($scrollwidth)
						{
						$form1 .= "border:1px solid grey;";
						}
					
					$form1 .= "'>&nbsp;</td>";
					}
				}
			}
		$form1 .= "</tr>";
		}
	$form1 .= "</table>";	
	$form2 = "<table>";
	
		for($i=0;$i<$ligne;$i++)
		{
		$form2 .= "<tr>";
			for($j=0;$j<$col-1;$j++)
			{
				if($i < $ligneAbs && $j < $colOrd)
				{
				$form2 .= "<th bgcolor='white' style='border-bottom:1px solid gray;border-top:1px solid white;height:45px;'>";
					if(!$this->isFiltre)
					{
					$form2 .= "<a href='".$this->url."?";
					$form2 .= "nbfiltre=2&filtre0=".$filtreSqlName."&type=filtre&valid0=on&pardeb0=+&filtrefieldname0=".$filtreFieldName."&filtresigne0=>%3D&filtrevalue0=&filtrevalue0_jour=".$jour_Mdate1."&filtrevalue0_mois=".$mois_Mdate1."&filtrevalue0_annee=".$annee_Mdate1."&parfin0=+";
					$form2 .= "&filtre1=".$filtreSqlName."&and1=and&valid1=on&pardeb1=+&filtrefieldname1=".$filtreFieldName."&filtresigne1=<%3D&filtrevalue1=&filtrevalue1_jour=".$jour_Mdate2."&filtrevalue1_mois=".$mois_Mdate2."&filtrevalue1_annee=".$annee_Mdate2."&parfin1=+";
					$form2 .= "'><i class='icon-backward'></i></a>&nbsp;&nbsp;";
					$form2 .= "<a href='".$this->url."?";
					$form2 .= "nbfiltre=2&filtre0=".$filtreSqlName."&type=filtre&valid0=on&pardeb0=+&filtrefieldname0=".$filtreFieldName."&filtresigne0=>%3D&filtrevalue0=&filtrevalue0_jour=".$jour_Pdate1."&filtrevalue0_mois=".$mois_Pdate1."&filtrevalue0_annee=".$annee_Pdate1."&parfin0=+";
					$form2 .= "&filtre1=".$filtreSqlName."&and1=and&valid1=on&pardeb1=+&filtrefieldname1=".$filtreFieldName."&filtresigne1=<%3D&filtrevalue1=&filtrevalue1_jour=".$jour_Pdate2."&filtrevalue1_mois=".$mois_Pdate2."&filtrevalue1_annee=".$annee_Pdate2."&parfin1=+";
					$form2.= "'><i class='icon-forward'></i></a></i>";
					}
				$form2 .= "</th>";
				}
				elseif($i < $ligneAbs)
				{
					//YC 06/04/2012 font
					$form2 .= "<th style='border:1px solid gray;background-color:#DDDDDD;height:45px;";
					
					$form2 .= "'><font face='Calibri' size='2'>".$matriceAbs[$i][$j-$colOrd]."</font></th>";
				}
				elseif($j < $colOrd)
				{
					//YC 06/04/2012 font
					$form2 .= "<th bgcolor='#DDDDDD' style='";
					if($scrollwidth)
					{
					$form2 .= "visibility:hidden;";
					}
					elseif($scrollheight)
					{
					$form2 .= "border-top:1px solid gray;border-left:1px solid gray;";
					}
					$form2 .= "'><font face='Calibri' size='2'>".$matriceOrd[$i-$ligneAbs][$j]."</font></th>";
				}
				else
				{
				$matriceOrdValue = $this->convertDate($matriceOrd[$i-$ligneAbs][0],$formatDate,$formatDateCourt);
				$matriceAbsValue = $this->convertDate($matriceAbs[0][$j-$colOrd],$formatDate,$formatDateCourt);
					if(isset($matriceData[$matriceOrdValue][$matriceAbsValue]))
					{
					$tab = $matriceData[$matriceOrdValue][$matriceAbsValue];
					$form2 .= "<td align='center' bgcolor='".$tab[0]."' title='".$tab[2]."/".$tab[3]."' style='";
						if($scrollheight)
						{
						$form2 .= "border:1px solid gray;";
						}
						elseif($scrollwidth)
						{
						$form2 .= "border-left:1px solid gray;border-top:1px solid gray;";
						}
					$form2 .= "' title='".$tab[2]."/".$tab[3]."'>";
					//YC 06/04/2012 font
					$form2 .= "<font face='Calibri' size='2'>";
					$form2 .= "<b>".$tab[1]."</b>";
					//YC 06/04/2012 font
					$form2 .="</font></td>";
					}
					else
					{
					$form2 .= "<td style='";
						if($scrollheight)
						{
						$form2 .= "border-left:1px solid gray;border-top:1px solid gray;";
						}
						elseif($scrollwidth)
						{
						$form2 .= "border:1px solid gray;";
						}
					
					$form2 .= "'>&nbsp;</td>";
					}
				}
			}
		
		$form2 .= "</tr>";
		}
	$form2 .= "</table>";
	$temp = "<div style='position:absolute;";
	$temp .= "overflow-y:hidden;scrollbar-gutter:stable;overflow-x:hidden;"; //JMS 18/12/2026
	if($scrollwidth)
	{
	$temp .= "width:35px;z-index:4";
	}
	elseif($scrollheight)
	{
		if(!$this->isIE())
		{
		$temp .= "max-height:46px;max-width:95%;z-index:4";
		}
		else
		{
		$temp .= "height:46px;width:95%;z-index:4";
		}
	}
	$temp .= "'>".$form1."</div>";
	$form1 = $temp;
	$form = "<div style='position:absolute;width:95%;height:50px;z-index:100;right:0px;'></div>";
	$temp = $form."<div style='position:absolute;overflow-y:scroll;overflow-x:hidden;";
	if($scrollwidth)
	{
		if(!$this->isIE())
		{
		$temp .= "max-width:95%;max-height:65%;";
		}
		else
		{
		$temp .= "width:95%;height:65%;";
		}
	}
	elseif($scrollheight)
	{
		if(!$this->isIE())
		{
		$temp .= "max-width:95%;max-height:65%;";
		}
		else
		{
		$temp .= "width:95%;height:65%;";
		}
	}
	
	$temp .= "'>".$form2."</div>";
	$form2 = $temp;
	return $form1.$form2;
	}
	
	/*string form_tableauCroise(string sqlAbsName, string absKey, string sqlOrdName, string ordKey, string sqlDataName, string dataKey, array couleurs, array textes, string formatDate, boolean formatDateCourt, boolean scrollwidth, boolean scrollheight)
	Génère le formulaire tableau croisé.
	Prend en compte 3 requêtes. celle des abscisses en haut, celle des ordonnées à gauche et celle du centre au milieu.
	Dans chacune des requêtes on définit une clé pour pouvoir les faire coincider.
	*/
	function form_tableauCroise_fixe($sqlAbsName = "",$absKey = "",$sqlOrdName = "", $ordKey = "",$sqlDataName = "",$dataKey = "",$couleurs = array(),$textes = array(),$formatDate = "d-m",$formatDateCourt = false,$scrollwidth = false,$scrollheight = false,$filtreSqlName = "",$filtreFieldName = "")
	{
	$intervalle_dates = array();
		if(isset($_GET["type"]) && $_GET["type"] == "filtre" && !$this->isFiltre)
		{
		$nbfiltre = $_GET["nbfiltre"];

			
			for($i=0;$i<$nbfiltre;$i++)
			{
				if(isset($_GET["valid".$i]))
				{
				$pardeb = $_GET["pardeb".$i];
				$parfin = $_GET["parfin".$i];
				
				$queryname = $_GET["filtre".$i];
				$field = $_GET["filtrefieldname".$i];
				$signe = $_GET["filtresigne".$i];
					if($_GET["filtrevalue".$i] == "")
					{
					$jour = $_GET["filtrevalue".$i."_jour"];
					$mois = $_GET["filtrevalue".$i."_mois"];
					$annee = $_GET["filtrevalue".$i."_annee"];
					$value = $annee."-".$mois."-".$jour;
					array_push($intervalle_dates,$value);
					}
					else
					{
					$value = $_GET["filtrevalue".$i];
					}
					if(isset($_GET["and".$i]) && count($this->requetes[$queryname])>1)
					{
					$text = " ".$_GET["and".$i]." ".$pardeb.$field." ".$signe." '".$value."'".$parfin." ";
					}
					else
					{
					$text = $pardeb.$field." ".$signe." '".$value."'".$parfin." ";
					}
					if(!isset($this->requetes[$queryname]))
					{
					throw new Exception("Erreur form_filtre: ".$queryname);
					}
					else
					{
					array_push($this->requetes[$queryname],$text);
					}
				}
			}
		}
		elseif($filtreSqlName != "")
		{
		$text = $filtreFieldName." BETWEEN CURDATE() AND ADDDATE(CURDATE(),183)";
		array_push($this->requetes[$filtreSqlName],$text);
		}
		if(!$this->isFiltre)
		{
			$nb_intervalle_dates = count($intervalle_dates);
			if($nb_intervalle_dates >= 2)
			{
			$Pdate1 = new DateTime($intervalle_dates[0]);
			$Pdate1->add(new DateInterval('P1M'));
			$Mdate1 = new DateTime($intervalle_dates[0]);
			$Mdate1->sub(new DateInterval('P1M'));
			$Pdate2 = new DateTime($intervalle_dates[1]);
			$Pdate2->add(new DateInterval('P1M'));
			$Mdate2 = new DateTime($intervalle_dates[1]);
			$Mdate2->sub(new DateInterval('P1M'));
			}
			else
			{
			$Pdate1 = new DateTime();
			$Pdate1->add(new DateInterval('P1M'));
			$Mdate1 = new DateTime();
			$Mdate1->sub(new DateInterval('P1M'));
			$Pdate2 = new DateTime();
			$Pdate2->add(new DateInterval('P7M'));
			$Mdate2 = new DateTime();
			$Mdate2->sub(new DateInterval('P5M'));
			}
			$jour_Pdate1 = $Pdate1->format('d');
			$mois_Pdate1 = $Pdate1->format('m');
			$annee_Pdate1 = $Pdate1->format('Y');
			$jour_Mdate1 = $Mdate1->format('d');
			$mois_Mdate1 = $Mdate1->format('m');
			$annee_Mdate1 = $Mdate1->format('Y');
			$jour_Pdate2 = $Pdate2->format('d');
			$mois_Pdate2 = $Pdate2->format('m');
			$annee_Pdate2 = $Pdate2->format('Y');
			$jour_Mdate2 = $Mdate2->format('d');
			$mois_Mdate2 = $Mdate2->format('m');
			$annee_Mdate2 = $Mdate2->format('Y');
		}
	$matrice = array(); 
	$matriceAbs = array();
	$matriceOrd = array();
	$matriceData = array();

	$sqlAbs = $this->generateSql($sqlAbsName);
	$sqlOrd = $this->generateSql($sqlOrdName);
	$sqlData = $this->generateSql($sqlDataName);
		$nbAbs = 0;
		$colAbs = 0;
		
		foreach($this->dbh->query($sqlAbs) as $row)
		{
			$nbAbs = floor(count($row)/2);
			for($i=0;$i<$nbAbs;$i++)
			{
				$matriceAbs[$i][$colAbs] = $this->convertDate($row[$i],$formatDate,$formatDateCourt);
			}
			
			$colAbs++;
		}
		$nbOrd = 0;
		$ligneOrd = 0;
		foreach($this->dbh->query($sqlOrd) as $row)
		{
			$nbOrd = floor(count($row)/2);
			for($i=0;$i<$nbOrd;$i++)
			{
				if(!isset($matriceOrd[$ligneOrd]))
				{
				
				$matriceOrd[$ligneOrd] = array();
				}
				if($row[$i] == "SRT")
				{
				echo $row[$i]."<br>";
				echo strtotime($row[$i]);
				}
				array_push($matriceOrd[$ligneOrd],$this->convertDate($row[$i],$formatDate,$formatDateCourt));
			}
			$ligneOrd++;
		}
		foreach($this->dbh->query($sqlData) as $row)
		{
			$rowOrdKey = $this->convertDate($row[$ordKey],$formatDate,$formatDateCourt);
			$rowAbsKey = $this->convertDate($row[$absKey],$formatDate,$formatDateCourt);
			$rowDataKey = $this->convertDate($row[$dataKey],$formatDate,$formatDateCourt);
				if(!isset($matriceData[$rowOrdKey][$rowAbsKey]))
				{
					if(count($textes) == 0)
					{
					$matriceData[$rowOrdKey][$rowAbsKey] = array("white",$rowDataKey,$rowAbsKey,$rowOrdKey,$rowDataKey);
					}
					elseif(isset($couleurs[$rowDataKey]) && isset($textes[$rowDataKey]))
					{
					$matriceData[$rowOrdKey][$rowAbsKey] = array($couleurs[$rowDataKey],$textes[$rowDataKey],$rowAbsKey,$rowOrdKey,$rowDataKey);
					}
					elseif(isset($couleurs[$rowDataKey]))
					{
					$matriceData[$rowOrdKey][$rowAbsKey] = array($couleurs[$rowDataKey],"",$rowAbsKey,$rowOrdKey,$rowDataKey);
					}
					elseif(isset($textes[$rowDataKey]))
					{
					$matriceData[$rowOrdKey][$rowAbsKey] = array("",$textes[$rowDataKey],$rowAbsKey,$rowOrdKey,$rowDataKey);
					}
					else
					{
					$matriceData[$rowOrdKey][$rowAbsKey] = array("white","",$rowAbsKey,$rowOrdKey,$rowDataKey);
					}
				}
				else
				{
				}
		}	
		
	$ColAbs = count($matriceAbs);
	$colOrd = $nbOrd;
	$ligneAbs = $nbAbs;
	$ligneOrd = count($matriceOrd);
	$ligne = $ligneAbs + $ligneOrd;
	$col = $colAbs + $colOrd;
	$form2 = "<div class='row'><div class='span15'><table>";
	$temp = "";
	$isTemp = false;
		for($i=0;$i<$ligne;$i++)
		{
		$form2 .= "<tr>";
			for($j=0;$j<$col-1;$j++)
			{

				if($i < $ligneAbs && $j < $colOrd)
				{
				$form2 .= "<th bgcolor='white' style='border:1px solid gray'>";
					if(!$this->isFiltre)
					{
					$form2 .= "<a href='".$this->url."?";
					$form2 .= "nbfiltre=2&filtre0=".$filtreSqlName."&type=filtre&valid0=on&pardeb0=+&filtrefieldname0=".$filtreFieldName."&filtresigne0=>%3D&filtrevalue0=&filtrevalue0_jour=".$jour_Mdate1."&filtrevalue0_mois=".$mois_Mdate1."&filtrevalue0_annee=".$annee_Mdate1."&parfin0=+";
					$form2 .= "&filtre1=".$filtreSqlName."&and1=and&valid1=on&pardeb1=+&filtrefieldname1=".$filtreFieldName."&filtresigne1=<%3D&filtrevalue1=&filtrevalue1_jour=".$jour_Mdate2."&filtrevalue1_mois=".$mois_Mdate2."&filtrevalue1_annee=".$annee_Mdate2."&parfin1=+";
					$form2 .= "'><i class='icon-backward'></i></a>&nbsp;&nbsp;";
					$form2 .= "<a href='".$this->url."?";
					$form2 .= "nbfiltre=2&filtre0=".$filtreSqlName."&type=filtre&valid0=on&pardeb0=+&filtrefieldname0=".$filtreFieldName."&filtresigne0=>%3D&filtrevalue0=&filtrevalue0_jour=".$jour_Pdate1."&filtrevalue0_mois=".$mois_Pdate1."&filtrevalue0_annee=".$annee_Pdate1."&parfin0=+";
					$form2 .= "&filtre1=".$filtreSqlName."&and1=and&valid1=on&pardeb1=+&filtrefieldname1=".$filtreFieldName."&filtresigne1=<%3D&filtrevalue1=&filtrevalue1_jour=".$jour_Pdate2."&filtrevalue1_mois=".$mois_Pdate2."&filtrevalue1_annee=".$annee_Pdate2."&parfin1=+";
					$form2.= "'><i class='icon-forward'></i></a></i>";
					}
				$form2 .= "</th>";
				}
				elseif($i < $ligneAbs)
				{
					//YC 06/04/2012 font
					$form2 .= "<th bgcolor='#DDDDDD' style='";
					if($scrollheight)
					{
					$form2 .= "";
					}
					
					$form2 .= "height:42px;border:1px solid gray;'><font face='Calibri' size='2'>".$matriceAbs[$i][$j-$colOrd]."</font></th>";
				}
				elseif($j < $colOrd)
				{
					//YC 06/04/2012 font
					$form2 .= "<th bgcolor='#DDDDDD' style='";
					if($scrollwidth)
					{
					$form2 .= "visibility:visible;";
					$form2 .= "border:1px solid gray;";
					}
					elseif($scrollheight)
					{
					$form2 .= "border:1px solid gray;";
					}
					$form2 .= "'><font face='Calibri' size='2'>".$matriceOrd[$i-$ligneAbs][$j]."</font></th>";
				}
				else
				{
					if($i == 25)
					{
					$temp .= "<td bgcolor='#DDDDDD' style='height:42px;border:1px solid gray;'><font face='Calibri' size='2'>".$matriceAbs[0][$j-$colOrd]."</font></td>";
					$isTemp = true;
					}
				$matriceOrdValue = $this->convertDate($matriceOrd[$i-$ligneAbs][0],$formatDate,$formatDateCourt);
				$matriceAbsValue = $this->convertDate($matriceAbs[0][$j-$colOrd],$formatDate,$formatDateCourt);
					if(isset($matriceData[$matriceOrdValue][$matriceAbsValue]))
					{
					$tab = $matriceData[$matriceOrdValue][$matriceAbsValue];
					$form2 .= "<td align='center' bgcolor='".$tab[0]."' title='".$tab[2]."/".$tab[3]."' style='";
						if($scrollheight)
						{
						$form2 .= "border:1px solid gray;";
						}
						elseif($scrollwidth)
						{
						$form2 .= "border:1px solid gray;";
						}
					$form2 .= "' title='".$tab[2]."/".$tab[3]."'>";
					//YC 06/04/2012 font
					$form2 .= "<font face='Calibri' size='2'>";
					$form2 .= "<b>".$tab[1]."</b>";
					//YC 06/04/2012 font
					$form2 .="</font></td>";
					}
					else
					{
					$form2 .= "<td style='";
						if($scrollheight)
						{
						$form2 .= "border:1px solid gray;";
						}
						elseif($scrollwidth)
						{
						$form2 .= "border:1px solid gray;";
						}
					
					$form2 .= "'>&nbsp;</td>";
					}
				}
			}
		$form2 .= "</tr>";
			if($isTemp)
			{
				$isTemp = false;
				$form2.= "<tr><td></td>".$temp."</tr>";
			}
		}
	$form2 .= "</table></div></div>";
	$temp = "<div style='position:absolute;overflow:hidden;";
	if($scrollwidth)
	{
		if(!$this->isIE())
		{
		$temp .= "max-width:90%;";
		}
		else
		{
		$temp .= "width:90%;";
		}
	}
	elseif($scrollheight)
	{
		if(!$this->isIE())
		{
		$temp .= "max-height:40px;max-width:93.5%;z-index:4";
		}
		else
		{
			if(!$this->isIE())
			{
			$temp .= "max-width:95%;";
			}
			else
			{
			$temp .= "width:95%;";
			}
		}
	}
	$temp .= "'>".$form2."</div>";
	/*$form1 = $temp;
	
	$temp = "<div style='position:absolute;overflow:auto;";
	if($scrollwidth)
	{
		if(!$this->isIE())
		{
		$temp .= "max-width:90%;";
		}
		else
		{
		$temp .= "width:90%;";
		}
	}
	elseif($scrollheight)
	{
		if(!$this->isIE())
		{
		$temp .= "max-width:95%;";
		}
		else
		{
		$temp .= "width:95%;";
		}
	}
	$temp .= "'>".$form2."</div>";
	$form2 = $temp;*/
	return $form2;
	}
	
	
	/*JMS 18/12/2026 : ajoute la date du fichier à son adresse : le navigateur le recharge dès qu'il change*/
	function urlVersion($fichier)
	{
		return $fichier.'?v='.(int)@filemtime(__DIR__.'/'.$fichier);
	}

	/*JMS 18/12/2026 : plage de dates des plannings (accueil et attributions).
	Lit "plage" (une des clés de $plages) et "date" (AAAA-MM-JJ) dans l'URL. Toute valeur invalide est remplacée : les dates retournées
	peuvent donc être placées dans les requêtes.
	*/
	function plage_planning($plages = array('semaine' => 'Semaine','mois' => 'Mois','2mois' => '2 mois'))
	{
		$plage = isset($_GET['plage']) ? $_GET['plage'] : '';
		if(!is_string($plage) || !isset($plages[$plage]))
		{
		$plage = '2mois';
		}
		$ajd = date('Y-m-d');
		$date = $ajd;
		if(isset($_GET['date']) && is_string($_GET['date']) && preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D',$_GET['date'],$d) && checkdate((int)$d[2],(int)$d[3],(int)$d[1]))
		{
		$date = $_GET['date'];
		}
		$mois = array(1 => 'janv.','févr.','mars','avr.','mai','juin','juil.','août','sept.','oct.','nov.','déc.');
		if($plage == 'semaine')
		{
		$debut = new DateTime($date);
		$debut->modify('-'.($debut->format('N') - 1).' days');
		$fin = clone $debut;
		$fin->modify('+6 days');
		$pas = '7 days';
		}
		else
		{
		$debut = new DateTime(substr($date,0,8).'01');
		$fin = clone $debut;
		$nbMois = array('mois' => 1,'2mois' => 2,'6mois' => 6);
		$fin->modify('+'.$nbMois[$plage].' months');
		$fin->modify('-1 day');
		$pas = '1 month';
		}
		$precedent = clone $debut;
		$precedent->modify('-'.$pas);
		$suivant = clone $debut;
		$suivant->modify('+'.$pas);

		//Titre : "14 – 20 déc. 2026", "Déc. 2026" ou "Oct. – nov. 2026"
		$titreDebut = $mois[(int)$debut->format('n')];
		$titreFin = $mois[(int)$fin->format('n')].' '.$fin->format('Y');
		if($debut->format('Y') != $fin->format('Y'))
		{
		$titreDebut .= ' '.$debut->format('Y');
		}
		if($plage == 'semaine')
		{
		$titreDebut = $debut->format('j').($debut->format('n') != $fin->format('n') ? ' '.$titreDebut : '');
		$titreFin = $fin->format('j').' '.$titreFin;
		}
		$titre = ($plage == 'mois') ? ucfirst($titreFin) : ucfirst($titreDebut).' – '.$titreFin;

		$debut = $debut->format('Y-m-d');
		$fin = $fin->format('Y-m-d');
		return array(
			'plage' => $plage,
			'plages' => $plages,
			'debut' => $debut,
			'fin' => $fin,
			//Date gardée quand on change de plage : aujourd'hui s'il est affiché, sinon le début de la plage
			'date' => ($ajd >= $debut && $ajd <= $fin) ? $ajd : $debut,
			'precedent' => $precedent->format('Y-m-d'),
			'suivant' => $suivant->format('Y-m-d'),
			'titre' => $titre
		);
	}

	/*JMS 18/12/2026 : lien vers le planning pour une plage et une date. Garde le choix Equipe / Domaine de l'accueil.*/
	function lien_planning($plage,$date,$info = false)
	{
		$param = array('plage' => $plage,'date' => $date);
		if(isset($_GET['SWITCHER']))
		{
		$param['SWITCHER'] = ($_GET['SWITCHER'] == '1') ? '1' : '0';
		}
		if($info)
		{
		$param['info'] = '1';
		}
		return htmlspecialchars($this->url.'?'.http_build_query($param,'','&'));
	}

	/*JMS 18/12/2026 : lien vers le formulaire de commentaire d'une attribution.
	Les valeurs sont passées en valeurs et non en noms de paramètres : PHP remplace les espaces et les points des noms par "_".
	*/
	function lien_commentaire($row,$p)
	{
		$param = array(
			'modifCommentaire' => '1',
			'nom' => $row['NOM'],
			'tma' => $row['TMA'],
			'jour' => $row['jour'],
			'demijour' => $row['DemiJour'],
			'commentaire' => (string)$row['CommentaireAtt'],
			'plage' => $p['plage'],
			'date' => $p['date']
		);
		return htmlspecialchars($this->url.'?'.http_build_query($param,'','&'));
	}

	/*JMS 18/12/2026 : flèches mois (ou semaine) précédent / suivant, dans le coin du tableau*/
	function fleches_planning($p)
	{
		return '<a href="'.$this->lien_planning($p['plage'],$p['precedent']).'" class="icon-backward" style="margin-right:10px" title="Précédent"></a>
			<a href="'.$this->lien_planning($p['plage'],$p['suivant']).'" class="icon-forward" title="Suivant"></a>';
	}

	/*JMS 18/12/2026 : légende et sélecteur de plage affichés au-dessus des plannings*/
	function selecteur_plage($p,$legende = true)
	{
		$form = '';
		if($legende)
		{
		$form .= '
	<a href="'.$this->lien_planning($p['plage'],$p['date'],true).'" class="icon-info-sign icon-black" title="Légende"></a>';
		}
		$form .= '
	<span class="plage-bloc plage-nav">
		<a href="'.$this->lien_planning($p['plage'],$p['precedent']).'" title="Précédent">&lsaquo;</a>
		<strong>'.$p['titre'].'</strong>
		<a href="'.$this->lien_planning($p['plage'],$p['suivant']).'" title="Suivant">&rsaquo;</a>
	</span>
	<a class="plage-bloc plage-ajd" href="'.$this->lien_planning($p['plage'],date('Y-m-d')).'">Aujourd\'hui</a>
	<span class="plage-bloc plage-choix">';
		foreach($p['plages'] as $plage => $libelle)
		{
		$form .= '
		<a href="'.$this->lien_planning($plage,$p['date']).'"'.($plage == $p['plage'] ? ' class="actif"' : '').'>'.$libelle.'</a>';
		}
		$form .= '
	</span>';
		return $form;
	}

	/*JMS 18/12/2026 : planning des astreintes : une ligne par TMA, une colonne par jour.
	Chaque case liste les personnes disponibles (NOM-NIVEAU) par ordre de niveau : affectées à la TMA et sans absence ce jour-là.
	*/
	function planning_astreintes()
	{
		$p = $this->plage_planning(array('mois' => 'Mois','2mois' => '2 mois','6mois' => '6 mois'));
		$bornes = array($p['debut'],$p['fin']);

		$fermetures = array();
		$requete = $this->dbh->prepare("SELECT TMA AS TMA, DATE_FERM AS JOUR FROM fermetures WHERE DATE_FERM BETWEEN ? AND ?");
		$requete->execute($bornes);
		foreach($requete as $row)
		{
		$fermetures[strtolower($row['TMA'])][substr($row['JOUR'],0,10)] = true;
		}

		$listes = array();
		$nbLignes = 1;
		$requete = $this->dbh->prepare("SELECT calendrier.JOUR AS JOUR, affectations.TMA AS TMA,
			GROUP_CONCAT(CONCAT(affectations.NOM,'-',affectations.NIVEAU) ORDER BY affectations.NIVEAU SEPARATOR '/') AS LISTE
			FROM calendrier CROSS JOIN affectations
			WHERE calendrier.JOUR BETWEEN ? AND ?
			AND DAYOFWEEK(calendrier.JOUR) BETWEEN 2 AND 6
			AND NOT EXISTS (SELECT 1 FROM absences WHERE absences.NOM = affectations.NOM AND absences.DATE_ABS = calendrier.JOUR)
			GROUP BY calendrier.JOUR, affectations.TMA");
		$requete->execute($bornes);
		foreach($requete as $row)
		{
		$listes[strtolower($row['TMA'])][substr($row['JOUR'],0,10)] = $row['LISTE'];
		//Nombre de lignes dans la case : 16 caractères par ligne, sans couper un nom
		$lignes = 1;
		$longueur = 0;
			foreach(explode('/',(string)$row['LISTE']) as $personne)
			{
			$taille = strlen($personne) + 1;
				if($longueur > 0 && $longueur + $taille > 16)
				{
				$lignes++;
				$longueur = 0;
				}
			$longueur += $taille;
			}
		$nbLignes = max($nbLignes,$lignes);
		}
		//Même hauteur pour toutes les cases : celle de la liste la plus longue
		$hauteur = max(30,$nbLignes * 14 + 4);

		//Entête : un jour par colonne, étroite pour les week-ends et jours fériés
		$jours = array();
		$entete = '';
		foreach($this->dbh->query($this->jours_planning_pec($p['debut'],$p['fin'])) as $row)
		{
		$jour = substr($row['JOUR'],0,10);
		$ferme = ($row['ferie'] == 1 || $row['weekend'] == 1);
		$jours[$jour] = $ferme;
		$date = date_format(date_create($jour),'D d-m-Y');
		$classe = ($ferme ? '' : ' astreinte-jour').($jour == date('Y-m-d') ? ' planning-ajd' : '');
		$entete .= '
		<th class="planning-th'.$classe.'">'.$this->convertDate($date,$ferme ? 'd m' : 'l d F Y',true).'</th>';
		}

		$cal = '
	<div class="planning-form planning-astreintes">
	<div class="planning-barre">'.$this->selecteur_plage($p,false).'
		<span class="astreinte-legende"><i style="background-color:#A2A2A2"></i>Fermé</span>
		<span class="astreinte-legende"><i style="background-color:#FC4120"></i>Personne de disponible</span>
	</div>
	<div class="planning-scroll">
	<table class="planning-table">
	<thead>
	<tr>
		<th class="planning-th planning-coin">
			'.$this->fleches_planning($p).'
		</th>'.$entete.'
	</tr>
	</thead>
	<tbody>';
		foreach($this->dbh->query("SELECT DISTINCT TMA AS TMA FROM tma ORDER BY TMA") as $row)
		{
		$cle = strtolower($row['TMA']);
		$nom = htmlspecialchars($row['TMA']);
		$cal .= '
	<tr style="height:'.($hauteur + 1).'px">
		<th class="planning-th planning-nom">'.$nom.'</th>';
			foreach($jours as $jour => $ferme)
			{
				if($ferme)
				{
				$cal .= '<td bgcolor="#A2A2A2" class="planning-we-td"></td>';
				}
				elseif(isset($fermetures[$cle][$jour]))
				{
				$cal .= '<td bgcolor="#A2A2A2" class="astreinte-jour" title="'.$nom.' : fermé"></td>';
				}
				elseif(empty($listes[$cle][$jour]))
				{
				$cal .= '<td bgcolor="#FC4120" class="astreinte-jour" title="'.$nom.' : personne de disponible"></td>';
				}
				else
				{
				$liste = htmlspecialchars($listes[$cle][$jour]);
				$cal .= '<td class="astreinte-jour" title="'.$nom.' : '.$liste.'"><div style="height:'.$hauteur.'px">'.'<span>'.str_replace('/','/</span><span>',$liste).'</span></div></td>';
				}
			}
		$cal .= '
	</tr>';
		}
		$cal .= '
	</tbody>
	</table>
	</div>
	</div>
	<script type="text/javascript" src="'.$this->urlVersion('./js/planning.js').'"></script>
	';
		return $cal;
	}
	//JMS fin modif

	/*WSE 04/01/2021 : Génère la requête pour le planning des absences*/
	function requete_planning_abs($debut,$fin) //JMS 18/12/2026 : $fin en paramètre
	{
		$sql="SELECT CalendTMA.nom, 
	CalendTMA.jour, 
	CalendTMA.DemiJour, 
    (CASE WHEN CalendTMA.ferie=0 AND ISNULL(fermetures.date_ferm) AND DAYOFWEEK(CalendTMA.jour) between 2 and 6 THEN 0 ELSE 1 END) AS Ferme, 
    (CASE WHEN ISNULL(absences.type_abs) THEN '' ELSE absences.type_abs END) AS CauseAbs, (CASE WHEN absences.valid_abs=0 THEN 0 ELSE 1 END) AS valid, 
    absences.commentaire AS CommentaireAbs, 
    (CASE WHEN (CalendTMA.demiJour='AM' AND absences.matin=1) OR (CalendTMA.demiJour='PM' AND absences.apres_midi=1) THEN 1 ELSE 0 END) AS Absence,
    (CASE WHEN (absences.matin=1 AND absences.apres_midi=1) THEN 1 ELSE 0 END) AS JourneeEntiere,
    '' as NbPers 
    
FROM (SELECT nom, ferie, jour, DemiJour 
      FROM (users 
      CROSS JOIN 
      (SELECT jour, 'AM' AS DemiJour, ferie 
      FROM calendrier 
      WHERE jour BETWEEN '".$debut."' and '".$fin."'
      UNION 
      SELECT jour, 'PM' AS DemiJour, ferie 
      FROM calendrier 
      WHERE jour BETWEEN '".$debut."' and '".$fin."') AS CalDemiJour))AS CalendTMA 

LEFT OUTER JOIN fermetures ON fermetures.TMA = CalendTMA.nom AND fermetures.date_ferm= CalendTMA.jour 
LEFT OUTER JOIN absences ON absences.date_abs = CalendTMA.jour AND absences.nom=CalendTMA.nom 

ORDER BY CalendTMA.nom, CalendTMA.jour, CalendTMA.DemiJour;";
	return($sql);
	}
	
	function jours_planning_abs($debut,$fin){ //JMS 18/12/2026 : $fin en paramètre
		$jours = "select calendrier.JOUR, calendrier.ferie,
	(CASE WHEN DAYOFWEEK(calendrier.JOUR)=7 OR DAYOFWEEK(calendrier.JOUR)=1 THEN 1 ELSE 0 END) AS weekend
	from calendrier 
	where jour BETWEEN '".$debut."' and '".$fin."' ORDER BY calendrier.JOUR;";
	return($jours);
	}
	
	
	/*WSE 11/2020 : Création du planning d'absences tenant compte des demi-journées*/
	function planning_absences($sqlEquipe)
	{				
		$listeEquipe=array();
		foreach ($this->dbh->query($sqlEquipe) as $row)
		{
		array_push($listeEquipe,$row['NOM']);
		}	
//JMS 18/12/2026 : sélecteur de plage, entêtes et colonne des noms fixes (styles .planning-scroll de css/bootstrap.css)
$p=$this->plage_planning();
//JMS 21/12/2026 : classe planning-accueil, pour la largeur minimale des jours propre à l'accueil
$cal='
<form method="POST" action="'.$this->lien_planning($p['plage'],$p['date']).'" class="planning-form planning-accueil planning-'.$p['plage'].'">
<div class="planning-barre">'.$this->selecteur_plage($p).'
</div>';

////// Tableau	
$cal.='
<div class="planning-scroll">
<table class="planning-table">
<thead>
<tr>
	<th rowspan=2 colspan=2 class="planning-th planning-coin">
		'.$this->fleches_planning($p).'
	</th>';
//JMS fin modif
		 
	$requete=$this->requete_planning_abs($p['debut'],$p['fin']);
	$jours=$this->jours_planning_abs($p['debut'],$p['fin']);

	//Affichage de la liste des jours sur la première ligne
	$nbJours=0;
	$entete='';
	foreach  ($this->dbh->query($jours) as $row)
	{	
		$date=date_create($row['JOUR']);
		$date1=date_format($date,'D d-m-Y');
		$jsemaine =  substr($this->convertDate($date1,'l d F',true),0,2);
		$jour = date_format($date,'d');
		$mois = date_format($date,'m');		
		$formatdate = $jsemaine.' '.$jour.' '.$mois;	
		$ajdClasse = (date_format($date,'Y-m-d') == date('Y-m-d')) ? ' planning-ajd' : ''; //JMS 18/12/2026
		$cal .= '
		<th colspan=2 class="planning-th'.$ajdClasse.'" style="background-color:#ddd;font-size:10px">'.$formatdate.'</th>';
		$nbJours=$nbJours+1;
		$entete.='
		<th colspan=2 class="planning-th" style="background-color:#ddd;font-size:10px">'.$formatdate.'</th>';
	}
	$cal .='
</tr>
<tr>';
	$entete .='
</tr>
<tr>';
	
	//Affichage de 'AM' et 'PM' sous chaque jour (deuxième ligne du tableau)
	foreach  ($this->dbh->query($jours) as $row){
		if($row['ferie']==1 OR $row['weekend']==1){
			
			$cal .= "
			<th class='planning-th' colspan='2' style='background-color:grey'></th>";
			$entete .= "
			<th class='planning-th' colspan='2' style='background-color:grey'></th>";
		}
		else{

			$cal .= "
			<th class='planning-th' style='background-color:#ddd;font-size:7px'>AM</th><th class='planning-th' style='background-color:#ddd;font-size:7px'>PM</th>";
			$entete .= "
			<th class='planning-th' style='background-color:#ddd;font-size:7px'>AM</th><th class='planning-th' style='background-color:#ddd;font-size:7px'>PM</th>";
		}
	}
	$cal .='
</tr>
</thead>
<tbody>';
	$entete .='
</tr>';

	//Remplissage du tableau ligne par ligne
	$tmaCours='';
	$personneCours='';
	$premier=true;
	$cpt=0;
	$idpopup=0;
	$idattrib=0;
	$iddesattrib=0;
	$prochain=true;
	$ajd=date('Ymd');
	
	foreach  ($this->dbh->query($requete) as $row){
			if (in_array($row['nom'],$listeEquipe) && $prochain){
				$dateLigne=date(('Ymd'),strtotime($row['jour']));
				//Quand on change de personne
				if ($row['nom']!= $personneCours){
					if($personneCours==''){
						$cal.='
		<tr>
			<th class="planning-th planning-nom" colspan=2 style="background-color:#ddd;width:10px">'.$row['nom'].'</th>';
						$premier=false;
						$personneCours=$row['nom'];
					}
					else{
						$cal.='
		</tr>
		<tr>
			<th class="planning-th planning-nom" colspan=2 style="background-color:#ddd;width:10px">'.$row['nom'].'</th>';
						$personneCours=$row['nom'];
					}
				}
				
					//Fermeture
					if($row['Ferme']==1){
						$cal.='
					<td bgcolor=#A2A2A2 class="planning-we-td"></td>';
					}
					
					//Pas fermé
					else{
						$couleur="#FFFFFF";
						//Absence
						if($row['JourneeEntiere']==1){
							$col=2;
							$prochain=false;
						}
						else{
							$col=1;
						}
						
						if ($row['Absence']==1){
							$couleur_abs="#62F2BB";
							$couleur_txt="black";
							if($row['CauseAbs']=="Conges"){
								$motif=" c ";
								if ($row['valid']==1){
								$motif=strtoupper($motif);
								}
							}
							elseif($row['CauseAbs']=="Congés"){
							$motif="c ";
							if ($row['valid']==1){
							$motif=strtoupper($motif);
							}
							}
							elseif($row['CauseAbs']=="Maladie"){
								$motif="M ";
								$couleur_abs="lightblue";
							}
							elseif($row['CauseAbs']=="Mission Interne"){
								$motif="Mi";
								$couleur_abs="indianred";
								$couleur_txt="white";
							}
							elseif($row['CauseAbs']=="Mission Externe" OR $row['CauseAbs']=="Mission" ){
								$motif="Me";
								$couleur_abs="indianred";
								$couleur_txt="white";
							}
							elseif($row['CauseAbs']=="RTT"){
								$motif="r ";
								if ($row['valid']==1){
								$motif=strtoupper($motif);
								}
							}
							elseif($row['CauseAbs']=="Temps Partiel"){
								$motif="TP";
							}
							else{
								$motif="";
							}
							
							//Affichage d'un popup avec le commentaire associé à l'absence
							if ($row['CommentaireAbs']!=NULL){
							$cal.='	<script>
		function showPopup'.$idpopup.'() {
		  var popup = document.getElementById("myPopup'.$idpopup.'");
		  popup.classList.toggle("show");
		}
		function hidePopup'.$idpopup.'() {
		  var form = document.getElementById("myPopup'.$idpopup.'");
		  popup.classList.toggle("hide");
		}
		</script>';
							$cal.='<td bgcolor='.$couleur_abs.' class="planning-abs-td" style="height:20px;width:10px" colspan='.$col.'>
									<div class="popup" onmouseover="showPopup'.$idpopup.'()" onmouseout="hidePopup'.$idpopup.'()">
									<input class="button-cal-abs" style="background-color:'.$couleur_abs.';color:'.$couleur_txt.'" type="button" value="'.$motif.'">
									<span class="popuptext" id="myPopup'.$idpopup.'">'.$row['CommentaireAbs'].'</span>
									</div>
									</td>';
							$idpopup+=1;
							}
							// Pas de création de popup car pas de commentaire
							else{
								$cal.='
					<td bgcolor='.$couleur_abs.' class="planning-abs-td" style="height:20px;width:10px;color:'.$couleur_txt.'" colspan='.$col.'>'.$motif.'</td>';
							}
						}
						
						else{
								$cal.='
					<td bgcolor='.$couleur.' class="planning-abs-td" style="height:25px;width:10px"></td>';
						}
				}
			}
			else{
				$prochain=true;
			}
		}
	//JMS 18/12/2026 : fermeture des balises
	$cal.='
</tr>
</tbody>
</table>
</div>
</form>
<script type="text/javascript" src="'.$this->urlVersion('./js/planning.js').'"></script>
';	
	return($cal);
}

		/*
	WSE 07/01/2021 : Affiche la légende pour le planning des absences
	*/
	function legende_abs(){
			if (isset($_GET['info']))
			{			
				$form = "
				</div>
				</div>
				<div id='formCom' style='background-color:#FFFFFF;position:absolute;right:40%;top:30%;z-index:11;border-style:solid;border-color:black;'>
					<form class='form-horizontal' method='post' action='".$this->url."'><ul>";
				$form .= "<p align='right'><input type='button' onclick=\"window.document.getElementById('formCom').style.visibility='hidden';\" value='X'>&nbsp;&nbsp;</p>";
				$form .= "<input type='hidden' name='formCommentaire'><legend>Légende :&nbsp;&nbsp&nbsp;&nbsp</legend>";
				$form.= "<table style='border-spacing=2px'>
						<tr>
							<th class='legend-a-th' bgcolor='#62F2BB' style='color:black'>TP
							</th>
							<th class='legend-b-th'>&nbsp;&nbspTemps Partiel
							</th>
							<th class='legend-a-th' bgcolor='white'>
							</th>
							<th class='legend-b-th'>&nbsp;&nbspDisponible
							</th>
						</tr>
						<tr class=espace><td></td></tr>
						<tr>
							<th class='legend-a-th' bgcolor='#62F2BB' style='color:black'>c
							</th>
							<th class='legend-b-th'>&nbsp;&nbspCongé non validé
							</th>
							<th class='legend-a-th' bgcolor='grey'>
							</th>
							<th class='legend-b-th'>&nbsp;&nbspWeek-ends et jours fériés 
							</th>							
						</tr>
						<tr class=espace><td></td></tr>
						<tr>
							<th class='legend-a-th' bgcolor='#62F2BB' style='color:black'>C
							</th>
							<th class='legend-b-th'>&nbsp;&nbspCongé validé
							</th>
						</tr>
						<tr class=espace><td></td></tr>
						<tr>
							<th class='legend-a-th' bgcolor='lightblue' style='color:black'>M
							</th>
							<th class='legend-b-th'&nbsp;&nbsp>&nbsp;&nbspMaladie
							</th>
						</tr>
						<tr class=espace><td></td></tr>
						<tr>
							<th class='legend-a-th' bgcolor='indianred'>Me
							</th>
							<th class='legend-b-th'>&nbsp;&nbspMission Externe
							</th>
						</tr>
						<tr class=espace><td></td></tr>
						<tr>
							<th class='legend-a-th' bgcolor='indianred'>Mi
							</th>
							<th class='legend-b-th'>&nbsp;&nbspMission Interne
							</th>
						</tr>
						<tr class=espace><td></td></tr>
						<tr>
							<th class='legend-a-th' bgcolor='#62F2BB' style='color:black'>r
							</th>
							<th class='legend-b-th'>&nbsp;&nbspRTT non validé
							</th>
						</tr>
						<tr class=espace><td></td></tr>
						<tr>
							<th class='legend-a-th' bgcolor='#62F2BB' style='color:black'>R
							</th>
							<th class='legend-b-th'>&nbsp;&nbspRTT validé
							</th>
						</tr>";
						$form.="
						</th>
						</tr>
						</table>
							";
				$form .= "</form></div><br>";
				print($form);
			}
	}
	
	
	/*WSE 22/12/2020 : Génère la requête pour le planning des prises en charge*/
	function requete_planning_pec($date,$fin) //JMS 18/12/2026 : $fin en paramètre
	{
		$sql="SELECT  CalendTMA.TMA,
		CalendTMA.jour, 
        CalendTMA.DemiJour,
        'Personne' As TypeLigne,
        affectations.NOM,
		(CASE WHEN CalendTMA.ferie=0 AND ISNULL(fermetures.DATE_FERM) AND DAYOFWEEK(CalendTMA.jour) between 2 and 6 THEN 0 ELSE 1 END) AS Ferme,
		(CASE WHEN ISNULL(absences.TYPE_ABS) THEN '' ELSE absences.TYPE_ABS END) AS CauseAbs,
		(CASE WHEN absences.VALID_ABS=0 THEN '0' ELSE '1' END) AS valid,
		absences.COMMENTAIRE AS CommentaireAbs,
		(CASE WHEN ISNULL(attributions.NOM) THEN 0 ELSE 1 END) AS PriseEnCharge,
    	(CASE WHEN (CalendTMA.DemiJour='AM' AND absences.MATIN=1) OR (CalendTMA.DemiJour='PM' AND absences.APRES_MIDI=1) THEN 1 ELSE 0 END) AS Absence,
		(CASE WHEN (absences.MATIN=1 AND absences.APRES_MIDI=1) THEN '1' ELSE '0' END) AS JourneeEntiere,
		attributions.COMMENTAIRE AS CommentaireAtt,
    	'' as NbPers
 
FROM
  
	(SELECT TMA, ferie, jour, DemiJour 
		FROM (tma CROSS JOIN 
		(SELECT jour, 'AM' AS DemiJour, ferie FROM calendrier WHERE jour BETWEEN '".$date."' and '".$fin."'
		UNION 
		SELECT jour, 'PM' AS  DemiJour, ferie  FROM calendrier WHERE jour BETWEEN '".$date."' and '".$fin."')      
	AS CalDemiJour)
 )AS CalendTMA
 
    LEFT OUTER JOIN fermetures ON fermetures.TMA = CalendTMA.TMA AND fermetures.DATE_FERM= CalendTMA.jour
    LEFT OUTER JOIN affectations ON affectations.TMA = CalendTMA.TMA
    LEFT OUTER JOIN absences ON absences.NOM = affectations.NOM AND absences.date_abs = CalendTMA.jour
    LEFT OUTER JOIN attributions ON attributions.NOM = affectations.NOM  AND  attributions.tma= CalendTMA.TMA AND (BINARY attributions.DemiJour)= (BINARY CalendTMA.DemiJour)
    AND  attributions.jour = CalendTMA.jour 
    AND  attributions.jour= CalendTMA.jour

UNION ALL

SELECT  CalendTMA.TMA, 
		CalendTMA.jour, 
        CalendTMA.DemiJour,
        'Cumul' As TypeLigne,
        'Total' AS NOM,
		(CASE WHEN CalendTMA.ferie=0 AND ISNULL(fermetures.DATE_FERM) AND DAYOFWEEK(CalendTMA.jour) between 2 and 6 THEN 0 ELSE 1 END) AS Ferme,
		'0' AS valid,
		'' AS CauseAbs,
		'' AS CommentaireAbs,
		0 AS PriseEnCharge,
        0 AS absence,
		'' AS CommentaireAtt,
		'0' AS JourneeEntiere,
		Count(affectations.NOM) - SUM(CASE WHEN (CalendTMA.DemiJour='AM' AND absences.MATIN=1) OR (CalendTMA.DemiJour='PM' AND absences.APRES_MIDI=1) THEN 1 ELSE 0 END) as NbPers
FROM
	(SELECT TMA, ferie, jour, DemiJour 
		FROM (tma CROSS JOIN 
		(SELECT jour, 'AM' AS DemiJour, ferie FROM calendrier WHERE jour BETWEEN '".$date."' and '".$fin."'
		UNION 
		SELECT jour, 'PM' AS  DemiJour, ferie  FROM calendrier WHERE jour BETWEEN '".$date."' and '".$fin."')      
	AS CalDemiJour)
 )AS CalendTMA

LEFT OUTER JOIN fermetures ON fermetures.TMA = CalendTMA.TMA AND fermetures.DATE_FERM= CalendTMA.jour
LEFT OUTER JOIN affectations ON affectations.TMA = CalendTMA.TMA
LEFT OUTER JOIN absences ON absences.NOM = affectations.NOM AND absences.DATE_ABS = CalendTMA.jour

GROUP BY  CalendTMA.TMA , CalendTMA.jour, CalendTMA.DemiJour, Ferme
ORDER BY tma, TypeLigne DESC, NOM, jour, DemiJour;";

	return($sql);
	}
	
	function jours_planning_pec($date,$fin) //JMS 18/12/2026 : $fin en paramètre
	{
		$jours = "select calendrier.JOUR, calendrier.ferie,
(CASE WHEN DAYOFWEEK(calendrier.JOUR)=7 OR DAYOFWEEK(calendrier.JOUR)=1 THEN 1 ELSE 0 END) AS weekend
from calendrier 
where jour BETWEEN '".$date."' and '".$fin."' ORDER BY calendrier.JOUR;";
	return($jours);
	}
		
	
	/*WSE 11/2020 : Création du planning d'affectations avec possibilité de choisir les personnes attribuées*/
	function planning_pec($tma,$tma_respo)
	{	
		//JMS 18/12/2026 : sélecteur de plage, entêtes et deux premières colonnes fixes (styles .planning-scroll de css/bootstrap.css).
		//La fonction catsel, qui affiche le tableau de la TMA choisie, est dans js/planning.js
		$p=$this->plage_planning();
	// Création de la liste déroulante en fonction des TMA
		$cal='
	<form method="POST" action="'.$this->lien_planning($p['plage'],$p['date']).'" class="planning-form planning-attributions planning-'.$p['plage'].'">
	<div class="planning-barre">
			<span>Par TMA :</span>
			  <select id="planning-tma" onchange="catsel(this)">
			  <option value="tout">Tout</option>';
		//JMS fin modif
		  
	$i=0;
	$resultat = $this->dbh->query($tma);
	$nbPer=array();
	$listeTMA=array();
	foreach  ($resultat as $row)
	{	
		$cal .= '<option value="'.$i.'">'.$row['TMA'].'</option>';
		$i=$i+1;
		array_push($nbPer,$row['NB']);
		array_push($listeTMA,$row['TMA']);
	}
	
	$listeTMArespo=array();
	foreach ($this->dbh->query($tma_respo) as $row)
	{
		array_push($listeTMArespo,$row['TMA']);
	}
	if (count($listeTMA)!=0){
		//JMS 18/12/2026
		$cal.='</select>';
		if ((in_array($row['TMA'],$listeTMArespo) OR $this->isAdmin())){
		$cal.='
	<input type="submit" value="Enregistrer" name="attributions">
	<input type="button" onclick="window.location.reload(false)" value="Annuler"/>';
	}
	$cal.=$this->selecteur_plage($p).'
	</div>';

	////// Tableau	
	$fleches=$this->fleches_planning($p);
	$cal.='
	<div id="tout" class="planning-scroll">
	<table class="planning-table">
	<thead>
	<tr>
		<th rowspan=2 colspan=2 class="planning-th planning-coin">'.$fleches.'</th>';
	//JMS fin modif
			 
		$requete=$this->requete_planning_pec($p['debut'],$p['fin']);
		$jours=$this->jours_planning_pec($p['debut'],$p['fin']);

		//Affichage de la liste des jours sur la première ligne
		$nbJours=0;
		$entete='';
		foreach  ($this->dbh->query($jours) as $row){	
			$ajdClasse = (substr($row['JOUR'],0,10) == date('Y-m-d')) ? ' planning-ajd' : ''; //JMS 18/12/2026
			if($row['ferie']==1 OR $row['weekend']==1){
				$date=date_create($row['JOUR']);
				$date=date_format($date,'D d-m-Y');
				$formatdate = $this->convertDate($date,'d m',true);			
			}
			else{
			$date=date_create($row['JOUR']);
			$date=date_format($date,'D d-m-Y');
			$formatdate = $this->convertDate($date,'l d F Y',true);
			}
			$cal .= '
			<th colspan=2 class="planning-th'.$ajdClasse.'">'.$formatdate.'</th>';
			$nbJours=$nbJours+1;
			$entete.='
			<th colspan=2 class="planning-th'.$ajdClasse.'">'.$formatdate.'</th>';
		}
		$cal .='
	</tr>
	<tr>';
		$entete .='
	</tr>
	<tr>';
		
		//Affichage de 'AM' et 'PM' sous chaque jour (deuxième ligne du tableau)
		foreach  ($this->dbh->query($jours) as $row){
			if($row['ferie']==1 OR $row['weekend']==1){
				
				$cal .= "
				<th class='planning-th' colspan='2' style='background-color:grey'></th>";
				$entete .= "
				<th class='planning-th' colspan='2' style='background-color:grey'></th>";
			}
			else{

				$cal .= "
				<th class='planning-th'>AM</th><th class='planning-th'>PM</th>";
				$entete .= "
				<th class='planning-th'>AM</th><th class='planning-th'>PM</th>";
			}
		}
		$cal .='
	</tr>
	</thead>
	<tbody>';
		$entete .='
	</tr>
	</thead>
	<tbody>';

		//Remplissage du tableau ligne par ligne
		$tmaCours='';
		$personneCours='';
		$premier=true;
		$cpt=0;
		$idpopup=0;
		$idattrib=0;
		$iddesattrib=0;
		$prochain=true;
		$tma='';
		$id=0;
		$ajd=date('Ymd');
		
		foreach  ($this->dbh->query($requete) as $row){
		if (in_array($row['TMA'],$listeTMA) && $prochain){
			$dateLigne=date(('Ymd'),strtotime($row['jour']));
			if ($row['TMA']!=$tmaCours){
				//JMS 18/12/2026
				if ($id>0){
					$tma.='
	</tr>
	</tbody>
	</table>
	</div>';
				}
				$tma.='
	<div id="'.$id.'" class="planning-scroll" style="display:none">
	<table class="planning-table">
	<thead>
	<tr>
		<th rowspan=2 colspan=2 class="planning-th planning-coin">'.$fleches.'</th>
	';
				//JMS fin modif
				$tma.=$entete;
				$tma.='
	<tr>
		<th rowspan='.($nbPer[$cpt]+2).' class="planning-th planning-tma">'.$row['TMA'].'</th>';
				
				$id+=1;
				
				if ($premier){
					$cal.='
	<tr>
		<th rowspan='.($nbPer[$cpt]+2).' class="planning-th planning-tma">'.$row['TMA'].'</th>';
					$tmaCours=$row['TMA'];
					$personneCours='';
				}
				else{
					$cal.='
	</tr>
	</tr>
	<tr>
		<th rowspan='.($nbPer[$cpt]+2).' class="planning-th planning-tma">'.$row['TMA'].'</th>';	
					$tmaCours=$row['TMA'];
					$personneCours='';
				}
				$cpt+=1;
			}
			
			//Quand on change de personne
			if ($row['NOM']!= $personneCours){
				if($personneCours==''){
					$cal.='
	<tr>
		<th class="planning-th planning-personne">'.$row['NOM'].'</th>';
					$tma.='
	<tr>
		<th class="planning-th planning-personne">'.$row['NOM'].'</th>';
					$premier=false;
					$personneCours=$row['NOM'];
				}
				else{
					$cal.='
	</tr>
	<tr>
		<th class="planning-th planning-personne">'.$row['NOM'].'</th>';
					$tma.='
	</tr>
	<tr>
		<th class="planning-th planning-personne">'.$row['NOM'].'</th>';
					$personneCours=$row['NOM'];
				}
			}
			
			//Cumul
			if ($row['TypeLigne']=='Cumul'){
				if($row['Ferme'] ==1){
					$cal.='
				<td bgcolor=grey class="planning-we-td"></td>';
					$tma.='
				<td bgcolor=grey class="planning-we-td"></td>';
				}
				else{
					if($row['NbPers']==0){
						$couleur='#FC4120';
					}
					else{
						$couleur='#FEFECE';
					}
					$cal.='
					<td bgcolor='.$couleur.' class="planning-td-total">'.$row['NbPers'].'</td>';
					$tma.='
					<td bgcolor='.$couleur.' class="planning-td-total">'.$row['NbPers'].'</td>';
				}
			}
			//Personne
			else{
				
				//Fermeture
				if($row['Ferme']==1){
					$cal.='
				<td bgcolor=#A2A2A2 class="planning-we-td"></td>';
					$tma.='
				<td bgcolor=#A2A2A2 class="planning-we-td"></td>';
				}
				
				//Pas fermé
				else{
					//Couleur verte pour le matin
					if ($row['DemiJour']=='AM'){
					$couleur="#CEFEDC";
					}
					//Couleur bleue pour l'après-midi
					else{
					$couleur="#CEF1FE";
					}
						
					//Absence
					if ($row['Absence']==1){
						
						if($row['JourneeEntiere']==1){
							$col=2;
							$prochain=false;
						}
						else{
							$col=1;
						}
						
						$couleur_abs="#AFAFB9";
						if($row['CauseAbs']=="Conges"){
							$motif="c ";
							if ($row['valid']==1){
							$motif=strtoupper($motif);
							}
						}
						elseif($row['CauseAbs']=="Congés"){
							$motif="c ";
							if ($row['valid']==1){
							$motif=strtoupper($motif);
							}
						}	
						elseif($row['CauseAbs']=="Maladie"){
							$motif="M ";
						}
						elseif($row['CauseAbs']=="Mission Interne"){
							$motif="Mi";
							$couleur_abs="#ACA4C8";
						}
						elseif($row['CauseAbs']=="Mission Externe" OR $row['CauseAbs']=="Mission" ){
							$motif="Me";
							$couleur_abs="#ACA4C8";
						}
						elseif($row['CauseAbs']=="RTT"){
							$motif="r ";
							if ($row['valid']==1){
							$motif=strtoupper($motif);
							}
						}
						elseif($row['CauseAbs']=="Temps Partiel"){
							$motif="TP";
						}
						else{
							$motif="abs";
						}
						
						//Affichage d'un popup avec le commentaire associé à l'absence
						if ($row['CommentaireAbs']!=NULL){
						$cal.='	<script>
	function showPopup'.$idpopup.'() {
	  var popup = document.getElementById("myPopup'.$idpopup.'");
	  popup.classList.toggle("show");
	}
	function hidePopup'.$idpopup.'() {
	  var form = document.getElementById("myPopup'.$idpopup.'");
	  popup.classList.toggle("hide");
	}
	</script>';
						$cal.='<td bgcolor='.$couleur_abs.' class="planning-td" colspan='.$col.'>
								<div class="popup" onmouseover="showPopup'.$idpopup.'()" onmouseout="hidePopup'.$idpopup.'()">
								'.$motif.'
								<span class="popuptext" id="myPopup'.$idpopup.'">'.$row['CommentaireAbs'].'</span>
								</div>
								</td>';
						$idpopup+=1;
						
						$tma.='<td bgcolor='.$couleur_abs.' class="planning-td" colspan='.$col.'>
								<div class="popup" onmouseover="showPopup'.$idpopup.'()" onmouseout="hidePopup'.$idpopup.'()">
								'.$motif.'
								<span class="popuptext" id="myPopup'.$idpopup.'">'.$row['CommentaireAbs'].'</span>
								</div>
								</td>';
						$idpopup+=1;
						}
						// Pas de création de popup car pas de commentaire
						else{
							$cal.='
				<td bgcolor='.$couleur_abs.' class="planning-td" colspan='.$col.'>'.$motif.'</td>';
				
							$tma.='
				<td bgcolor='.$couleur_abs.' class="planning-td" colspan='.$col.'>'.$motif.'</td>';
						}
					}
					
					else{
						//Prise en charge
						if ($row['PriseEnCharge']==1){
							//Avec commentaire
							if ($row['CommentaireAtt']!=''){
								$cal.='	<script>
	function showPopupAttrib'.$idpopup.'a() {
	  var popup = document.getElementById("myPopup'.$idpopup.'a");
	  popup.classList.toggle("show");
	}
	function hidePopupAttrib'.$idpopup.'a() {
	  var popup = document.getElementById("myPopup'.$idpopup.'a");
	  popup.classList.toggle("hide");
	}
	</script>';
								$tma.='	<script>
	function showPopupAttrib'.$idpopup.'b() {
	  var popup = document.getElementById("myPopup'.$idpopup.'b");
	  popup.classList.toggle("show");
	}
	function hidePopupAttrib'.$idpopup.'b() {
	  var popup = document.getElementById("myPopup'.$idpopup.'b");
	  popup.classList.toggle("hide");
	}
	</script>';
								//Pour les gestionnaires des TMA et les Admin
								if ((in_array($row['TMA'],$listeTMArespo) OR $this->isAdmin()) AND ($dateLigne>=$ajd)){
									$cal.='
				<td class="planning-td" bgcolor=#FFC445>
					<div class="popup" onmouseover="showPopupAttrib'.$idpopup.'a()" onmouseout="hidePopupAttrib'.$idpopup.'a()">
					<input class="deselectCal" type="checkbox" id="desattrib'.$iddesattrib.'a" name="desattrib[]" value="\''.$row['NOM'].'\',\''.$row['TMA'].'\',\''.$row['jour'].'\',\''.$row['DemiJour'].'\'"" >
					<label for="desattrib'.$iddesattrib.'a">
					<a href ="'.$this->lien_commentaire($row,$p).'" style="max-height:1px;margin-bottom:-3px;margin-top:6px;display:inline;cursor:default;">
					<input class="button" type="button" style="max-height:15px;margin-bottom:0px;margin-top:0px;margin-right:-15px;padding:3px;display:inline;cursor:default;background-color:#0E3D76;border:none" title="Modifier le commentaire">
					<span class="popuptext" id="myPopup'.$idpopup.'a">'.$row['CommentaireAtt'].'</span>
					</a>
					</div>
				</td>';	

									$tma.='
				<td class="planning-td" bgcolor=#FFC445>
					<div class="popup" onmouseover="showPopupAttrib'.$idpopup.'b()" onmouseout="hidePopupAttrib'.$idpopup.'b()">
					<input class="deselectCal" type="checkbox" id="desattrib'.$iddesattrib.'b" name="desattrib[]" value="\''.$row['NOM'].'\',\''.$row['TMA'].'\',\''.$row['jour'].'\',\''.$row['DemiJour'].'\'"" >
					<label for="desattrib'.$iddesattrib.'b">
					<a href ="'.$this->lien_commentaire($row,$p).'" style="max-height:1px;margin-bottom:-3px;margin-top:6px;display:inline;cursor:default;">
					<input class="button" type="button" style="max-height:15px;margin-bottom:0px;margin-top:0px;margin-right:-15px;padding:3px;display:inline;cursor:default;background-color:#0E3D76;border:none" title="Modifier le commentaire">
					<span class="popuptext" id="myPopup'.$idpopup.'b">'.$row['CommentaireAtt'].'</span>
					</a>
					</div>
				</td>';	
								}
								else{
									$cal.='
				<td class="planning-td" bgcolor=#FFC445>
					<div class="popup" onmouseover="showPopupAttrib'.$idpopup.'a()" onmouseout="hidePopupAttrib'.$idpopup.'a()">
					<label for="desattrib'.$iddesattrib.'a" style="width:100%;height:100%;cursor:pointer;font-size:19px;text-align:center">...
					<span class="popuptext" id="myPopup'.$idpopup.'a">'.$row['CommentaireAtt'].'</span>
					</a>
					</div>
				</td>';	
									$tma.='
				<td class="planning-td" bgcolor=#FFC445>
					<div class="popup" onmouseover="showPopupAttrib'.$idpopup.'b()" onmouseout="hidePopupAttrib'.$idpopup.'b()">
					<label for="desattrib'.$iddesattrib.'b" style="width:100%;height:100%;cursor:pointer;font-size:19px;text-align:center">...
					<span class="popuptext" id="myPopup'.$idpopup.'b">'.$row['CommentaireAtt'].'</span>
					</a>
					</div>
				</td>';	
								}
						$iddesattrib+=1;
						$idpopup+=1;
						}
							//Prise en charge sans commentaire
							else{
								if ((in_array($row['TMA'],$listeTMArespo) OR $this->isAdmin()) AND $dateLigne>=$ajd){
								$cal.='
				<td class="planning-td" bgcolor=#FFC445>
					<div>
					<input class="deselectCal" type="checkbox" id="desattrib'.$iddesattrib.'a" name="desattrib[]" value="\''.$row['NOM'].'\',\''.$row['TMA'].'\',\''.$row['jour'].'\',\''.$row['DemiJour'].'\'"" >
					<label for="desattrib'.$iddesattrib.'a" style="color:#FFC445;">
					<a href ="'.$this->lien_commentaire($row,$p).'" style="height:4px">
					<input class="button" type="button" style="max-height:15px;margin-bottom:0px;margin-top:0px;margin-right:-15px;padding:3px;display:inline;cursor:default;border:none" title="Ajouter un commentaire">
					</a>
					</div>
					</td>';
								$tma.='
				<td class="planning-td" bgcolor=#FFC445>
					<div>
					<input class="deselectCal" type="checkbox" id="desattrib'.$iddesattrib.'b" name="desattrib[]" value="\''.$row['NOM'].'\',\''.$row['TMA'].'\',\''.$row['jour'].'\',\''.$row['DemiJour'].'\'"" >
					<label for="desattrib'.$iddesattrib.'b" style="color:#FFC445;">
					<a href ="'.$this->lien_commentaire($row,$p).'" style="height:4px">
					<input class="button" type="button" style="max-height:15px;margin-bottom:0px;margin-top:0px;margin-right:-15px;padding:3px;display:inline;cursor:default;border:none" title="Ajouter un commentaire">
					</a>
					</div>
					</td>';
						
								}
								else{
								$cal.='
				<td class="planning-td" bgcolor=#FFC445>
					</td>';	
								$tma.='
				<td class="planning-td" bgcolor=#FFC445>
					</td>';	
								}
								$iddesattrib+=1;
							}
						}
						//Dispo
						else{
							if ((in_array($row['TMA'],$listeTMArespo) OR $this->isAdmin()) AND $dateLigne>=$ajd){
							$cal.='<td bgcolor='.$couleur.' style="height:26px;width:29px"><input class="selectCal" style="min-height:30px;background-color:'.$couleur.'" id="attrib'.$idattrib.'a" name="attrib[]" type="checkbox" value="\''.$row['NOM'].'\',\''.$row['TMA'].'\',\''.$row['jour'].'\',\''.$row['DemiJour'].'\'"><label for="attrib'.$idattrib.'a"></td>';
							$tma.='<td bgcolor='.$couleur.' style="height:26px;width:29px"><input class="selectCal" style="min-height:30px;background-color:'.$couleur.'" id="attrib'.$idattrib.'b" name="attrib[]" type="checkbox" value="\''.$row['NOM'].'\',\''.$row['TMA'].'\',\''.$row['jour'].'\',\''.$row['DemiJour'].'\'"><label for="attrib'.$idattrib.'b"></td>';
							$idattrib+=1;
							}
							else{
								$cal.='
				<td bgcolor='.$couleur.' class="planning-td" style="height:26px;width:29px"></td>';
								$tma.='
				<td bgcolor='.$couleur.' class="planning-td" style="height:26px;width:29px"></td>';
							}
						}
					}
				}
			}
		}
		elseif(!$prochain){
			$prochain=true;
		}
		}
		//JMS 18/12/2026 : fermeture des balises
		$cal.='
	</tr>
	</tbody>
	</table>
	</div>';
		if ($id>0){
			$cal.=$tma.'
	</tr>
	</tbody>
	</table>
	</div>';
		}
		$cal.='
	</form>
	<script type="text/javascript" src="'.$this->urlVersion('./js/planning.js').'"></script>
	';
		//JMS fin modif
	}
	//JMS 18/12/2026 : aucune TMA à afficher
	else{
		$cal.='</select></div></form>';
	}
	return($cal);
}

	/*
	WSE 07/01/2021 : Affiche la légende pour le planning des prises en charge
	*/
	function legende_pec(){
			if (isset($_GET['info']))
			{			
				$form = "
				</div>
				</div>
				<div id='formCom' style='background-color:#FFFFFF;position:absolute;right:40%;top:30%;z-index:11;border-style:solid;border-color:black;'>
					<form class='form-horizontal' method='post' action='".$this->url."'><ul>";
				$form .= "<p align='right'><input type='button' onclick=\"window.document.getElementById('formCom').style.visibility='hidden';\" value='X'>&nbsp;&nbsp;</p>";
				$form .= "<input type='hidden' name='formCommentaire'><legend>Légende :&nbsp;&nbsp&nbsp;&nbsp</legend>
						  <h3>Personnes</h3>";
				$form.= "<table style='border-spacing=2px'>
						<tr>
							<th class='legend-a-th' bgcolor='#CEFEDC'>
							</th>
							<th class='legend-b-th'>&nbsp;&nbspDisponible
							</th>
							<th class='legend-a-th' bgcolor='grey'>TP
							</th>
							<th class='legend-b-th'>&nbsp;&nbspTemps Partiel
							</th>
						</tr>
						<tr class=espace><td></td></tr>
						<tr>
							<th class='legend-a-th' bgcolor='#CEF1FE'>
							</th>
							<th class='legend-b-th'>&nbsp;&nbspDisponible
							</th>
							<th class='legend-a-th' bgcolor='grey'>c
							</th>
							<th class='legend-b-th'>&nbsp;&nbspCongé non validé
							</th>

						</tr>
						<tr class=espace><td></td></tr>
						<tr>
							<th class='legend-a-th' bgcolor='#FFC445'>
							</th>
							<th class='legend-b-th'>&nbsp;&nbspPrise en charge
							</th>
							<th class='legend-a-th' bgcolor='grey'>C
							</th>
							<th class='legend-b-th'>&nbsp;&nbspCongé validé
							</th>
						</tr>
						<tr class=espace><td></td></tr>
						<tr>
							<th class='legend-a-th' bgcolor='grey'>
							</th>
							<th class='legend-b-th'>&nbsp;&nbspWeek-ends, jours fériés et fermetures client
							</th>
							<th class='legend-a-th' bgcolor='grey'>M
							</th>
							<th class='legend-b-th'&nbsp;&nbsp>&nbsp;&nbspMaladie
							</th>
						</tr>
						<tr class=espace><td></td></tr>
						<tr>
							<th></th><th></th>
							<th class='legend-a-th' bgcolor='#ACA4C8'>Me
							</th>
							<th class='legend-b-th'>&nbsp;&nbspMission Externe
							</th>	
						</tr>
						<tr class=espace><td></td></tr>
						<tr>
							<th></th><th></th>
							<th class='legend-a-th' bgcolor='#ACA4C8'>Mi
							</th>
							<th class='legend-b-th'>&nbsp;&nbspMission Interne
							</th>
						</tr>
						<tr class=espace><td></td></tr>
						<tr>
							<th></th><th></th>
							<th class='legend-a-th' bgcolor='grey'>r
							</th>
							<th class='legend-b-th'>&nbsp;&nbspRTT non validé
							</th>
						</tr>
						<tr class=espace><td></td></tr>
						<tr>
							<th></th><th></th>
							<th class='legend-a-th' bgcolor='grey'>R
							</th>
							<th class='legend-b-th'>&nbsp;&nbspRTT validé
							</th>
						</tr>";
						$form.="
						</th>
						</tr>
						</table>
						<h3>Total</h3>";
					$form.= "<table style='border-spacing=2px'>
						<tr>
							<th class='legend-a-th' bgcolor='#FC4120'>0
							</th>
							<th class='legend-b-th'&nbsp;&nbsp>&nbsp;&nbspPas de personnes disponibles
							</th>
						</tr>
						<tr class=espace><td></td></tr>
						<tr>
							<th class='legend-a-th' bgcolor='#FEFECE' style='color:black;font-style:italic'>x
							</th>
							<th class='legend-b-th'>&nbsp;&nbspNombre de personnes disponibles
							</th>
						</tr>";
						$form.="
						</th>
						</tr>
						</table>";
				$form .= "</form></div><br>";
				print($form);
			}
	}

	/*
	WSE 01/12/2020 : Insère les attributions aux TMA en fonction de la sélection de l'utilisateur sur la page des attributions
	*/
	function ajout_attribution(){
		if(isset($_POST['attributions']) && !empty($_POST['attrib'])){
			$sql="INSERT INTO attributions(nom, tma,jour,DemiJour) VALUES ";
			$attributions=array();
			foreach($_POST['attrib'] as $valeur)
			{
				array_push($attributions,$valeur);
			}
			
			$attrib_uniques=array_unique($attributions);
			
			foreach($attrib_uniques as $attrib){
				$sql.="(".$attrib."), ";
			}
			$sql=substr($sql,0,-2);
			$sql.=";";
			$this->dbh->beginTransaction();
			$count = $this->dbh->exec($sql);
			$this->dbh->commit();
		}
		if (isset($_POST['attributions']) && !empty($_POST['desattrib'])){
			$sql="DELETE FROM attributions where  ";
			foreach($_POST['desattrib'] as $valeur)
			{
				$v=explode(",",$valeur);
				$sql.='(nom='.$v[0].' AND tma='.$v[1].' AND jour='.$v[2].' AND DemiJour='.$v[3].') OR ';
			}
			$sql=substr($sql,0,-3);
			$sql.=";";
			$this->dbh->beginTransaction();
			$count = $this->dbh->exec($sql);
			$this->dbh->commit();
		}
	}
	
	/*
	WSE 02/12/2020 : génère le formulaire pour la modification des commentaires
	*/
	function form_modif_commentaire()
	{
		// if($this->autorisations["MODIFIER"])
		// {
			if (isset($_GET['modifCommentaire']))
			{
				$p = $this->plage_planning(); //JMS 18/12/2026 : garde la plage affichée après la validation
				//JMS 18/12/2026 : valeurs lues par nom (voir lien_commentaire) et protégées pour l'affichage
				$get = array();
				foreach(array('nom','tma','jour','demijour','commentaire') as $champ)
				{
				$get[$champ] = (isset($_GET[$champ]) && is_string($_GET[$champ])) ? htmlspecialchars($_GET[$champ],ENT_QUOTES,'UTF-8') : '';
				}
				//JMS fin modif
				$script = "";
				
				$form = "
				<div id='formCom' style='background-color:#FFFFFF;position:absolute;right:40%;top:30%;z-index:11;border-style:solid;border-color:black;'>
					<form class='form-horizontal' method='post' action='".$this->lien_planning($p['plage'],$p['date'])."'><ul>";
				$form .= "<p align='right'><input type='button' onclick=\"window.document.getElementById('formCom').style.visibility='hidden';\" value='X'>&nbsp;&nbsp;</p>";
				$form .= "<input type='hidden' name='formCommentaire'><legend>Modifier le commentaire :&nbsp;&nbsp&nbsp;&nbsp</legend>";
				$form.= "<table>
						<tr>
							<th>
							<label> Utilisateur :&nbsp;&nbsp;&nbsp </label>
							</th>
							<th>
							<input id='usr' value='".$get['nom']."' type='text' class='input-large' style='height:30px;margin-right:15px' name='nom' readonly='readonly'>
							</th>
						</tr>
						<tr>
							<th>
							<label> TMA :&nbsp;&nbsp;&nbsp</label>
							</th>
							<th>
							<input id='tma' value='".$get['tma']."' type='text' class='input-large' style='height:30px;margin-right:15px' name='tma' readonly='readonly'> 
							</th>
						</tr>
						<tr>
							<th>
							<label> Jour :&nbsp;&nbsp;&nbsp</label>
							</th>
							<th>
							<input id='jour' value='".$get['jour']."' type='text' class='input-large' style='height:30px;margin-right:15px' name='jour' readonly='readonly'>
							</th>
						</tr>
						<tr>
							<th>
							<label> Demi journée :&nbsp;&nbsp;&nbsp</label>
							</th>
							<th>
							<input id='jour' value='".$get['demijour']."' type='text' class='input-large' style='height:30px;margin-right:15px' name='demijour' readonly='readonly'>
							</th>
						</tr>
						<tr>
							<th>
							<label>Commentaire :&nbsp;&nbsp;&nbsp</label>
							</th>
							<th>";
						if ($get['commentaire']==''){
							$form.="
							<input id='inputMdp1' type='text' class='input-large' maxlength='50' style='height:30px;margin-right:15px' name='NvCommentaire' placeholder='Commentaire'>";
						}
						else{
							$form.="
							<input id='inputMdp1' type='text' class='input-large' maxlength='50' style='height:30px;margin-right:15px' name='NvCommentaire' value='".$get['commentaire']."'>";
						}
						$form.="
						</th>
						</tr>
						</table>
							";
				$form .= "<button class='btn btn-large' type='submit'>Valider</button>";
				$form .= "</form></div><br>";
				return $this->scrollBar($form);
			}
		//}
	}
	
	/*
	WSE 02/12/2020 : modification du commentaire
	*/
	function modif_commentaire()
	{
		if (isset($_POST['NvCommentaire'])){
			//JMS 18/12/2026 : requête préparée, une apostrophe dans le commentaire provoquait une erreur SQL
			$requete = $this->dbh->prepare("UPDATE attributions SET commentaire = ? WHERE nom = ? AND tma = ? AND jour = ? AND DemiJour = ?");
			$requete->execute(array($_POST['NvCommentaire'],$_POST['nom'],$_POST['tma'],$_POST['jour'],$_POST['demijour']));
			//JMS fin modif
		}
		
	}
	
	/*
	WSE 02/07/2020 : génère le formulaire pour la réinitialisation du mot de passe des utilisateurs
	*/
	function form_reinit_mdp($sqlName)
	{
		$sql = $this->generateSql($sqlName);
		if($this->autorisations["MODIFIER"])
		{
			if (isset($_GET['reinitmdp']))
			{
				$sql = "SELECT * FROM (".$sql;
				$sql .= ")t WHERE ";
				$get = array_keys($_GET);
				$nb = count($get);
				$j = 0;
			
				for($i=0;$i<$nb;$i++)
					{
						if($j > 0)
						{
						$sql .= " AND ";
						}
						if($get[$i] != "selection" && $get[$i] != "reinitmdp")
						{
						$sql .= " ".$get[$i]." = '".str_replace(array(':et'),'&',htmlspecialchars($_GET[$get[$i]]))."' ";
						$j++;
						}
					}
				$script = "";
				
				$form = "<div id='2' style='background-color:#FFFFFF;position:absolute;right:40%;top:30%;z-index:11;border-style:solid;border-color:black;'>
				<form class='form-horizontal' method='post' action='".$this->url."'><ul>";
				$form .= "<p align='right'><input type='button' onclick=\"window.document.getElementById('2').style.visibility='hidden';\" value='X'>&nbsp;&nbsp;</p>";
				$form .= "<input type='hidden' name='reinitmdp'>
				<legend>Formulaire de réinitialisation de mot de passe&nbsp;&nbsp&nbsp;&nbsp</legend>";
				
				$keys = array_keys($this->attributs);
				$nb = count($keys);
			
				for($i=0;$i<$nb;$i++)
				{
					foreach  ($this->dbh->query($sql) as $row)
					{
						if ($keys[$i] == "NOM")
						{
							$form .= "<label>Utilisateur :&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp";
							$form .= "<input id='usr' value='".$row[$keys[$i]]."' type='text' class='input-large' style='height:30px;' name='NOM' readonly='readonly'> </label>";
							$form .= "</td></tr><tr><td>";
						}
					}
				}			
				
				$form .= "<label>Nouveau mot de passe :&nbsp;&nbsp;&nbsp";
				$form .= "<input id='inputMdp1' type='password' class='input-large' style='height:30px;' name='NvMdp1' required ></label>";
				$form .= "<label>Confirmer :&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
				$form .= "<input id='inputMdp2' type='password' class='input-large' style='height:30px;' name='NvMdp2' required>&nbsp;&nbsp&nbsp;&nbsp&nbsp;&nbsp&nbsp;&nbsp</label>";
				$form .= "</br>";
				$form .= "<button class='btn btn-large' type='submit'>Réinitialiser</button>";
				$form .= "</td></tr></table>";
				$form .= "</div></form><br>";
				return $this->scrollBar($form);
			}
		}
	}
	
	
	/*
	Génère le formulaire de modification à partir d'un nom de requête passée en paramètre.
	*/
	function form_modification($sqlName)
	{	
	$sql = $this->generateSql($sqlName);
		if($this->autorisations["MODIFIER"])
		{
			if(isset($_GET["selection"]))
			{
			//MGRR 10/05/2012
			$sql = "SELECT * FROM (".$sql;
			$sql .= ")t WHERE ";
			//FIN Modif
			$get = array_keys($_GET);
			$nb = count($get);
			$j = 0;
			for($i=0;$i<$nb;$i++)
				{
					if($j > 0)
					{
					$sql .= " AND ";
					}
					if($get[$i] != "selection")
					{
					$sql .= " ".$get[$i]." = '".str_replace(array(':et'),'&',htmlspecialchars($_GET[$get[$i]]))."' ";
					$j++;
					}
				}
			
			$script = "";
			//WSE : modification de la position right:0% -> right:40%
			$form = "<div id='2' style='background-color:#FFFFFF;position:absolute;right:40%;top:30%;z-index:11;border-style:solid;border-color:black;'>
			<form class='form-horizontal' method='post' action='".$this->url."'><ul>";
			$form .= "<p align='right'><input type='button' onclick=\"window.document.getElementById('2').style.visibility='hidden';\" value='X'>&nbsp;&nbsp;</p>";
			$form .= "<input type='hidden' name='type' value='modification'>
			<legend>Formulaire de modification</legend>
			";
			$keys = array_keys($this->attributs);
			$nb = count($keys);
			$dateinc = 0;
			
			for($i=0;$i<$nb;$i++)
			{
				foreach  ($this->dbh->query($sql) as $row)
				{
					if($this->isKey($keys[$i]))
					{
					$form .= "<input type='hidden' name='".$keys[$i]."_key' value='".$row[$keys[$i]]."'>";
					}
					if(isset($this->attributMasques[$keys[$i]]))
					{
						$form .= "<input type='hidden' name=".$keys[$i]." value='".$this->attributMasques[$keys[$i]]."'>";
					}
					elseif(isset($this->attributs[$keys[$i]]) && $this->attributs[$keys[$i]] != "")
					{
						
						switch($this->attributs[$keys[$i]])
						{
							case "DATE":
							$form .= "<div class='control-group'><label class='control-label' for='input".$i."'>".$keys[$i]."</label><div class='controls'>";
							$form .= "<input type='hidden' name='".$keys[$i]."_old' value='".$row[$keys[$i]]."'>";
							$form .= $this->calendrier($keys[$i],$this->convertDate($row[$keys[$i]],"Y-m-d"));
							$form .= "</div></div>";
							break;
							case "SELECT":
							$form .= "<div class='control-group'><label class='control-label' for='input".$i."'>".$keys[$i]."</label><div class='controls'><select name='".$keys[$i]."'style='width:100px'>";
								
								if(!$this->autorisations["TOUS"] && ($this->attributTable[$keys[$i]][0] == "users" || $this->attributTable[$keys[$i]][0] == "affectations" || $this->attributTable[$keys[$i]][0] == "absences"))
								{
									$where = " WHERE NOM = '".$_SESSION["LOGIN"]."'";
								}
								else
								{
									$where = "";
								}
								
								$sql2 = "select distinct ".$this->attributTable[$keys[$i]][1]." from ".$this->attributTable[$keys[$i]][0].$where." order by ".$this->attributTable[$keys[$i]][1]." ASC";
								foreach  ($this->dbh->query($sql2) as $row2)
								{
									if($row2[$this->attributTable[$keys[$i]][1]] == $row[$keys[$i]])
									{
									$form .= "<option value='".$row2[$this->attributTable[$keys[$i]][1]]."' selected>".$row2[$this->attributTable[$keys[$i]][1]]."</option>";
									}
									else
									{
									$form .= "<option value='".$row2[$this->attributTable[$keys[$i]][1]]."'>".$row2[$this->attributTable[$keys[$i]][1]]."</option>";
									}
								}
							$form .= "</select></div></div>";
							break;
							case "CHECKBOX":
								if($row[$keys[$i]] == 1)
								{
								$form .= "<div class='control-group'><label class='control-label' for='input".$i."'>".$keys[$i]."</label><div class='controls'><select name='".$keys[$i]."' style='width:80px'><option value='0'>Non</option><option value='1' selected>Oui</option></select></div></div>";
								}
								else
								{
								$form .= "<div class='control-group'><label class='control-label' for='input".$i."'>".$keys[$i]."</label><div class='controls'><select name='".$keys[$i]."' style='width:80px'><option value='0' selected>Non</option><option value='1'>Oui</option></select></div></div>";
								}
							
							break;
							case "MD5":
							$form .= "<div class='control-group'><label class='control-label' for='input".$i."'>".$keys[$i]."</label><input class='input-xlarge' style='height:30px;' id='input".$i."' type='hidden' name='".$keys[$i]."' value='".$row[$keys[$i]]."'></div></div>";
							break;
							default:
								$form .= "<div class='control-group'><label class='control-label' for='input".$i."'>".$keys[$i]."</label><div class='controls'><input class='input-xlarge' style='height:30px;' id='input".$i."' type='text' name='".$keys[$i]."' value='".$row[$keys[$i]]."'></div></div>";
						}
					}
					else
					{
					$form .= "<div class='control-group'><label class='control-label' for='input".$i."'>".$keys[$i]."</label><div class='controls'><input class='input-xlarge' style='height:30px;' id='input".$i."' type='text' name='".$keys[$i]."' value='".$row[$keys[$i]]."'></div></div>";
					}
				}
			}

			$form .= "<div class='controls'><button class='btn btn-large' type='submit'>Modifier</button></div>";
			$form .= "</form></div>".$script;
			return $this->scrollBar($form);
			}
			else
			{
			return "";
			}
		}
		else
		{
		return "";
		}
	}
		
	//WSE 10/07/2020 : création du formulaire de suppression multiple d'absence
	function form_suppression()
	{	
		if($this->autorisations["SUPPRIMER"])
		{	
			/*WSE 07/07/2020 : début modification pour ne pas ouvrir systématiquement le formulaire de création dans le calendrier et dans les absences
			ajout de && $this->nom != "calendrier d'astreinte" */
			if(isset($_POST["type"]) && $_POST["type"] == "creation" && $this->nom != "calendrier d'astreinte" && $this->nom != "absence")
			//WSE fin modif
			{
				$form = "<div id='6' style='background-color:#FFFFFF;position:absolute;right:40%;top:20%;z-index:10;border-style:solid;border-color:black;visibility:visible;'>";
			}
			else
			{
				$form = "<div id='6' style='background-color:#FFFFFF;position:absolute;right:40%;top:20%;z-index:10;border-style:solid;border-color:black;visibility:hidden;'>";
			}
			$form .= "<p align='right'><input type='button' onclick=\"window.document.getElementById('6').style.visibility='hidden';\" value='X'>&nbsp;&nbsp;</p>";
			$form .= "<form class='form-horizontal' method='post' action='".$this->url."'>";
			$form .= "<legend>&nbsp;&nbspFormulaire de suppression</legend><input type='hidden' name='typeSupMulti' value='suppressionMulti'>";
			
			$form .= "<div class='control-group'><label class='control-label' for='input1'>Date de début :</label><div class='controls'>";
			$form .= $this->calendrier("dateDebut");
			$form .= "</div>";
			$form .= "<div class='control-group'><label class='control-label' for='input1'>Date de fin :</label><div class='controls'>";
			$form .= $this->calendrier("dateFin");
			$form .= "</div></br>";
			
			if(!$this->autorisations["TOUS"])
			{
				$where = " WHERE NOM = '".$_SESSION["LOGIN"]."'";
			}
			else
			{
				$where = "";
			}
			$sql = "select distinct NOM from absences".$where." order by NOM ASC";
			
			$form .= "<div class='control-group'><label class='control-label' for='input2'>NOM</label><div class='controls'><select name='NOM'>";
			
			foreach  ($this->dbh->query($sql) as $row)
			{
				$form .= "<option value='".$row['NOM']."'";
				$form .= "selected";
				$form .= ">".$row['NOM']."</option>";
			}
			$form .= "</select></div></div>";
			
			$keys = array_keys($this->attributs);
			$nb = count($keys);
			$dateinc = 0;
		
		
			$form.="</br>";
			
			$form .= "<div class='controls'><button class='btn btn-large' type='submit'>Supprimer</button></div>";
			
			$form .= "</form></div>";
			return $form;
		}
		
		else
		{
		$form = "<div id='6' style='background-color:#FFFFFF;position:absolute;right:40%;top:30%;z-index:10;border-style:solid;border-color:black;visibility:hidden;'>";
		$form .= "<p align='center'>Vous n'avez pas de droit de créer";
		$form .= "<br><input type='button' value='OK' onclick=\"window.document.getElementById('1').style.visibility='hidden';\"></p></div>";
		return $form;
		}
	}
	
	
	/*
	Génère le formulaire de sélection à partir d'un nom de requête
	On peut modifier son titre, sa taille et surligner des lignes avec une couleur.
	MGRR 11/10/2013: Suppression des actions lorsque l'utilisateur n'y a pas le droit.
	Suppression des attributs masqués dans les formulaires.
	MGRR 18/10/2013: Suppression du droit de modifier une absence validée
	*/
	function form_selection($sqlName, $titre = "", $width = 60, $height = 80, $color = array())
	{
		if($this->autorisations["SELECTIONNER"])
		{
			if(isset($_GET["filtrerapide"]))
			{
				$filtreKeys = array_keys($_GET);
				$nb = count($filtreKeys);
				for($i=0;$i<$nb;$i++)
				{
					if($filtreKeys[$i] != "filtrerapide")
					{
					$value = $filtreKeys[$i]."='".str_replace(array(':et'),'&',htmlspecialchars($_GET[$filtreKeys[$i]]))."'";
					array_push($this->requetes[$sqlName],$value);
					}
				}
			}
			$sql = $this->generateSql($sqlName);
			$form = "<form method='post' action='".$this->url."'>";
			if($titre != "")
			{
			$form .= "<legend>".$titre."</legend>";
			}
			//-------------------------------------------------------------------//
			$nb_lignes = 0;
			$sqlcount = "select count(*) as 'nb' from (".$sql.")t";
			foreach  ($this->dbh->query($sqlcount) as $row)
			{
			$nb_lignes = $row["nb"];
			}
			//JMS 18/12/2026 : l'en-tête ne défile plus avec la molette
			$form .= "<div style='position:absolute;width:100%;max-height:40px;overflow-y:hidden;scrollbar-gutter:stable;z-index:6'>";
			//JMS fin modif
			$form .= "<table class='table'><input type='hidden' name='type' value='selection'>";
			$form .= "<tr><th bgcolor='white'><i class='icon-refresh'></i></a>&nbsp;".$nb_lignes."</th>";
			
			if(isset($this->attributs["MDP"]))
			{
				unset($this->attributs["MDP"]);
			}
			$keys = array_keys($this->attributs);
			$nb = count($keys);
			
			for($i=0;$i<$nb;$i++)
			{
			//MGRR 2/7/2012: masque les attributs masqués
				//if(!isset($this->attributMasques[$keys[$i]]))
				//{
				$form .= "<th bgcolor='white'>".$keys[$i]."</th>";
				//}
			
			}
			if($this->autorisations["AJOUTER"])
			{
				// WSE 10/07 : Ajout du bouton pour la suppression multiple d'absences
				if ($this->nom == 'absence')
				{
					$form .= "<th bgcolor='white'>ACTIONS (<a onclick=\"window.document.getElementById('1').style.visibility='visible';\">Créer</a>)(<a onclick=\"window.document.getElementById('6').style.visibility='visible';\">Supprimer</a>)</th>";
				}
				else
				{
				// WSE fin modif
				
					$form .= "<th bgcolor='white'>ACTIONS (<a onclick=\"window.document.getElementById('1').style.visibility='visible';\">Créer</a>)</th>";
				}
			}
			else
			{
			$form .= "<th bgcolor='white'>ACTIONS&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</th>";
			}
			$form .="</tr>";	
			
			foreach  ($this->dbh->query($sql) as $row)
			{
				$selection = "";
				$nb2 = count($this->keys);
				for($i=0;$i<$nb2;$i++)
				{
					if($i > 0)
					{
					$selection .= "&";
					}
					$selection .= $this->keys[$i]."=".str_replace(array('&'),':et',$row[$this->keys[$i]]);
				}
			$form .= "<tr";

			$colorKeys = array_keys($color);
				$nbColor = count($colorKeys);
				for($ic=0;$ic<$nbColor;$ic++)
				{
					if(isset($color[$colorKeys[$ic]][$row[$colorKeys[$ic]]]))
					{
					$form .= " bgcolor='".$color[$colorKeys[$ic]][$row[$colorKeys[$ic]]]."'";
					break;
					}
				}
			$form .= "><td></td>";
			$valider = true;
				for($j=0;$j<$nb;$j++)
				{
				//MGRR 2/7/2012: masque les attributs masqués
					//if(!isset($this->attributMasques[$keys[$j]]))
					//{
						if(isset($this->attributs[$keys[$j]]) && $this->attributs[$keys[$j]] != "")
						{							
							if($keys[$j] == "VALID_ABS" && $row[$keys[$j]] == 1)
							{
							$valider = false;
							}
							if($this->attributs[$keys[$j]] == "DATE")
							{
							$formatdate = $this->convertDate($row[$keys[$j]]);
							$form .= "<td><a href='".$this->url."?filtrerapide&".$keys[$j]."=".str_replace(array('&'),':et',$row[$keys[$j]])."'><i class='icon-search'></i></a>&nbsp;".$formatdate."</td>";
							}
							elseif(!isset($variableadefinir))
							{
							$form .= "<td><a href='".$this->url."?filtrerapide&".$keys[$j]."=".str_replace(array('&'),':et',$row[$keys[$j]])."'><i class='icon-search'></i></a>&nbsp;".$row[$keys[$j]]."</td>";
							}
							else
							{
							$form .= "<td>".$row[$keys[$j]]."</td>";
							}
						}
						elseif(!isset($variableadefinir))
						{
						$form .= "<td><a href='".$this->url."?filtrerapide&".$keys[$j]."=".str_replace(array('&'),':et',$row[$keys[$j]])."'><i class='icon-search'></i></a>&nbsp;".$row[$keys[$j]]."</td>";
						}
						else
						{
						$form .= "<td>".$row[$keys[$j]]."</td>";
						}
					//}
					
				}

				$form .= "<td>";
				
					if(($valider) && $this->autorisations["MODIFIER"])
					{
					$form .= "<i class='icon-pencil'></i>&nbsp;<a href='".$this->url."?selection&".$selection."'>Modifier</a>";
					}
					else
					{
					$form .= "<i></i>&nbsp;<a>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</a>";
					}
					if($this->tablename == "absences" && $valider && $this->autorisations["FILTRER"])
					{
					$form .= "&nbsp;<i class='icon-check'></i>&nbsp;<a href='".$this->url."?valider&".$selection."'>Valider</a>";
					}
					
					//JMS 21/12/2026 : besoin 4, une absence, même validée, peut être supprimée par son auteur
					if((!$valider || $this->autorisations["FILTRER"] || $this->tablename == "absences") && $this->autorisations["SUPPRIMER"])
					{
					$form .= "&nbsp;<i class='icon-remove'></i>&nbsp;<a href='".$this->url."?suppression&".$selection."'>Supprimer</a>";
					}
					else
					{
					$form .= "&nbsp;<i></i>&nbsp;<a>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</a>";
					}
				$form .= "</td>";
				
				$form .= "</tr>";
			}
			$form .= "</table></div>";
			$form .= "<div style='position:absolute;width:100%;max-height:80%;overflow-y:scroll;z-index:5'>";
			$form .= "<table class='table'><input type='hidden' name='type' value='selection'>";
			$form .= "<tr ><th bgcolor='white' ><i class='icon-refresh'></i></a>&nbsp;".$nb_lignes."</th>";
			
			$keys = array_keys($this->attributs);
			$nb = count($keys);
			
			$valid_abs = false;
			for($i=0;$i<$nb;$i++)
			{
			//MGRR 2/7/2012: masque les attributs masqués
				//if(!isset($this->attributMasques[$keys[$i]]))
				//{
				$form .= "<th bgcolor='white' >".$keys[$i]."</th>";
				if($keys[$i] == "VALID_ABS")
				{
					$valid_abs = $i;
				}
				//}
			
			}
			$form .= "<th bgcolor='white' >ACTIONS</th>";
			$form .="</tr>";	
			
			foreach  ($this->dbh->query($sql) as $row)
			{
				$selection = "";
				$nb2 = count($this->keys);
				for($i=0;$i<$nb2;$i++)
				{
					if($i > 0)
					{
					$selection .= "&";
					}
					$selection .= $this->keys[$i]."=".str_replace(array('&'),':et',$row[$this->keys[$i]]);
				}
			$form .= "<tr";

			$colorKeys = array_keys($color);
				$nbColor = count($colorKeys);
				for($ic=0;$ic<$nbColor;$ic++)
				{
					if(isset($color[$colorKeys[$ic]][$row[$colorKeys[$ic]]]))
					{
					$form .= " bgcolor='".$color[$colorKeys[$ic]][$row[$colorKeys[$ic]]]."'";
					break;
					}
				}
			$form .= "><td></td>";
			$valider = true;
				for($j=0;$j<$nb;$j++)
				{
				//MGRR 2/7/2012: masque les attributs masqués
					//if(!isset($this->attributMasques[$keys[$j]]))
					//{
						if(isset($this->attributs[$keys[$j]]) && $this->attributs[$keys[$j]] != "")
						{
							if($keys[$j] == "VALID_ABS" && $row[$keys[$j]] == 1)
							{
							$valider = false;
							}
							if($this->attributs[$keys[$j]] == "DATE")
							{
							$formatdate = $this->convertDate($row[$keys[$j]]);
							$form .= "<td><a href='".$this->url."?filtrerapide&".$keys[$j]."=".str_replace(array('&'),':et',$row[$keys[$j]])."'><i class='icon-search'></i></a>&nbsp;".$formatdate."</td>";
							}
							elseif(!isset($variableadefinir))
							{
							$form .= "<td><a href='".$this->url."?filtrerapide&".$keys[$j]."=".str_replace(array('&'),':et',$row[$keys[$j]])."'><i class='icon-search'></i></a>&nbsp;".$row[$keys[$j]]."</td>";
							}
							else
							{
							$form .= "<td>".$row[$keys[$j]]."</td>";
							}
						}
						elseif(!isset($variableadefinir))
						{
						$form .= "<td><a href='".$this->url."?filtrerapide&".$keys[$j]."=".str_replace(array('&'),':et',$row[$keys[$j]])."'><i class='icon-search'></i></a>&nbsp;".$row[$keys[$j]]."</td>";
						}
						else
						{
						$form .= "<td>".$row[$keys[$j]]."</td>";
						}
					//}
					
				}

				$form .= "<td>";
				
					if(($valider) && $this->autorisations["MODIFIER"])
					{
						//$formalert = "<div id='4' style='background-color:#FFFFFF;position:absolute;right:0%;top:30%;z-index:10;border-style:solid;border-color:black;visibility:hidden;'>";
						//$formalert .= "<p align='center'>Vous n'avez pas de droit de modifier";
						//$formalert .= "<br><input type='button' value='OK' onclick=\"window.document.getElementById('4').style.visibility='hidden';\"></p></div>";
						//echo $formalert;
						//$form .= "<i class='icon-pencil'></i>&nbsp;<a onclick=\"window.document.getElementById('4').style.visibility='visible';\">Modifier</a>";
						$form .= "<i class='icon-pencil'></i>&nbsp;<a href='".$this->url."?selection&".$selection."'>Modifier</a>";
						
					}
					else
					{
						$form .= "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
					}
					if($this->tablename == "absences" && $valider && $this->autorisations["FILTRER"])
					{
					$form .= "&nbsp;<i class='icon-check'></i>&nbsp;<a href='".$this->url."?valider&".$selection."'>Valider</a>";
					}
					
					//JMS 21/12/2026 : besoin 4, une absence, même validée, peut être supprimée par son auteur
					if(($valider || $this->autorisations["FILTRER"] || $this->tablename == "absences") && $this->autorisations["SUPPRIMER"])
					{
					$form .= "&nbsp;<i class='icon-remove'></i>&nbsp;<a href='".$this->url."?suppression&".$selection."'>Supprimer</a>";
					}
					
					/*WSE 01/07/2020
					Ajout du bouton pour la réinitialisation du mot de passe des utilisateurs
					*/
					//Vérifie que l'utilisateur possède les droits nécessaires et qu'on se trouve bien sur la page des utilisateurs
					if($this->autorisations["MODIFIER"] && $this->nom=="utilisateur" )
					{
					
					$usr = substr($selection,4);
						//Permet de ne pas afficher le bouton pour l'utilisateur connecté
						if ($usr != $_SESSION["LOGIN"])
						{
						// Création du bouton
						$form .= "&nbsp;<i class='icon-lock'></i>&nbsp;<a href='".$this->url."?reinitmdp&".$selection."'>Réinit. mdp</a>";
						}
					}	
					// WSE Fin modification
					
					else
					{
					$form .= "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
					}
				$form .= "</td>";
				
				$form .= "</tr>";
			}
			$form .= "</table></div>";
			$form .= "<div style='position:absolute;width:50px;height:50px;z-index:100;right:0px;'></div>";
			$form .= "</form>";
			return $form;
		}
		else
		{
		return "";
		}
	}
	/*
	Génére la requête sql à partir de celle d'origine et des filtres ajoutées.
	*/
	function generateSql($queryName="")
	{
		$nb = count($this->requetes[$queryName]);
		$sql = "";
		for($i=0;$i<$nb;$i++)
		{
			if($i == 0)
			{
			$sql = $this->requetes[$queryName][$i];
			}
			elseif($i == 1)
			{
			$sql = "select * from (".$sql.") t where ";
			$sql .= $this->requetes[$queryName][$i];
			}
			else
			{
			$sql .= $this->requetes[$queryName][$i];
			}
			
		}
		
		return $sql;
	}
	/*
	Détermine si le navigateur de l'utilisateur est firefox
	*/
	function isFirefox()
	{
		if ( strpos( $_SERVER['HTTP_USER_AGENT'], 'Firefox' ) !== FALSE ) { return true; }
		elseif ( strpos( $_SERVER['HTTP_USER_AGENT'], 'Opera' ) !== FALSE ) { return false; }
		elseif ( strpos( $_SERVER['HTTP_USER_AGENT'], 'Safari' ) !== FALSE ) { return false; }
		elseif ( strpos($_SERVER['HTTP_USER_AGENT'], 'MSIE' ) !== FALSE ) { return false; }
		else { return false; }
	}
	/*
	Détermine si le navigateur de l'utilisateur est internet Explorer
	*/
	function isIE()
	{
		if ( strpos( $_SERVER['HTTP_USER_AGENT'], 'Firefox' ) !== FALSE ) { return false; }
		elseif ( strpos( $_SERVER['HTTP_USER_AGENT'], 'Opera' ) !== FALSE ) { return false; }
		elseif ( strpos( $_SERVER['HTTP_USER_AGENT'], 'Safari' ) !== FALSE ) { return false; }
		elseif ( strpos($_SERVER['HTTP_USER_AGENT'], 'MSIE' ) !== FALSE ) { return true; }
		else { return false; }
	}
	/*
	Détermine si l'utilisateur est connecté.
	*/
	function isLogged()
	{
	return isset($_SESSION["LOGIN"]);
	}
	/*
	Détermine si la chaine de caractère rentré est une date.
	*/
	function isDateValid($str = "")
	{
	  $stamp = strtotime($str);
	  if (!is_numeric($stamp))
		 return FALSE;
	 
	  //checkdate(month, day, year)
	  if ( checkdate(date('m', $stamp), date('d', $stamp), date('Y', $stamp)) )
	  {
		 return TRUE;
	  }
	  return FALSE;
	} 
	/*
	Permet d'identifier si un utilisateur est connecté. 
	Si l'utilisateur a cliqué sur logout, il détruit toutes les sessions locales.
	Si l'utilisateur a saisi le formulaire d'identification, il vérifie son identité.
	Sinon affiche un message d'erreur.
	*/
	function identifier()
	{
		
		if(isset($_SESSION["LOGIN"]))
		{
			if(isset($_GET["LOGOUT"]))
			{
			session_destroy();
			return false;
			//echo "<script>document.location.href='./index.php';</script>";
			}
			else
			{
			return true;
			}
		}
		elseif($this->verif() && isset($_POST["type"]) && $_POST["type"] == "identification")
		{
		$sql = "select ROLE from users where NOM = '".htmlspecialchars($_POST["LOGIN"])."' AND MDP = '".md5($_POST["MDP"])."'";
		$query = $this->dbh->query($sql);
		$count = 0;
			foreach( $query as $row)
			{
			$this->role = $row["ROLE"];
			$count++;
			}
			if($count > 0)
			{
			$_SESSION["ROLE"] = $this->role;
			$_SESSION["LOGIN"] = htmlspecialchars($_POST["LOGIN"]);
			$this->prolonger_calendrier();//JMS 18/12/2026
			//echo "<script>document.location.href='./index.php';</script>";
			return false;
			}
			else
			{
			echo "<script>alert('Login ou mot de passe incorrect');</script>";
			return true;
			}
		}
		elseif($this->url != "index.php")
		{
		//echo "<script>document.location.href='./index.php';</script>";
		return true;
		}
		else
		{
		return true;
		}
	}
	//27/03/2013 MGRR Permet de valider des absences 
	function valider()
	{
		if(isset($_GET["valider"]))
		{
			$keys = array_keys($this->attributs);
			$nb = count($keys);
			$sql = "update absences set absences.VALID_ABS = '1' where absences.NOM = '".$_GET['NOM']."' AND absences.DATE_ABS = '".$_GET['DATE_ABS']."'";

		$this->dbh->beginTransaction();
		$count = $this->dbh->exec($sql);
		$this->dbh->commit();
		}
	}
	/* 27/03/2013 MGRR
	Fonction qui permet la suppression d'une ligne du tableau de sélection en fonction des critères de sélection affichés dans le tableau
	Si la nom de la table est absences et que l'utilisateur n'a pas l'autorisation de filtrer il ne pourra que supprimer des absences non validées.
	*/
	function delete()
	{
		if(isset($_GET["suppression"]))
		{
		//$this->log("TU_delete_01".chr(9)."OK".chr(9)."Demande de suppression");
		}
		else
		{
		//$this->log("TU_delete_01".chr(9)."NOK".chr(9)."Demande de suppression");
		}
		if(isset($this->autorisations["SUPPRIMER"]))
		{
		//$this->log("TU_delete_02".chr(9)."OK".chr(9)."Autorisation de supprimer");
		}
		else
		{
		//$this->log("TU_delete_02".chr(9)."NOK".chr(9)."Autorisation de supprimer");
		}
		if(isset($_GET["suppression"]) && $this->autorisations["SUPPRIMER"])
		{
			$sql = "DELETE FROM ".$this->tablename." WHERE ";
			$keys = array_keys($_GET);
			$notfirst = false;
			foreach($keys as $key)
			{
				if($key != "suppression")
				{
					if($notfirst)
					{
					$sql .= " AND "; 
					}
					$notfirst = true;
				$sql .= $key." = '".str_replace(':et','&',htmlspecialchars($_GET[$key]))."'";
				}
			}
			if(!$this->autorisations["FILTRER"] && $this->tablename == "absences")
			{
				//$this->log("TU_delete_03".chr(9)."NOK".chr(9)."Autorisation de supprimer une absence validée");
				//JMS 21/12/2026 : besoin 4, l'auteur peut supprimer sa propre absence, même validée.
				//Sans le droit FILTRER, l'absence non validée d'un autre reste supprimable comme avant (faille connue,
				//laissée en l'état volontairement : voir tests/pages/DroitsTest.php) ; sa version validée, non.
				$sql .= " AND (VALID_ABS = '0' OR NOM = ".$this->dbh->quote($_SESSION["LOGIN"]).") ";
				//JMS fin modif
			}
			elseif($this->tablename == "absences")
			{
				//$this->log("TU_delete_03".chr(9)."OK".chr(9)."Autorisation de supprimer une absence validée");
			}
			if($this->tablename == "absences")
			{
			$sql .= " AND DATE_ABS >= CURDATE() ";
			}
			//$this->log("TU_delete_00".chr(9)."INFO".chr(9)."Requete Sql: ".$sql);
		$this->dbh->beginTransaction();
		$count = $this->dbh->exec($sql);
		if($count > 0)
		{
			//$this->log("TU_delete_04".chr(9)."OK".chr(9)."Requete valide");
		}
		else
		{
			//$this->log("TU_delete_04".chr(9)."NOK".chr(9)."Requete invalide");
		}
		$this->dbh->commit();
		}
		elseif(isset($_GET["suppression"]))
		{
		//WSE : modification de la position right:0% -> right:40%
		$form = "<div id='5' style='background-color:#FFFFFF;position:absolute;right:40%;top:30%;z-index:1000;border-style:solid;border-color:black;visibility:visible;'>";
		$form .= "<p align='center'>Vous n'avez pas de droit de supprimer";
		$form .= "<br><input type='button' value='OK' onclick=\"window.document.getElementById('5').style.visibility='hidden';\"></p></div>";
		echo $form;
		}
	}
	
	//WSE 10/07/2020 : traitement des données de la suppression multiple d'absences, création et exécution de la requête de suppression
	function deleteMultiAbs()
	{
		if (isset($_POST['typeSupMulti']) && $this->autorisations["SUPPRIMER"]) // Et ajouter une vérification de la cohérence des données.
		{
			
			$date1 = ($_POST["dateDebut_jour"]."-".$_POST["dateDebut_mois"]."-".$_POST["dateDebut_annee"]);
			$date2 = ($_POST["dateFin_jour"]."-".$_POST["dateFin_mois"]."-".$_POST["dateFin_annee"]);
			
			if($this->saisieCorrectePeriode($date1,$date2))
			{
				$date1 = ($_POST["dateDebut_annee"]."-".$_POST["dateDebut_mois"]."-".$_POST["dateDebut_jour"]);
				$date2 = ($_POST["dateFin_annee"]."-".$_POST["dateFin_mois"]."-".$_POST["dateFin_jour"]);		
				
				$sql = "DELETE FROM ".$this->tablename." WHERE nom = '".$_POST['NOM']."' AND date_abs >= '".$date1."' AND date_abs <= '".$date2."';";
				
				$this->dbh->beginTransaction();
				$count = $this->dbh->exec($sql);
				$this->dbh->commit();
				
				if ($count == true)
				{
				$form = "<div id='2' style='background-color:#FFFFFF;position:absolute;right:40%;top:40%;width:13cm;z-index:10;border-style:solid;border-color:black;visibility:visible;'>
				<p align='right'><input type='button' onclick=\"window.document.getElementById('2').style.visibility='hidden';\" value='X'>&nbsp;&nbsp;</p>
				<form class='form-horizontal' method='post' action='".$this->url."'>
				<legend>&nbsp;&nbsp;Récapitulatif</legend><input type='hidden' name='type' value='creation'>
				<h4>&nbsp;&nbsp;Vous avez supprimé les absences de ".$_POST['NOM']." du ".$date1." au ".$date2." 
				&nbsp;&nbsp;</div></div>";
				echo($form);
				}
				return $count;
			}
		}
	}

	/* JMS 18/12/2026 : suppression d'une TMA complète (tous ses logiciels et les données liées)
	GET ?suppression&TMA=... : demande de confirmation, ne supprime rien
	POST type=suppression_tma : suppression en une seule transaction
	*/
	function deleteTma()
	{
		$post = isset($_POST["type"]) && $_POST["type"] == "suppression_tma";
		if (!$post && !isset($_GET["suppression"])) {
			return;
		}
		if (!$this->isAutoriser("SUPPRIMER")) {
			$this->addPage($this->panneauTma("Vous n'avez pas le droit de supprimer."));
			return;
		}

		$tma = $post ? ($_POST["TMA"] ?? "") : str_replace(':et', '&', $_GET["TMA"] ?? "");
		if (!is_string($tma) || $tma === "") {
			$this->addPage($this->panneauTma("Aucune TMA indiquée."));
			return;
		}
		$nomTma = htmlspecialchars($tma, ENT_QUOTES, 'UTF-8', false);
		// Les tables liées d'abord, tma en dernier (clés étrangères)
		$tables = array("attributions", "responsables", "affectations", "fermetures", "tma");

		try {
			if (!$post) {
				$liste = "";
				$nbTma = 0;
				foreach ($tables as $table) {
					$req = $this->dbh->prepare("SELECT COUNT(*) FROM " . $table . " WHERE TMA = ?");
					$req->execute(array($tma));
					$nbTma = (int)$req->fetchColumn(); // la dernière table lue est tma
					$liste .= "<li>" . ($table == "tma" ? "logiciels" : $table) . " : " . $nbTma . "</li>";
					$liste .= "<input type='hidden' name='attendu[" . $table . "]' value='" . $nbTma . "'>";
				}

				if ($nbTma == 0) {
					$this->addPage($this->panneauTma("La TMA " . $nomTma . " n'existe pas."));
					return;
				}
				$form = "<form method='post' action='" . $this->url . "'>";
				$form .= "<input type='hidden' name='type' value='suppression_tma'>";
				$form .= "<input type='hidden' name='TMA' value='" . htmlspecialchars($tma, ENT_QUOTES, 'UTF-8') . "'>";
				$form .= "<p>Supprimer définitivement la TMA <b>" . $nomTma . "</b> et toutes ses données ?</p>";
				$form .= "<ul>" . $liste . "</ul>";
				$form .= "<label><input type='checkbox' name='export' value='1' checked> Exporter l'historique</label>";
				$form .= "<a class='btn' href='" . $this->url . "'>Annuler</a> ";
				$form .= "<input type='submit' class='btn btn-danger' value='Supprimer définitivement'></form>";
				$this->addPage($this->panneauTma($form, false));
				return;
			}

			unset($_SESSION["EXPORT_TMA"]);
			$this->dbh->beginTransaction();
			$csv = isset($_POST["export"]) ? $this->exportTma($tables, $tma) : "";
			$nb = 0;
			foreach ($tables as $table) {
				$req = $this->dbh->prepare("DELETE FROM " . $table . " WHERE TMA = ?");
				$req->execute(array($tma));
				$nb = $req->rowCount(); // la dernière table traitée est tma
				if ((string)$nb !== ($_POST["attendu"][$table] ?? "")) {
					throw new UnexpectedValueException("nombre de lignes différent pour " . $table);
				}
			}
			if ($nb == 0) {
				$this->dbh->rollBack();
				$this->addPage($this->panneauTma("La TMA " . $nomTma . " n'existe pas."));
				return;
			}
			$this->dbh->commit();

			$message = "La TMA " . $nomTma . " a été supprimée.";
			if ($csv != "") {
				$_SESSION["EXPORT_TMA"] = $csv;
				$message .= "<br><a href='" . $this->url . "?export_tma'>Télécharger l'historique</a>";
			}
			$this->addPage($this->panneauTma($message));
		} catch (Exception $e) {
			if ($this->dbh->inTransaction()) {
				$this->dbh->rollBack();
			}
			error_log("deleteTma : " . $e->getMessage());
			if ($e instanceof UnexpectedValueException) {
				$this->addPage($this->panneauTma("Les données de la TMA " . $nomTma . " ont changé depuis la confirmation. Rien n'a été supprimé, veuillez recommencer."));
			} else {
				$this->addPage($this->panneauTma("Erreur : la TMA " . $nomTma . " n'a pas été supprimée. Aucune donnée n'a été modifiée."));
			}
		}
	}

	// Historique de la TMA en CSV : la première colonne donne la table d'origine
	function exportTma($tables, $tma)
	{
		$f = fopen("php://temp", "w+");
		fwrite($f, "\xEF\xBB\xBF");
		foreach ($tables as $table) {
			$req = $this->dbh->prepare("SELECT * FROM " . $table . " WHERE TMA = ?");
			$req->execute(array($tma));
			$premiere = true;
			foreach ($req->fetchAll(PDO::FETCH_ASSOC) as $row) {
				if ($premiere) {
					fputcsv($f, array_merge(array("TABLE"), array_keys($row)), ";", '"', "");
					$premiere = false;
				}
				fputcsv($f, array_merge(array($table), array_values($row)), ";", '"', "");
			}
		}
		rewind($f);
		$csv = stream_get_contents($f);
		fclose($f);
		return $csv;
	}

	// GET ?export_tma : envoie le CSV gardé en session
	function telechargerExportTma()
	{
		if (isset($_GET["export_tma"]) && $this->isAutoriser("SUPPRIMER") && isset($_SESSION["EXPORT_TMA"])) {
			while (ob_get_level() > 0) {
				ob_end_clean();
			}
			header("Content-Type: text/csv; charset=UTF-8");
			header("Content-Disposition: attachment; filename=\"historique_tma_" . date("Y-m-d") . ".csv\"");
			echo $_SESSION["EXPORT_TMA"];
			exit;
		}
	}

	function panneauTma($contenu, $ok = true)
	{
		$form = "<div style='background-color:#FFFFFF;position:absolute;left:30%;top:20%;width:13cm;padding:10px;z-index:1000;border:solid black;'>" . $contenu;
		if ($ok) {
			$form .= "<p align='center'><a class='btn' href='" . $this->url . "'>OK</a></p>";
		}
		return $form . "</div>";
	}
	//JMS fin modif

	/*WSE 07/07/2020 : fonction de calcul du nombre de jours entre deux dates 
	param : String dateDébut, String dateFin
	return : int nbJour 
	*/
	function dateDiffJours($date1,$date2)
	{
		$diff = strtotime($date2) - strtotime($date1);
		return abs(round($diff / 86400));
	}
	
	/* WSE 07/07/2020 : fonction de vérification de la cohérence entre deux dates
	param : String dateDebut, String dateFin
	return : true
	*/
	function saisieCorrectePeriode($date1, $date2)
	{
		$dateDeb = strtotime($date1);
		$dateFin = strtotime($date2);
		
		$erreurs="<script>alert('";
		$ok=true;

		//La date de début ne peut être inférieure à la date de fin
		if ($dateDeb > $dateFin)
		{
			echo "<script type='text/javascript' language='javascript'>alert('La date de début doit être inférieure ou égale à la date de fin. Veuillez corriger votre saisie. ')</script>";
			return(false);
		}
		else
		{
			//La période ne peut être supérieure à un an
			$unAnApres = date('d-m-Y', strtotime('+1 year',strtotime($date1)));
			$date = strtotime($unAnApres);
			if ($dateFin > $date)
			{
				echo "<script type='text/javascript' language='javascript'>alert('La durée ne peut dépasser un an. Veuillez corriger votre saisie. ')</script>";
				return(false);
			}
	
			//La date de début ne peut être inférieure à la dernière date du calendrier
			if ($this->nom=="calendrier d'astreinte")
			{
				$sql = "SELECT MAX(jour) FROM calendrier";
				foreach  ($this->dbh->query($sql) as $row)
				{
					$derniereDateCalendrier = date("d-m-Y", strtotime($row['MAX(jour)']));				
				}
				$derniere = strtotime($derniereDateCalendrier);
				if ($dateDeb <= $derniere)
				{
					echo "<script type='text/javascript' language='javascript'>alert('La date de début doit être supérieure au ".$derniereDateCalendrier.". Veuillez corriger votre saisie.  ')</script>";
					return(false);
				}
			}
			
			//JMS 21/12/2026 : besoin 4, une période qui contient des jours déjà pris n'est plus refusée ici.
			//insertMultiAbs() liste ces jours et demande quoi faire (joursDejaPris(), form_confirmationChevauchement()).
			//JMS fin modif

			//les dates ne peuvent pas dépasser la date du jour + 1 an.
			$unAnApres = date("d-m-Y",strtotime("+1 year"));
			$jour = date('Y-m-d',strtotime("+1 year"));
			$fin = $date2;
			$jour = new DateTime($jour);
			$jour = $jour->format('Ymd');
			$fin = new DateTime($fin);
			$fin = $fin->format('Ymd');
			
			if ($fin > $jour)
			{
				echo "<script type='text/javascript' language='javascript'>alert('Les dates doivent être inférieure au ".$unAnApres.". Veuillez corriger votre saisie. ')</script>";
				return(false);
			}
			
			//la date de début ne peut pas être inférieure à la date du jour.
			$jour = date('Y-m-d');
			$deb = $date1;
			$jour = new DateTime($jour);
			$jour = $jour->format('Ymd');
			$deb = new DateTime($deb);
			$deb = $deb->format('Ymd');
			if ($deb < $jour)
			{
				echo "<script type='text/javascript' language='javascript'>alert('La date de début doit être supérieure ou égale à aujourd\'hui. Veuillez corriger votre saisie. ')</script>";
				return(false);
			}
			
			//S'il s'agit de la saisie d'absence, on vérifie qu'au moins une demi-journée a été sélectionnée
			if ($this->nom=="absence" and isset($_POST['MATIN']) && isset ($_POST['APRES_MIDI']))
			{
				if ($_POST['MATIN'] == 0 && $_POST['APRES_MIDI'] == 0)
				{
					echo "<script type='text/javascript' language='javascript'>alert('Sélectionner au moins une demi-journée. ')</script>";	
					return(false);
				}
			}
			
		}
		
		if($ok == false)
		{
			return(false);
		}	
		return(true);
	}
	
	//WSE 08/07/2020 : vérifie si le jour doit être ajouté aux absences en fonction de la saisie de l'utilisateur.
	function jourAbs($j)
	{
		if(strcmp($j,"Lu") == 0 && isset($_POST["lun"]))
		{
			return(true);
		}
		elseif(strcmp($j,"Ma") == 0 && isset($_POST["mar"]))
		{
			return(true);
		}
		elseif(strcmp($j,"Me") == 0 && isset($_POST["mer"]))
		{
			return(true);
		}
		elseif(strcmp($j,"Je") == 0 && isset($_POST["jeu"]))
		{
			return(true);
		}
		elseif(strcmp($j,"Ve") == 0 && isset($_POST["ven"]))
		{
			return(true);
		}
		else
		{
			return(false);
		}
	}
	
	/* WSE 08/07/2020 : Cette fonction crée une liste des jours d'absence sélectionnés par l'utilisateur lors de la création d'absence.
	*/
	function listeSelectJours()
	{
		$list = array();
		if(isset($_POST["lun"]))
		{
			$list[]="Lundi";
		}
		if(isset($_POST["mar"]))
		{
			$list[]="Mardi";
		}
		if(isset($_POST["mer"]))
		{
			$list[]="Mercredi";
		}
		if(isset($_POST["jeu"]))
		{
			$list[]="Jeudi";
		}
		if(isset($_POST["ven"]))
		{
			$list[]="Vendredi";
		}
		return($list);		
	}
	
	/*
	WSE 06/07/2020 : permet l'insertion multiple des jours dans le calendrier.
	Exécute toutes les vérifications nécessaires sur la saisie, génère la requête sql d'insertion, exécute la requête et affiche un message de confirmation
	*/
	function insertMultiCal()
	{
		//WSE 06/07/2020 : cette boucle permet l'insertion multiple des jours dans le calendrier
		if(isset($_POST["dateDebut"]) && isset($_POST["dateFin"]))
		{
			$date1 = ($_POST["dateDebut_jour"]."-".$_POST["dateDebut_mois"]."-".$_POST["dateDebut_annee"]);
			$date2 = ($_POST["dateFin_jour"]."-".$_POST["dateFin_mois"]."-".$_POST["dateFin_annee"]);
			
			if($this->nom=="calendrier d'astreinte")
			{	
				if($this->saisieCorrectePeriode($date1,$date2))
				{
				//Permet d'obtenir le nb de jours entre la première et la seconde date
				$nb = $this->dateDiffJours($date1,$date2);
				$date= strtotime($date1);

				$sql="INSERT INTO calendrier VALUES ";
				
				//JMS 18/12/2026 : les jours fériés nationaux sont marqués (FERIE = 1)
				for($i=0;$i<$nb;$i++)
				{
					$dateCur = date('Y-m-d', strtotime('+'.$i.' day', $date));	
					$sql.= "('".$dateCur."', ".$this->est_ferie($dateCur)."), \n";	
				}

				$dateCur = date('Y-m-d', strtotime('+'.$nb.' day', $date));
				$sql.= "('".$dateCur."', ".$this->est_ferie($dateCur)."); \n";
				//JMS fin modif
				
				
				$this->dbh->beginTransaction();
				$count = $this->dbh->exec($sql);
				$this->dbh->commit();
				
					if ($count == true)
					{
						$form = "<div id='2' style='background-color:#FFFFFF;position:absolute;right:40%;top:30%;z-index:10;border-style:solid;border-color:black;visibility:visible;'>
						<p align='right'><input type='button' onclick=\"window.document.getElementById('2').style.visibility='hidden';\" value='X'>&nbsp;&nbsp;</p>
						<form class='form-horizontal' method='post' action='".$this->url."'>
						<legend>&nbsp;&nbsp;Récapitulatif</legend><input type='hidden' name='type' value='creation'>
						<h4>&nbsp;&nbsp;Les dates du ".$date1." au ".$date2." ont bien été ajoutées au calendrier.						
						.&nbsp;&nbsp;<br/>
						</div></div>";
						echo($form);
					}
				
				return $count;				
				}
			}
		}
	}
	
	/*JMS 21/12/2026 : besoin 4, vrai si $nom est responsable d'au moins une TMA (table responsables)*/
	function estResponsable($nom)
	{
		$requete = $this->dbh->prepare("SELECT 1 FROM responsables WHERE NOM = ? LIMIT 1");
		$requete->execute(array($nom));
		return $requete->fetchColumn() !== false;
	}

	/*JMS 21/12/2026 : besoin 4, vrai quand la personne a choisi « Annuler » dans l'écran des jours déjà pris*/
	function saisieAnnulee()
	{
		return $this->nom == "absence" && isset($_POST["choixChevauchement"]) && $_POST["choixChevauchement"] === "annuler";
	}

	/*JMS 21/12/2026 : besoin 4, jours (AAAA-MM-JJ) qu'une saisie d'absence enregistrerait :
	du $date1 au $date2 (JJ-MM-AAAA) inclus, sans le samedi ni le dimanche, et seulement les jours de la semaine cochés.*/
	function joursASaisir($date1, $date2)
	{
		$jours = array();
		for ($jour = strtotime($date1); $jour <= strtotime($date2); $jour = strtotime('+1 day', $jour))
		{
			$abrege = substr($this->convertDate(date('Y-m-d', $jour)), 0, 2);
			if ($abrege !== "Sa" && $abrege !== "Di" && $this->jourAbs($abrege))
			{
				$jours[] = date('Y-m-d', $jour);
			}
		}
		return $jours;
	}

	/*JMS 21/12/2026 : besoin 4, absences déjà enregistrées pour $nom parmi les $jours (AAAA-MM-JJ).
	Renvoie une ligne par jour pris : DATE_ABS, TYPE_ABS, VALID_ABS ("0" ou "1"), triées par date.*/
	function joursDejaPris($nom, $jours)
	{
		if (!$jours)
		{
			return array();
		}
		$marques = implode(",", array_fill(0, count($jours), "?"));
		$requete = $this->dbh->prepare("SELECT DATE_ABS, TYPE_ABS, VALID_ABS FROM absences WHERE NOM = ? AND DATE_ABS IN (".$marques.") ORDER BY DATE_ABS");
		$requete->execute(array_merge(array($nom), $jours));
		$pris = array();
		foreach ($requete->fetchAll(PDO::FETCH_ASSOC) as $ligne)
		{
			$ligne["VALID_ABS"] = (string)$ligne["VALID_ABS"];
			$pris[] = $ligne;
		}
		return $pris;
	}

	/*JMS 21/12/2026 : besoin 4, écran qui demande quoi faire des jours déjà pris d'une saisie d'absence.
	Fonctionne sans JavaScript : chaque bouton renvoie toute la saisie (champs cachés) avec le choix fait
	dans choixChevauchement : "ecraser", "completer" ou "annuler". Les jours validés sont signalés comme gardés.*/
	function form_confirmationChevauchement($dejaPris)
	{
		$form = "<div class='confirmation-chevauchement' style='background-color:#FFFFFF;position:absolute;right:35%;top:20%;z-index:10;border-style:solid;border-color:black;padding:0 15px 15px 15px;'>
		<form class='form-horizontal' method='post' action='".$this->url."'>
		<legend>Des jours de cette période sont déjà pris</legend><ul>";
		foreach ($dejaPris as $jour)
		{
			$etat = $jour["VALID_ABS"] === "1" ? "validée, sera gardée telle quelle" : "non validée";
			$form .= "<li>".date('d-m-Y', strtotime($jour["DATE_ABS"]))." : ".htmlspecialchars($jour["TYPE_ABS"])." (".$etat.")</li>";
		}
		$form .= "</ul>";
		foreach ($_POST as $champ => $valeur)
		{
			if ($champ !== "choixChevauchement" && is_string($valeur))
			{
				$form .= "<input type='hidden' name='".htmlspecialchars($champ, ENT_QUOTES)."' value='".htmlspecialchars($valeur, ENT_QUOTES)."'>";
			}
		}
		$form .= "<button class='btn btn-primary' type='submit' name='choixChevauchement' value='ecraser'>Écraser les jours non validés</button>
		<button class='btn' type='submit' name='choixChevauchement' value='completer'>Compléter les jours libres seulement</button>
		<button class='btn' type='submit' name='choixChevauchement' value='annuler'>Annuler</button>
		</form></div>";
		return $form;
	}

	/*WSE 08/07/2020 : cette fonction permet l'insertion multiple des absences, 
	elle vérifie que les données en entrées sont correctes, génère la requête d'insertion et l'exécute
	*/
	function insertMultiAbs()
	{
		if (isset($_POST["dateDebut"]) && isset($_POST["dateFin"]) && isset($_POST["TYPE_ABS"]) && isset($_POST["NOM"]) && isset($_POST["MATIN"]) && isset($_POST["APRES_MIDI"]) && isset($_POST["COMMENTAIRE"]))
		{	
			$date1 = ($_POST["dateDebut_jour"]."-".$_POST["dateDebut_mois"]."-".$_POST["dateDebut_annee"]);
			$date2 = ($_POST["dateFin_jour"]."-".$_POST["dateFin_mois"]."-".$_POST["dateFin_annee"]);

			//JMS 21/12/2026 : besoin 4, « Annuler » : rien n'est enregistré (form_creation() rouvre le formulaire rempli)
			if ($this->saisieAnnulee())
			{
				return 0;
			}
			//JMS fin modif

			if($this->saisieCorrectePeriode($date1,$date2))
			{
				//JMS 21/12/2026 : besoin 4, si des jours de la période ont déjà une absence non validée,
				//on demande d'abord à la personne si elle veut les écraser, compléter les jours libres ou annuler.
				$dejaPris = $this->joursDejaPris($_POST["NOM"], $this->joursASaisir($date1, $date2));
				if (!isset($_POST["choixChevauchement"]) && in_array("0", array_column($dejaPris, "VALID_ABS"), true))
				{
					echo $this->form_confirmationChevauchement($dejaPris);
					return 0;
				}
				//JMS fin modif

				//JMS 21/12/2026 : besoin 4, enregistrement en une seule transaction, avec des requêtes préparées.
				//Les jours validés sont toujours gardés. Les jours non validés ne sont remplacés que si la personne a choisi « Écraser ».
				$ecraser = isset($_POST["choixChevauchement"]) && $_POST["choixChevauchement"] === "ecraser";
				$aGarder = array();
				$aEcraser = array();
				foreach ($dejaPris as $jour)
				{
					if ($ecraser && $jour["VALID_ABS"] === "0")
					{
						$aEcraser[] = $jour["DATE_ABS"];
					}
					else
					{
						$aGarder[] = $jour["DATE_ABS"];
					}
				}

				//Tout ou rien : si une requête échoue, la transaction est annulée et rien n'est modifié
				$this->dbh->beginTransaction();
				try
				{
					$suppression = $this->dbh->prepare("DELETE FROM absences WHERE NOM = ? AND DATE_ABS = ? AND VALID_ABS = 0");
					foreach ($aEcraser as $dateAbs)
					{
						$suppression->execute(array($_POST["NOM"], $dateAbs));
					}
					//Validation automatique : seulement les jours écrasés, et seulement quand l'administrateur saisit
					//(droit TOUS de la page : agir sur les absences de tout le monde) ou qu'un responsable saisit ses propres absences.
					//Les jours libres passent toujours en validation.
					$valideAuto = $this->isAutoriser("TOUS") || ($this->estResponsable($_SESSION["LOGIN"]) && $_POST["NOM"] === $_SESSION["LOGIN"]);
					$insertion = $this->dbh->prepare("INSERT INTO absences(NOM, DATE_ABS, TYPE_ABS, VALID_ABS, MATIN, APRES_MIDI, SAISI_PAR, COMMENTAIRE) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
					$count = 0;
					//Détail du récapitulatif, un texte par jour (clé AAAA-MM-JJ)
					$detail = array();
					foreach (array_diff($this->joursASaisir($date1, $date2), $aGarder) as $dateAbs)
					{
						$remplace = in_array($dateAbs, $aEcraser, true);
						$valide = ($valideAuto && $remplace) ? 1 : 0;
						$insertion->execute(array($_POST["NOM"], $dateAbs, $_POST["TYPE_ABS"], $valide, $_POST["MATIN"], $_POST["APRES_MIDI"], $_SESSION["LOGIN"], $_POST["COMMENTAIRE"]));
						$count += $insertion->rowCount();
						$detail[$dateAbs] = ($remplace ? "remplacé" : "ajouté").", ".($valide ? "validé automatiquement" : "en validation");
					}
					$this->dbh->commit();
				}
				catch (PDOException $erreur)
				{
					$this->dbh->rollBack();
					echo "<div class='alert alert-error' style='position:absolute;right:40%;top:30%;z-index:10;'>L'enregistrement a échoué, rien n'a été modifié.</div>";
					return 0;
				}
				foreach ($dejaPris as $jour)
				{
					if (in_array($jour["DATE_ABS"], $aGarder, true))
					{
						$detail[$jour["DATE_ABS"]] = "gardé tel quel (".$jour["TYPE_ABS"].", ".($jour["VALID_ABS"] === "1" ? "validée" : "non validée").")";
					}
				}
				ksort($detail);

				//Choix « Compléter » alors que tous les jours de la période sont déjà pris : rien à ajouter
				if ($count == 0)
				{
					echo "<div class='alert alert-info' style='position:absolute;right:40%;top:30%;z-index:10;'>Aucun jour libre dans cette période, rien n'a été ajouté.</div>";
					return 0;
				}
				//JMS fin modif

				//Formulaire récapitulatif
				if ($count == true)
				{
					$form = "<div id='2' style='background-color:#FFFFFF;position:absolute;right:40%;top:30%;z-index:10;border-style:solid;border-color:black;visibility:visible;'>
					<p align='right'><input type='button' onclick=\"window.document.getElementById('2').style.visibility='hidden';\" value='X'>&nbsp;&nbsp;</p>
					<form class='form-horizontal' method='post' action='".$this->url."'>
					<legend>&nbsp;&nbsp;Récapitulatif</legend><input type='hidden' name='type' value='creation'>
					<h4>&nbsp;&nbsp;Vous avez ajouté une période d'absence du ".$date1." au ".$date2." ";
					
					$listeJours = $this->listeSelectJours();
					$jours="le ";

					foreach($listeJours as $jour)
					{
						$jours.= $jour." ";
					}

					if (strcmp($jours,"le Lundi Mardi Mercredi Jeudi Vendredi ") == 0)
					{
						$jours = "tous les jours ";
					}
					
					$form.="".$jours." ";
					
					if ($_POST['MATIN'] == 1)
					{
						if ($_POST['APRES_MIDI'] == 1)
						{
							$form.= "le matin et l'après-midi";
						}
						else 
						{
							$form.= "le matin";
						}
					}
					else
					{
						$form.= "l'après-midi";
					}
					
					//JMS 21/12/2026 : besoin 4, détail jour par jour : ajouté, remplacé ou gardé, avec l'état de validation
					$form.=".&nbsp;&nbsp;</h4><ul class='recapitulatif-jours'>";
					foreach ($detail as $dateAbs => $texte)
					{
						$form.= "<li>".date('d-m-Y', strtotime($dateAbs))." : ".htmlspecialchars($texte)."</li>";
					}
					$form.="</ul></div></div>";
					//JMS fin modif
					
					
					echo($form);
				}
				return $count;
			}
		}
	}
	
	/*
	Vérifie si des valeurs doivent être insérées en base de donnée.
	Si oui, génère la requête sql nécessaire et l'exécute.
	*/
	function insert()
	{		
		if($this->verif() && $_POST["type"] == "creation")
		{
			$keys = array_keys($this->attributs);
			$nb = count($keys);
			$sql = "insert into ".$this->tablename."(";
			for($i=0;$i<$nb;$i++)
			{
				if($i > 0)
				{
					$sql .= ",";
				}
				$sql .= $keys[$i];
			}
			$sql .= ") values (";
			for($i=0;$i<$nb;$i++)
			{
				if($i > 0)
				{
					$sql .= ",";
				}
				switch($this->attributs[$keys[$i]])
				{
				case "MD5":
				$sql .= "'".md5($_POST[$keys[$i]])."'";
				break;
				
				case "DATE":
				$jour = $_POST[$keys[$i]."_jour"];
				$mois = $_POST[$keys[$i]."_mois"];
				$annee = $_POST[$keys[$i]."_annee"];
				$sql .= "'".$annee."-".$mois."-".$jour."'";
				break;
				default:
					if($this->tablename == "absences" && $keys[$i] == "VALID_ABS" && !$this->autorisations["FILTRER"])
					{
					$sql .= "'0'";
					}
					else
					{
					$sql .= "'".htmlspecialchars($_POST[$keys[$i]])."'";
					}
				}
			}
		$sql .= ")";
		$fautes=array('AND AND',', ,');
		$cor=array('AND',',');
		$sql_cor=str_replace($fautes,$cor,$sql);
		$this->dbh->beginTransaction();
		$count = $this->dbh->exec($sql_cor);
		$this->dbh->commit();
		return $count;
		}
	}
	
	/*
	Ajoute un scrollbar dans le formulaire.
	*/
	function scrollBar($form)
	{
	return "<div style='overflow:auto;max-height:100%;min-width:100%'>".$form."</div>";
	}
	
	/*
	Vérifie que l'utilisateur qui a saisi le formulaire, a saisi tous les champs du formulaire.
	Sinon affiche un message d'erreur.
	*/
	function verif()
	{
		$keys = array_keys($this->attributs);
		$nb = count($keys);
		$b = true;
		for($i=0;$i<$nb;$i++)
		{
			if(!isset($_POST[$keys[$i]]))
			{
			$b = false;
			break;
			}
		}
	return $b;
	}
		
	/* WSE 02/07/2020 : fonction de vérification des règles de sécurité pour un mot de passe
	Vérifie que le mot de passe ne contient pas d'espace.
	*/
		
	function isCorrect($mdp)
	{
		$nb = strlen($mdp);
		if ($nb == 0)
		{
			return(false);
		}
		else
		{	
			for ($i = 0 ; $i <= $nb-1; $i ++)
			{
				if($mdp[$i] == ' ')
				{
					return(false);
				}
			}
		return(true);
		}	
	}
		
	/*
	Vérifie si des valeurs doivent être modifié en base de donnée.
	Si oui, génère la requête sql nécessaire et l'exécute.
	MGRR 22/10/2013: Supprime le droit de modifier une absence validée
	*/
	function update()
	{
		if($this->verif() && $_POST["type"] == "modification")
		{
			$keys = array_keys($this->attributs);
			$nb = count($keys);
			$sql = "update ".$this->tablename." set ";
			for($i=0;$i<$nb;$i++)
			{
				switch($this->attributs[$keys[$i]])
				{
					case "MD5":
					break;
					default:
					if($i > 0)
					{
						$sql .= ", ";
					}
					
					if((isset($_POST[$keys[$i]]) && $_POST[$keys[$i]] == ""))
					{
						if(isset($_POST[$keys[$i]."_jour"]))
						{
						$jour = $_POST[$keys[$i]."_jour"];
						$mois = $_POST[$keys[$i]."_mois"];
						$annee = $_POST[$keys[$i]."_annee"];
						$sql .= $keys[$i] . " = '" .$annee."-".$mois."-".$jour."'";
						}
					}
					elseif(isset($_POST[$keys[$i]]))
					{
						$sql .= $keys[$i] . " = '" . htmlspecialchars($_POST[$keys[$i]])."'";
					}
					if($keys[$i]=='COMMENTAIRE' && $_POST[$keys[$i]]==null){
						$sql.=', commentaire = "" ';
					}
				}
			}
			$selection = "";
			$nb2 = count($this->keys);
			$sql .= " WHERE ";
			for($i=0;$i<$nb2;$i++)
			{
				if($i > 0)
				{
				$sql .= " AND ";
				}
				
				if(isset($_POST[$this->keys[$i]]) && $_POST[$this->keys[$i]] == "")
				{
				
					if(isset($_POST[$this->keys[$i]."_old"]))
					{
					$jour = $_POST[$this->keys[$i]."_jour"];
					$mois = $_POST[$this->keys[$i]."_mois"];
					$annee = $_POST[$this->keys[$i]."_annee"];
					$sql .= $this->keys[$i] . " = '" .$_POST[$this->keys[$i]."_old"]."'";
					}
				}
				elseif($this->isKey($this->keys[$i]))
				{
					$sql .= $this->keys[$i]." = '".$_POST[$this->keys[$i].'_key']."' ";
				}
				else
				{
				$sql .= $this->keys[$i]." = '".$_POST[$this->keys[$i]]."' ";
				}
				if($this->tablename == "absences")
				{
					$sql .= " AND absences.VALID_ABS not in ('1')";
				}
				
			}
			
			$erreurs=array(", ,","AND  AND");
			$corrections=array(" , "," AND ");
			$sqlCorrect=str_replace($erreurs,$corrections,$sql);

			$this->dbh->beginTransaction();
			$count = $this->dbh->exec($sqlCorrect);
			$this->dbh->commit();
		}
	}

	/* WSE
	Permet de générer et d'exécuter la requête sql pour la réinitialisation de mot de passe  
	*/
	function reinit_mdp()
	{
		if(isset($_POST["NvMdp1"]) && isset($_POST["NvMdp2"]))
		{
			$mdp1 = md5($_POST["NvMdp1"]);
			$mdp2 = md5($_POST["NvMdp2"]);
			
			$usr = $_POST["NOM"];
			
			if ($mdp1 == $mdp2)
			{
				if ($this->isCorrect($_POST["NvMdp1"]))
				{
				$sql = "UPDATE users SET  mdp = '".$mdp1."' WHERE nom = '".$usr."' ";
				$this->dbh->beginTransaction();
				$count = $this->dbh->exec($sql);
				$this->dbh->commit();
				
				//Confirmation
				$form = "<div id='2' style='background-color:#FFFFFF;position:absolute;right:40%;top:30%;z-index:10;border-style:solid;border-color:black;visibility:visible;'>
				<p align='right'><input type='button' onclick=\"window.document.getElementById('2').style.visibility='hidden';\" value='X'>&nbsp;&nbsp;</p>
				<form class='form-horizontal' method='post' action='".$this->url."'>
				<legend>&nbsp;&nbsp;Confirmation</legend><input type='hidden' name='type' value='creation'>
				<h4>&nbsp;&nbsp;Le mot de passe de ".$usr." a bien été modifié. ";
				$form.="&nbsp;&nbsp;<br/></div></div>";
				
				echo($form);
				}
				
				else
				{
					echo "<script>alert('Le mot de passe entré ne respecte pas les règles de sécurité.');</script>";
				}
			}
			else 
			{
				echo "<script>alert('Les deux mots de passe doivent être identiques');</script>";
			}
			
		}
	}

	/*
	Affiche le contenu html généré en fonction des paramètres sélectionnés précédemment dans l'objet.
	MGRR 10/10/2013 v1.3.1 Suppression décalage page accueil.
	*/
	function show()
	{
		//menu
		$contenu = "<!DOCTYPE html>
				<html>
				<head>
					<title></title>
				</head>
				<body>";
		if($this->isIE())
		{
			//WSE 30/12/2020 modif
			//$contenu .= "<!DOCTYPE html>";
			$contenu .= "
			<!DOCTYPE html>
				<html>
				<head>
					<title></title>
				</head>
				<body>";
		}
		//JMS 18/12/2026 : jquery.doubleScroll.js retiré (fichier absent, erreur 404) ; version ajoutée au css pour éviter l'ancien fichier en cache
		$contenu .= "<link rel='stylesheet' href='".$this->urlVersion("./css/bootstrap.css")."' rel='stylesheet' >
		<link rel='stylesheet' href='./css/bootstrap-responsive.css' rel='stylesheet' >
		<link rel='stylesheet' type='text/css' href='./assets/css/ng_all.css'>
		";
		$contenu .= $this->addMenu();
		
			if($this->BlocGauche)
			{
			$contenu .= "<div class='row'>";
			//partie gauche
			$contenu .= "<div id='gauche' class='span1' style='width:60%;height:85%'>";
			$contenu .= $this->gauche;
			$contenu .= "</div>";
			$contenu .= "</div>";
			}
			if($this->BlocDroite)
			{
			$contenu .= "<div class='row'>";
			//partie droite
			$contenu .= "<div id='droite' class='span1' style='width:35%;height:85%;overflow:auto;'>";
			$contenu .= $this->droite;
			$contenu .= "</div>";
			$contenu .= "</div>";
			}
			if($this->BlocPage)
			{
			$contenu .= "<div class='row'>";
			//partie Page style='margin-left:4%;width:95%;height:85%;'
			$contenu .= "<div id='page' class='span'>";
			$contenu .= $this->page;
			$contenu .= "</div>";
			$contenu .= "</div>";
			}
			if($this->BlocDiv)
			{
			$contenu .= "<div class='row'>";
				$nbDiv = count($this->tableDiv);
				for($i=0;$i<$nbDiv;$i++)
				{
					$contenu .= $this->tableDiv[$i];
				}
			$contenu .= "</div>";
			}
		//JMS 18/12/2026 : calendrier de saisie, seulement sur les pages qui ont un champ date
		if(strpos($contenu,"class='cal-champ'") !== false)
		{
			$contenu .= "<script>window.planastreFeries = ".json_encode($this->jours_feries()).";</script>
			<script src='".$this->urlVersion("./js/calendrier.js")."'></script>";
		}
		//JMS fin modif
		echo $contenu;
	}
//MGRR 03/04/2013: Fonction de log
/*
	function create_logfile($filename = "")
	{
		$login = "";
		if(isset($_SESSION["LOGIN"]))
		{
		$login = $_SESSION["LOGIN"];
		}
		if($filename == "")
		{
			$filename = "LOG_PLANASTRE_".$login."_".date("Y-m-d_H-i-s").".txt";
		}
		$this->logfile = fopen("./log/".$filename,"w");
	}
	function log($ligne = "")
	{
		
		if (fwrite($this->logfile, "") !== FALSE) 
		{
		fwrite($this->logfile,date("Y-m-d H:i:s").chr(9).$ligne."\n");
		}
	}
	
	function close_logfile()
	{
		fclose($this->logfile);
	}
	*/
	function msgBox($message = "")
	{
	return "<script>alert('".$message."');</script>";
	}
}
?>
