<?php

	ini_set("error_reporting", E_ALL & ~E_DEPRECATED);

	
	// DATABASE CONNECT-------------------------------------------------------------
	$host   = "localhost";
	$usr    = "lightfire_user";
	$pwd    = "3225bbcb-2b48-4ce0-b8fe-73b3c064134f";
	$db     = "winopoly_smart";
	$dbHost = $host;
	$dbName = $db;
	$dbUser = $usr;
	$dbPass = $pwd;



	$dbh 	= mysqli_connect ($host,$usr,$pwd)
	or die ('I cannot connect to the database because: ' . mysqli_error($dbh));



	$instance_logo = "media/smart_logo.jpg";
	$instance_logo = "media/smart_logo.jpg";

	$instance_background = "";

	$instance_logo_menu = "media/smart_logo.jpg";
	$instance_logo_menu = "media/smart_logo.jpg";

	$pipeline_name  = "smartcompass CRM";
	$company        = "smartcompass CRM";




	$dbc 	= mysqli_select_db ($dbh,$db)
	or die('I could not select table because: ' . mysqli_error($dbh));




?>