<?php
// Configuration de l'authentification. Les secrets viennent de l'environnement (.env / variables serveur).
return [
    'app_url'            => getenv('APP_URL') ?: 'http://localhost:8000',
    'password_min'       => 10,
    'verify_ttl'         => 60 * 60 * 24,   // jeton de vérification e-mail : 24 h
    'reset_ttl'          => 60 * 30,        // jeton de reset : 30 min
    'max_attempts'       => 5,              // tentatives max ...
    'attempt_window'     => 15 * 60,        // ... par fenêtre de 15 min
    'lockout_message_min'=> 15,
    'session_lifetime'   => 60 * 60 * 2,    // session : 2 h
    'mail_from'          => getenv('MAIL_FROM') ?: 'no-reply@localhost',
    'require_verified_email' => true,       // connexion refusée tant que l'e-mail n'est pas vérifié
];
