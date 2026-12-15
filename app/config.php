<?php
/**********************************************
 *         Application Environment            *
 **********************************************/
// Set your timezone (e.g., 'America/New_York', 'UTC')
date_default_timezone_set('UTC');

// Error reporting level (E_ALL recommended for development)
error_reporting(E_ALL);

// Character encoding
if (function_exists('mb_internal_encoding') === true) {
	mb_internal_encoding('UTF-8');
}

// Default Locale Change as needed or feel free to remove.
if (function_exists('setlocale') === true) {
	setlocale(LC_ALL, 'en_US.UTF-8');
}

/**********************************************
 *           FlightPHP Core Settings          *
 **********************************************/

// Get the $app var to use below
if (empty($app) === true) {
	$app = Flight::app();
}

$ds=DIRECTORY_SEPARATOR;

// This autoloads your code in the app directory so you don't have to require_once everything
// You'll need to namespace your classes with "app\folder\" to include them properly
$app->path(__DIR__ . $ds . '..');

$app->path(__DIR__ . $ds . 'validators');

// Core config variables
// $app->set('flight.base_url', '/',);
if (!defined('BASE_URL')) {
    define('BASE_URL', rtrim(dirname($_SERVER['SCRIPT_NAME']), '/'));     // Base URL for your app. Change if app is in a subdirectory (e.g., '/myapp/')
}

// Chemins
define('ROOT_PATH', dirname(__DIR__));
define('DB_PATH', ROOT_PATH . '/database/app.sqlite');

// (supprime les define DB_HOST / DB_NAME / DB_USER / DB_PASS / DB_CHARSET)

$app->set('flight.views.path', __DIR__ . $ds . 'views');   // app/views/auth/login.php, etc.

// Configuration de l'authentification
$app->set('auth.config', require __DIR__ . '/config/auth.php');

$app->set('flight.case_sensitive', false);    // Set true for case sensitive routes. Default: false
$app->set('flight.log_errors', true);         // Log errors to file. Recommended: true in production
$app->set('flight.handle_errors', false);     // Let Tracy handle errors if false. Set true to use Flight's error handler
$app->set('flight.views.path', __DIR__ . $ds . 'views'); // Path to views/templates
$app->set('flight.views.extension', '.php');  // View file extension (e.g., '.php', '.latte')
$app->set('flight.content_length', false);    // Send content length header. Usually false unless required by proxy


$app->path(__DIR__ . $ds . 'controllers');
$app->path(__DIR__ . $ds . 'services');
$app->path(__DIR__ . $ds . 'repositories');
$app->path(__DIR__ . $ds . 'helpers');
$app->path(__DIR__ . $ds . 'models');

// Generate a CSP nonce for each request and store in $app
$nonce = bin2hex(random_bytes(16));
$app->set('csp_nonce', $nonce);