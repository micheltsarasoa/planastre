<?php
class DateTimeFr extends DateTime {
    public function format(string $format): string {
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
?>