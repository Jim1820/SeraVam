<?php

// Chargement de l'autoloader Composer
require_once __DIR__ . '/vendor/autoload.php';

// Configuration du dossier des vues
Flight::set('flight.views.path', __DIR__ . '/view');

// Configuration du mode debug
Flight::set('flight.debug', true);
