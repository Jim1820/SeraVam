<?php
class AuthController
{
    private static function cfg(): array { return Flight::get('auth.config'); }

    private static function svc(): AuthService
    {
        $pdo = Flight::db();
        return new AuthService($pdo, new UserRepository($pdo), self::cfg());
    }

    private static function ip(): string { return Flight::request()->ip ?? ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'); }

    private static function csrfOk(): bool { return Csrf::check(Flight::request()->data->_csrf ?? null); }

    private static function emptyRegister(): array
    {
        return [
            'values' => ['nom' => '', 'prenom' => '', 'email' => '', 'telephone' => ''],
            'errors' => ['nom' => '', 'prenom' => '', 'email' => '', 'password' => '', 'confirm_password' => '', 'telephone' => ''],
            'success' => false,
        ];
    }

    // ---------- Inscription ----------
    public static function showRegister(): void
    {
        Flight::render('auth/register', self::emptyRegister());
    }

    /** Validation AJAX (ne crée rien). */
    public static function validateRegisterAjax(): void
    {
        $d = Flight::request()->data;
        $res = Validator::validateRegister((array)$d->getData(), new UserRepository(Flight::db()), self::cfg()['password_min']);
        Flight::json(['ok' => $res['ok'], 'errors' => $res['errors'], 'values' => $res['values']]);
    }

    public static function postRegister(): void
    {
        $data = (array)Flight::request()->data->getData();
        $pdo = Flight::db();
        $repo = new UserRepository($pdo);

        if (!self::csrfOk()) {
            $page = self::emptyRegister();
            $page['errors']['email'] = 'Session expirée, rechargez la page et réessayez.';
            Flight::render('auth/register', $page);
            return;
        }

        $res = Validator::validateRegister($data, $repo, self::cfg()['password_min']);
        if (!$res['ok']) {
            Flight::render('auth/register', ['values' => $res['values'], 'errors' => $res['errors'], 'success' => false]);
            return;
        }

        try {
            self::svc()->register($res['values'], (string)$data['password']);
        } catch (PDOException $e) {
            // course critique : e-mail pris entre la validation et l'insertion (clé UNIQUE)
            $res['errors']['email'] = 'Cette adresse e-mail est déjà utilisée.';
            Flight::render('auth/register', ['values' => $res['values'], 'errors' => $res['errors'], 'success' => false]);
            return;
        }

        // Pas de connexion automatique : l'e-mail doit d'abord être vérifié.
        $page = self::emptyRegister();
        $page['success'] = true;
        Flight::render('auth/register', $page);
    }

    // ---------- Connexion / déconnexion ----------
    public static function showLogin(): void
    {
        Flight::render('auth/login', [
            'values' => ['email' => ''],
            'errors' => ['email' => '', 'password' => '', 'log' => ''],
            'unverified' => false,
            'info' => $_SESSION['flash_info'] ?? '',
        ]);
        unset($_SESSION['flash_info']);
    }

    public static function postLogin(): void
    {
        $data = (array)Flight::request()->data->getData();
        $res = Validator::validateLogin($data);
        $page = ['values' => $res['values'], 'errors' => $res['errors'], 'unverified' => false, 'info' => ''];

        if (!self::csrfOk()) {
            $page['errors']['log'] = 'Session expirée, rechargez la page et réessayez.';
            Flight::render('auth/login', $page);
            return;
        }
        if (!$res['ok']) {
            Flight::render('auth/login', $page);
            return;
        }

        $out = self::svc()->login($res['values']['email'], (string)$data['password'], self::ip());
        if (!$out['ok']) {
            $page['errors']['log'] = $out['error'];
            $page['unverified'] = $out['unverified'];
            Flight::render('auth/login', $page);
            return;
        }

        session_regenerate_id(true); // anti fixation de session
        $_SESSION['user'] = [
            'id' => (int)$out['user']['id'],
            'prenom' => $out['user']['prenom'],
            'email' => $out['user']['email'],
            'role' => $out['user']['role'],
        ];
        $destination = [
            'admin' => '/admin',
            'gestionnaire' => '/manager',
            'vendeur' => '/employee',
        ][$out['user']['role']] ?? '/';
        Flight::redirect($destination);
    }

    public static function logout(): void
    {
        if (!self::csrfOk()) { Flight::redirect('/home'); return; }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        Flight::redirect('/login');
    }

    // ---------- Vérification e-mail ----------
    public static function verifyEmail(): void
    {
        $token = (string)(Flight::request()->query->token ?? '');
        $r = self::svc()->verifyEmail($token);
        Flight::render('auth/message', ['title' => "Vérification de l'e-mail", 'ok' => $r['ok'], 'message' => $r['message']]);
    }

    public static function resendVerification(): void
    {
        if (self::csrfOk()) {
            $email = mb_strtolower(trim((string)(Flight::request()->data->email ?? '')));
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                self::svc()->resendVerification($email, self::ip());
            }
        }
        $_SESSION['flash_info'] = "Si ce compte existe et n'est pas vérifié, un nouveau lien vient d'être envoyé.";
        Flight::redirect('/login');
    }

    // ---------- Mot de passe oublié ----------
    public static function showForgot(): void
    {
        Flight::render('auth/forgot', ['error' => '', 'sent' => false, 'email' => '']);
    }

    public static function postForgot(): void
    {
        $email = mb_strtolower(trim((string)(Flight::request()->data->email ?? '')));
        $page = ['error' => '', 'sent' => false, 'email' => $email];

        if (!self::csrfOk()) {
            $page['error'] = 'Session expirée, rechargez la page.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $page['error'] = 'Saisissez une adresse e-mail valide.';
        } elseif (!self::svc()->requestReset($email, self::ip())) {
            $page['error'] = 'Trop de demandes. Réessayez dans ' . self::cfg()['lockout_message_min'] . ' minutes.';
        } else {
            $page['sent'] = true; // message neutre : on ne révèle pas si le compte existe
        }
        Flight::render('auth/forgot', $page);
    }

    public static function showReset(): void
    {
        $token = (string)(Flight::request()->query->token ?? '');
        $r = self::svc()->inspectReset($token);
        if ($r['status'] !== 'ok') {
            Flight::render('auth/message', [
                'title' => 'Réinitialisation', 'ok' => false,
                'message' => $r['status'] === 'expired' ? 'Ce lien a expiré. Refaites une demande.' : 'Lien invalide ou déjà utilisé.',
            ]);
            return;
        }
        Flight::render('auth/reset', ['token' => $token, 'errors' => ['password' => '', 'confirm_password' => '']]);
    }

    public static function postReset(): void
    {
        $d = Flight::request()->data;
        $token = (string)($d->token ?? '');
        $pwd = (string)($d->password ?? '');
        $conf = (string)($d->confirm_password ?? '');
        $errors = ['password' => '', 'confirm_password' => ''];

        if (!self::csrfOk()) {
            $errors['password'] = 'Session expirée, rechargez la page.';
        } else {
            if (($m = Validator::passwordErrors($pwd, self::cfg()['password_min']))) $errors['password'] = $m;
            if ($conf !== $pwd) $errors['confirm_password'] = 'La confirmation ne correspond pas.';
        }
        if (array_filter($errors)) {
            Flight::render('auth/reset', ['token' => $token, 'errors' => $errors]);
            return;
        }

        $r = self::svc()->resetPassword($token, $pwd);
        if ($r['ok']) {
            $_SESSION['flash_info'] = $r['message'];
            Flight::redirect('/login');
            return;
        }
        Flight::render('auth/message', ['title' => 'Réinitialisation', 'ok' => false, 'message' => $r['message']]);
    }
}
