<?php

use Flight;

Flight::route('/', function () {
    Flight::render('hello.php');
});

Flight::start();
