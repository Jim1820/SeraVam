<?php
Flight::route('GET /', function () {
    echo 'Hello';
});

// Inscription
Flight::route('GET /register',            [AuthController::class, 'showRegister']);
Flight::route('POST /register',           [AuthController::class, 'postRegister']);
Flight::route('POST /register/validate',  [AuthController::class, 'validateRegisterAjax']);

// Connexion / déconnexion (déconnexion en POST + CSRF)
Flight::route('GET /login',               [AuthController::class, 'showLogin']);
Flight::route('POST /login',              [AuthController::class, 'postLogin']);
Flight::route('POST /logout',             [AuthController::class, 'logout']);

// Vérification e-mail
Flight::route('GET /verify-email',        [AuthController::class, 'verifyEmail']);
Flight::route('POST /verify-email/resend',[AuthController::class, 'resendVerification']);

// Mot de passe oublié
Flight::route('GET /forgot-password',     [AuthController::class, 'showForgot']);
Flight::route('POST /forgot-password',    [AuthController::class, 'postForgot']);
Flight::route('GET /reset-password',      [AuthController::class, 'showReset']);
Flight::route('POST /reset-password',     [AuthController::class, 'postReset']);

// Page protégée d'exemple
Flight::route('GET /home', function () {
    require_auth();
    Flight::render('auth/home', ['user' => $_SESSION['user']]);
});
