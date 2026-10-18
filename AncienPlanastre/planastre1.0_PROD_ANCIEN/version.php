<?php session_start();
include_once("./objet.class.php");

$version = new objet("version","version.php");

$version->addDiv("<font size=3>Planastre v1.3.1 Copyright SPC CONSULTANTS 2012</font>",100,100,10,10);
$version->show();
?>