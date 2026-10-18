<?php session_start(); 
include_once("./objet.class.php");

$objet = new objet("ChangeMdp","mdp.php");

$objet->identifier();

$objet->addPage($objet->form_modification_mdp(),100,100,1);

$objet->show();
