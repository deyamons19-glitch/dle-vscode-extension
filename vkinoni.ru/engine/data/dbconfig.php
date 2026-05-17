<?php

if( !defined( 'DATALIFEENGINE' ) ) {
	header( "HTTP/1.1 403 Forbidden" );
	header ( 'Location: ../../' );
	die( "Hacking attempt!" );
}

define ("DBHOST", "localhost");

define ("DBNAME", "vk");

define ("DBUSER", "vkk");

define ("DBPASS", "19961424As");

define ("PREFIX", "dle");

define ("USERPREFIX", "dle");

define ("COLLATE", "utf8mb4");

define('SECURE_AUTH_KEY', 'R:rhDC-^^]/c/Sk=F9kmr@P6JDmV a?0Pis6&SAG.LT5D!b%du(EsaPH}gO6Pt|0');

$db = new db;

?>