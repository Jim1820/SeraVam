<?php
/** Remplace AuthService : inscription, connexion, vérification d'e-mail, mot de passe oublié. */
final class AuthModel extends BaseModel
{
    // hash factice : on lance toujours un password_verify, même si l'e-mail n'existe pas (anti timing / énumération)
    private const DUMMY_HASH = '$2y$10$ceGhQTOWJtFHUHnVk.viOeDW3mYiuO8Z3xKQQyPbZUN3y5JM4EHmO';

    private UserModel $users;
    private LoginAttemptModel $limiter;
    private AuthTokenModel $tokens;
    private Mailer $mailer;

    public function __construct(PDO $pdo, private array $config)
    {
        parent::__construct($pdo);
        $this->users   = new UserModel($pdo);
        $this->limiter = new LoginAttemptModel($pdo, $config['max_attempts'], $config['attempt_window']);
        $this->tokens  = new AuthTokenModel($pdo);
        $this->mailer  = new Mailer($config);
    }

    public function register(array $values, $plainPassword): int
    {
        $hash = password_hash((string)$plainPassword, PASSWORD_DEFAULT);
        $id = $this->users->create($values['nom'], $values['prenom'], $values['email'], $hash, $values['telephone']);
        $this->sendVerification($id, $values['email']);
        return $id;
    }

    private function sendVerification(int $userId, string $email): bool
    {
        $token = $this->tokens->issue($userId, 'verify_email', 24 * 3600);
        return $this->mailer->verify($email, $token);
    }

    /** @return string 'ok' | 'invalid' | 'expired' | 'used' */
    public function verifyEmail(string $token): string
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return 'invalid';
        }
        $r = $this->tokens->inspect($token, 'verify_email');
        if ($r['status'] !== 'ok') {
            return $r['status'];
        }
        if (!$this->tokens->consume($r['id'])) {
            return 'used';
        }
        $this->users->markEmailVerified($r['user_id']);
        return 'ok';
    }

    /** Neutre : ne révèle jamais si l'e-mail existe. */
    public function resendVerification(string $email, string $ip): void
    {
        if ($this->limiter->tooMany('verify', $email, $ip)) {
            return;
        }
        $this->limiter->hit('verify', $email, $ip);
        $u = $this->users->findByEmail($email);
        if ($u && empty($u['email_verified_at'])) {
            $this->sendVerification((int)$u['id'], $u['email']);
        }
    }

    /** @return array{ok:bool,error:string,user:?array} */
    public function login(string $email, string $password, string $ip): array
    {
        $fail = fn(string $m) => ['ok' => false, 'error' => $m, 'user' => null];

        if ($this->limiter->tooMany('login', $email, $ip)) {
            return $fail("Trop de tentatives. Réessayez dans {$this->config['lockout_message_min']} minutes.");
        }

        $user  = $this->users->findByEmail($email);
        $valid = password_verify($password, $user['password_hash'] ?? self::DUMMY_HASH);

        if (!$user || !$valid) {
            $this->limiter->hit('login', $email, $ip);
            return $fail('E-mail ou mot de passe incorrect.'); // message volontairement identique
        }
        if (!(bool)$user['is_active']) {
            return $fail('Votre compte est en attente d’activation par un administrateur.');
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->users->updatePassword((int)$user['id'], password_hash($password, PASSWORD_DEFAULT));
        }
        $this->limiter->clear('login', $email);
        return ['ok' => true, 'error' => '', 'user' => $user];
    }

    /** Retourne false si la limite est atteinte. La réponse à l'utilisateur reste neutre dans tous les cas. */
    public function requestReset(string $email, string $ip): bool
    {
        if ($this->limiter->tooMany('forgot', $email, $ip)) {
            return false;
        }
        $this->limiter->hit('forgot', $email, $ip);
        $u = $this->users->findByEmail($email);
        if ($u) {
            $token = $this->tokens->issue((int)$u['id'], 'reset_password', $this->config['reset_ttl']);
            $this->mailer->reset($u['email'], $token);
        }
        return true;
    }

    public function inspectReset(string $token): array
    {
        return $this->tokens->inspect($token, 'reset_password');
    }

    /** @return array{ok:bool,message:string} */
    public function resetPassword(string $token, string $newPassword): array
    {
        $r = $this->tokens->inspect($token, 'reset_password');
        if ($r['status'] !== 'ok') {
            return [
                'ok' => false,
                'message' => $r['status'] === 'expired'
                    ? 'Ce lien a expiré. Refaites une demande.' : 'Lien invalide ou déjà utilisé.',
            ];
        }
        $this->users->updatePassword($r['user_id'], password_hash($newPassword, PASSWORD_DEFAULT));
        $this->tokens->consume($r['id']);
        return ['ok' => true, 'message' => 'Mot de passe modifié. Vous pouvez vous connecter.'];
    }

    public function purge(): void
    {
        $this->limiter->purgeOld();
    }
}
