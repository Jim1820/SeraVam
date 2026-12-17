<?php
require_once __DIR__ . '/helpers/auth_helpers.php';
require_once __DIR__ . '/helpers/i18n.php';
// L'autoload Composer est déjà chargé par public/index.php

if (!is_file(DB_PATH)) {
    Flight::halt(500, "Base introuvable : " . DB_PATH . ". Lance : php database/init.php");
}

Flight::register('db', PDO::class, [
    'sqlite:' . DB_PATH,
    null,
    null,
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ],
], function (PDO $pdo) {
    $pdo->exec('PRAGMA foreign_keys = ON');
});

Flight::set('flight.debug', true);