<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/routes.php';


$ds = DIRECTORY_SEPARATOR;

$config_file_path = __DIR__. $ds . '..' . $ds . 'app/config.php';
if(file_exists($config_file_path) === false) {
	Flight::halt(500, 'Config file not found. Please create a config.php file in the app/config directory to get started.');
}
$config = require_once($config_file_path);


require_once(__DIR__. $ds . '..' . $ds . 'app' . $ds . 'bootstrap.php');
