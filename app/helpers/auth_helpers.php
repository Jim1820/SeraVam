<?php

// Session durcie (ignorée si une session est déjà active)
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Expiration par inactivité (2 h par défaut)
$__cfg = Flight::get('auth.config') ?: [];
if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > ($__cfg['session_lifetime'] ?? 7200)) {
    session_unset();
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();
unset($__cfg);

if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('cls_invalid')) {
    function cls_invalid($errors, $field) { return ($errors[$field] ?? '') !== '' ? 'is-invalid' : ''; }
}

function require_auth(): array
{
    if (empty($_SESSION['user']['id'])) {
        Flight::redirect('/login');
        exit;
    }
    return $_SESSION['user'];
}