<?php
class AuthController
{
    private static function cfg(): array
    {
        return Flight::get('auth.config');
    }

    private static function svc(): AuthModel
    {
        return new AuthModel(Flight::db(), self::cfg());
    }

    private static function ip(): string
    {
        return Flight::request()->ip ?? ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    private static function csrfOk(): bool
    {
        return Csrf::check(Flight::request()->data->_csrf ?? null);
    }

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
        $res = Validator::validateRegister((array) $d->getData(), new UserModel(Flight::db()), self::cfg()['password_min']);
        Flight::json(['ok' => $res['ok'], 'errors' => $res['errors'], 'values' => $res['values']]);
    }

    public static function postRegister(): void
    {
        $data = (array) Flight::request()->data->getData();
        $repo = new UserModel(Flight::db());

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
            $svc = self::svc();
            $svc->register($res['values'], (string) $data['password']);
        } catch (PDOException $e) {
            error_log('Register error: ' . $e->getMessage());
            $dup = ($e->getCode() === '23000') && stripos($e->getMessage(), 'users.email') !== false;
            $res['errors']['email'] = $dup ? 'Cette adresse e-mail est déjà utilisée.' : 'Erreur technique, réessayez plus tard.';
            Flight::render('auth/register', ['values' => $res['values'], 'errors' => $res['errors'], 'success' => false]);
            return;
        }

        $page = self::emptyRegister();
        $page['success'] = true;
        $page['mail_sent'] = true;
        Flight::render('auth/register', $page);
    }

    private static function usersvc(): UserModel
    {
        return new UserModel(Flight::db());
    }

    private static function profilePage(array $extra = []): void
    {
        $uid = (int) ($_SESSION['user']['id'] ?? 0);
        $profile = self::usersvc()->getProfile($uid);
        if (!$profile) {
            Flight::redirect('/login');
            return;
        }
        $preferences = self::usersvc()->getPreferences($uid);
        $_SESSION['language'] = $preferences['language'];
        Flight::render('auth/profile', array_merge([
            'profile' => $profile,
            'preferences' => $preferences,
            'values' => $profile,
            'errors' => [],
            'pwErrors' => [],
            'success' => '',
        ], $extra));
    }

    public static function getProfile(): void
    {
        if (empty($_SESSION['user']['id'])) {
            Flight::redirect('/login');
            return;
        }
        self::profilePage();
    }

    public static function postProfile(): void
    {
        $uid = (int) ($_SESSION['user']['id'] ?? 0);
        if (!$uid) {
            Flight::redirect('/login');
            return;
        }
        if (!self::csrfOk()) {
            self::profilePage(['errors' => ['nom' => 'Session expirée, rechargez la page.']]);
            return;
        }
        $r = self::usersvc()->updateProfile($uid, (array) Flight::request()->data->getData());
        if ($r['ok']) {
            // garde la session à jour si tu y stockes le nom
            $_SESSION['user']['nom'] = $r['values']['nom'];
            $_SESSION['user']['prenom'] = $r['values']['prenom'];
            $preferences = self::usersvc()->updatePreferences(
                $uid,
                (array) Flight::request()->data->getData()
            );
            $_SESSION['language'] = $preferences['language'];
            self::profilePage(['success' => 'Profil mis à jour.']);
        } else {
            self::profilePage(['errors' => $r['errors'], 'values' => $r['values']]);
        }
    }

    public static function postPassword(): void
    {
        $uid = (int) ($_SESSION['user']['id'] ?? 0);
        if (!$uid) {
            Flight::redirect('/login');
            return;
        }
        if (!self::csrfOk()) {
            self::profilePage(['pwErrors' => ['current_password' => 'Session expirée, rechargez la page.']]);
            return;
        }
        $d = (array) Flight::request()->data->getData();
        $r = self::usersvc()->changePassword(
            $uid,
            (string) ($d['current_password'] ?? ''),
            (string) ($d['new_password'] ?? ''),
            (string) ($d['confirm_password'] ?? '')
        );
        if ($r['ok']) {
            session_regenerate_id(true);
            self::profilePage(['success' => 'Mot de passe modifié.']);
        } else {
            self::profilePage(['pwErrors' => $r['errors']]);
        }
    }



    public static function getVerify(): void
    {
        $token = (string) (Flight::request()->query['token'] ?? '');
        $status = self::svc()->verifyEmail($token);
        $messages = [
            'ok'      => 'Votre adresse e-mail est confirmée. Un administrateur doit encore activer votre compte.',
            'expired' => 'Ce lien a expiré. Demandez un nouvel e-mail de vérification.',
            'used'    => 'Ce lien a déjà été utilisé.',
            'invalid' => 'Lien invalide.',
        ];
        Flight::render('auth/message', [
            'title'   => 'Vérification de l’e-mail',
            'ok'      => $status === 'ok',
            'message' => $messages[$status] ?? $messages['invalid'],
        ]);
    }

    public static function postResend(): void
    {
        if (!self::csrfOk()) {
            Flight::redirect('/login');
            return;
        }
        $email = mb_strtolower(trim((string) (Flight::request()->data['email'] ?? '')));
        self::svc()->resendVerification($email, $_SERVER['REMOTE_ADDR'] ?? '');
        Flight::render('auth/message', [
            'title'   => 'Vérification de l’e-mail',
            'ok'      => true,
            'message' => 'Si un compte non vérifié existe pour cette adresse, un nouvel e-mail vient d’être envoyé.',
        ]);
    }

    // ---------- Connexion / déconnexion ----------
    public static function showLogin(): void
    {
        Flight::render('auth/login', [
            'values' => ['email' => ''],
            'errors' => ['email' => '', 'password' => '', 'log' => ''],
            'info' => $_SESSION['flash_info'] ?? '',
        ]);
        unset($_SESSION['flash_info']);
    }

    public static function postLogin(): void
    {
        $data = (array) Flight::request()->data->getData();
        $res = Validator::validateLogin($data);
        $page = ['values' => $res['values'], 'errors' => $res['errors'], 'info' => ''];

        if (!self::csrfOk()) {
            $page['errors']['log'] = 'Session expirée, rechargez la page et réessayez.';
            Flight::render('auth/login', $page);
            return;
        }
        if (!$res['ok']) {
            Flight::render('auth/login', $page);
            return;
        }

        $out = self::svc()->login($res['values']['email'], (string) $data['password'], self::ip());
        if (!$out['ok']) {
            $page['errors']['log'] = $out['error'];
            Flight::render('auth/login', $page);
            return;
        }

        session_regenerate_id(true); // anti fixation de session
        $_SESSION['user'] = [
            'id' => (int) $out['user']['id'],
            'prenom' => $out['user']['prenom'],
            'email' => $out['user']['email'],
            'role' => $out['user']['role'],
        ];
        $_SESSION['language'] = self::usersvc()->getPreferences((int) $out['user']['id'])['language'];
        $destination = [
            'admin' => '/admin',
            'gestionnaire' => '/manager',
            'vendeur' => '/employee',
        ][$out['user']['role']] ?? '/';
        Flight::redirect($destination);
    }

    public static function logout(): void
    {
        if (!self::csrfOk()) {
            Flight::redirect('/home');
            return;
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        Flight::redirect('/login');
    }

    // ---------- Mot de passe oublié ----------
    public static function showForgot(): void
    {
        Flight::render('auth/forgot', ['error' => '', 'sent' => false, 'email' => '']);
    }

    public static function postForgot(): void
    {
        $email = mb_strtolower(trim((string) (Flight::request()->data->email ?? '')));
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
        $token = (string) (Flight::request()->query->token ?? '');
        $r = self::svc()->inspectReset($token);
        if ($r['status'] !== 'ok') {
            Flight::render('auth/message', [
                'title' => 'Réinitialisation',
                'ok' => false,
                'message' => $r['status'] === 'expired' ? 'Ce lien a expiré. Refaites une demande.' : 'Lien invalide ou déjà utilisé.',
            ]);
            return;
        }
        Flight::render('auth/reset', ['token' => $token, 'errors' => ['password' => '', 'confirm_password' => '']]);
    }

    public static function postReset(): void
    {
        $d = Flight::request()->data;
        $token = (string) ($d->token ?? '');
        $pwd = (string) ($d->password ?? '');
        $conf = (string) ($d->confirm_password ?? '');
        $errors = ['password' => '', 'confirm_password' => ''];

        if (!self::csrfOk()) {
            $errors['password'] = 'Session expirée, rechargez la page.';
        } else {
            if (($m = Validator::passwordErrors($pwd, self::cfg()['password_min'])))
                $errors['password'] = $m;
            if ($conf !== $pwd)
                $errors['confirm_password'] = 'La confirmation ne correspond pas.';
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
