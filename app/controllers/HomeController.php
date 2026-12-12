<?php
class HomeController {
    public function showHome() {
        Flight::render('views/home', []);
    }
}