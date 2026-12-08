<?php
class AuthService
{
    private RateLimiter $limiter;
    private TokenService $tokens;
    private Mailer $mailer;
    // hash factice : on lance toujours un password_verify, même si l'e-mail n'existe pas (anti timing / énumération)
    private const DUMMY_HASH = '$2y$10$ceGhQTOWJtFHUHnVk.viOeDW3mYiuO8Z3xKQQyPbZUN3y5JM4EHmO';

    public function __construct(private PDO $pdo, private UserRepository $users, private array $config)
    {
        $this->limiter = new RateLimiter($pdo, $config['max_attempts'], $config['attempt_window']);
        $this->tokens  = new TokenService($pdo);
        $this->mailer  = new Mailer($config);
    }

    public function register(array $values, string $password): int
    {
        $hash = password_hash($password, PASSWORD_DEFAULT); // bcrypt/argon2 selon PHP, sel inclus
        $id = $this->users->create($values, $hash);
        $this->sendVerification($id, $values['prenom'], $values['email']);
        return $id;
    }

    private function sendVerification(int $userId, string $prenom, string $email): void
    {
        $token = $this->tokens->issue($userId, 'verify_email', $this->config['verify_ttl']);
        $this->mailer->verification($email, $prenom, $token);
    }

    /** @return array{ok:bool,error:string,user:?array,unverified:bool} */
    public function login(string $email, string $password, string $ip): array
    {
        $fail = fn(string $m, bool $unv = false) => ['ok' => false, 'error' => $m, 'user' => null, 'unverified' => $unv];

        if ($this->limiter->tooMany('login', $email, $ip)) {
            return $fail("Trop de tentatives. Réessayez dans {$this->config['lockout_message_min']} minutes.");
        }

        $user = $this->users->findByEmail($email);
        $valid = password_verify($password, $user['password_hash'] ?? self::DUMMY_HASH);

        if (!$user || !$valid) {
            $this->limiter->hit('login', $email, $ip);
            return $fail('E-mail ou mot de passe incorrect.'); // message volontairement identique
        }

        if ($this->config['require_verified_email'] && $user['email_verified_at'] === null) {
            return $fail("Votre adresse e-mail n'est pas encore vérifiée. Consultez votre boîte de réception.", true);
        }

        if (!(bool)$user['is_active']) {
            return $fail('Votre adresse e-mail est vérifiée, mais le compte doit encore être activé par un administrateur.');
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->users->updatePassword((int)$user['id'], password_hash($password, PASSWORD_DEFAULT));
        }
        $this->limiter->clear('login', $email);
        return ['ok' => true, 'error' => '', 'user' => $user, 'unverified' => false];
    }

    /** @return array{ok:bool,message:string} */
    public function verifyEmail(string $token): array
    {
        $r = $this->tokens->inspect($token, 'verify_email');
        switch ($r['status']) {
            case 'ok':
                $this->users->markEmailVerified($r['user_id']);
                $this->tokens->consume($r['id']);
                return ['ok' => true, 'message' => 'Adresse e-mail vérifiée. Votre compte sera accessible après activation par un administrateur.'];
            case 'expired':
                return ['ok' => false, 'message' => 'Ce lien a expiré. Demandez un nouveau lien de vérification.'];
            case 'used':
                return ['ok' => false, 'message' => 'Ce lien a déjà été utilisé.'];
            default:
                return ['ok' => false, 'message' => 'Lien de vérification invalide.'];
        }
    }

    public function resendVerification(string $email, string $ip): void
    {
        if ($this->limiter->tooMany('resend', $email, $ip)) { return; }
        $this->limiter->hit('resend', $email, $ip);
        $u = $this->users->findByEmail($email);
        if ($u && $u['email_verified_at'] === null) {
            $this->sendVerification((int)$u['id'], $u['prenom'], $u['email']);
        }
    }

    /** Retourne false si la limite est atteinte. La réponse à l'utilisateur reste neutre dans tous les cas. */
    public function requestReset(string $email, string $ip): bool
    {
        if ($this->limiter->tooMany('forgot', $email, $ip)) { return false; }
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
            return ['ok' => false, 'message' => $r['status'] === 'expired'
                ? 'Ce lien a expiré. Refaites une demande.' : 'Lien invalide ou déjà utilisé.'];
        }
        $this->users->updatePassword($r['user_id'], password_hash($newPassword, PASSWORD_DEFAULT));
        $this->tokens->consume($r['id']);
        // un reset prouve aussi la possession de l'e-mail
        $this->users->markEmailVerified($r['user_id']);
        return ['ok' => true, 'message' => 'Mot de passe modifié. Vous pouvez vous connecter.'];
    }

    public function purge(): void { $this->limiter->purgeOld(); }
}
