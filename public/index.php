<?php
if (PHP_SAPI === 'cli-server') {
    $requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $documentRoot = realpath(__DIR__);
    $requestedFile = realpath(__DIR__ . DIRECTORY_SEPARATOR . ltrim((string)$requestPath, '/\\'));

    if ($requestPath !== '/' && $documentRoot !== false && $requestedFile !== false
        && strpos($requestedFile, $documentRoot . DIRECTORY_SEPARATOR) === 0) {
        return false;
    }
}

require_once __DIR__ . '/../vendor/autoload.php';

$ds = DIRECTORY_SEPARATOR;

$config_file_path = __DIR__ . $ds . '..' . $ds . 'app' . $ds . 'config.php';
if (file_exists($config_file_path) === false) {
    Flight::halt(500, 'Config file not found. Please create a config.php file in the app directory to get started.');
}

// 1. config.php d'abord : il définit DB_PATH, auth.config et les chemins d'autoload
$config = require_once $config_file_path;

// 2. bootstrap ensuite : session, helpers, connexion à la base
require_once __DIR__ . '/../app/bootstrap.php';

// 3. routes
require_once __DIR__ . '/../app/routes.php';

Flight::start();