<?php session_start();
/* Connexion à une base ODBC avec l'invocation de pilote */
function PDOconnect()
{
	$dsn = 'mysql:dbname=planastre;host=127.0.0.1;charset=utf8';
	$user = 'root';
	$password = 'C5VRQ7QRuTS38S33';

	try {
		$dbh = new PDO($dsn, $user, $password);
		return $dbh;
	} catch (PDOException $e) {
		echo 'Connexion échouée : ' . $e->getMessage();
	}
}
function fieldType($sql)
{
mysql_connect("localhost", "root", "");
mysql_select_db("planastre");
$result = mysql_query($sql);
$type  = mysql_field_type($result, $i);
mysql_free_result($result);
mysql_close();
return $type;
}
class DateTimeFr extends DateTime {
    public function format($format) {
        $english = array('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday',
		'January','February','March','April','May','June','July','August','September','October','November','December');
        $french = array('Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche',
		'Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre');
        return str_replace($english, $french, parent::format($format));
    }
	public function formatCourt($format)
	{
		$english = array('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday',
		'January','February','March','April','May','June','July','August','September','October','November','December');
        $french = array('Lu', 'Ma', 'Me', 'Je', 'Ve', 'Sa', 'Di',
		'Jan','Fév','Mar','Avr','Mai','Jun','Jul','Aou','Sep','Oct','Nov','Déc');
        return str_replace($english, $french, parent::format($format));
	}
}
function isDateValid($str)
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

?>