<?php
class UserRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    const DEFAULT_ROLE_ID = 7;

    public function findById(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function emailExists(string $email): bool
    {
        return !empty($this->findByEmail($email));
    }

    public function create($nom, $prenom, $email, $hash, $telephone)
    {
        $st = $this->pdo->prepare(
            'INSERT INTO users (nom, prenom, email, telephone, password_hash, id_role, is_active)
         VALUES (?, ?, ?, ?, ?, ?, 0)'
        );
        $st->execute([$nom, $prenom, $email, $telephone ?: null, $hash, self::DEFAULT_ROLE_ID]);
        return (int) $this->pdo->lastInsertId();
    }

    public function findByEmail(string $email): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT u.*, r.libelle AS role
         FROM users u
         LEFT JOIN role r ON r.id_role = u.id_role
         WHERE u.email = ? LIMIT 1'
        );
        $st->execute([$email]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    /** Invalide les anciens jetons non utilisés puis en crée un nouveau. */
    // public function createAuthToken(int $userId, string $type, string $hash, string $expiresAt): void
    // {
    //     $this->pdo->beginTransaction();
    //     try {
    //         $st = $this->pdo->prepare(
    //             "UPDATE auth_tokens SET used_at = ?
    //          WHERE user_id = ? AND type = ? AND used_at IS NULL"
    //         );
    //         $st->execute([gmdate('Y-m-d\TH:i:s\Z'), $userId, $type]);

    //         $st = $this->pdo->prepare(
    //             "INSERT INTO auth_tokens (user_id, type, token_hash, expires_at) VALUES (?, ?, ?, ?)"
    //         );
    //         $st->execute([$userId, $type, $hash, $expiresAt]);
    //         $this->pdo->commit();
    //     } catch (Throwable $e) {
    //         $this->pdo->rollBack();
    //         throw $e;
    //     }
    // }

    public function markEmailVerified(int $userId): void
    {
        $this->pdo->prepare("UPDATE users SET email_verified_at = COALESCE(email_verified_at, datetime('now')) WHERE id = ?")
            ->execute([$userId]);
    }

    public function findAuthToken(string $type, string $hash)
    {
        $st = $this->pdo->prepare(
            "SELECT * FROM auth_tokens WHERE type = ? AND token_hash = ? LIMIT 1"
        );
        $st->execute([$type, $hash]);
        return $st->fetch(PDO::FETCH_ASSOC);
    }

    /** Consomme le jeton et marque l'e-mail comme vérifié, de façon atomique. */
    public function consumeVerifyToken(int $tokenId, int $userId): bool
    {
        $now = gmdate('Y-m-d\TH:i:s\Z');
        $this->pdo->beginTransaction();
        try {
            $st = $this->pdo->prepare(
                "UPDATE auth_tokens SET used_at = ? WHERE id = ? AND used_at IS NULL"
            );
            $st->execute([$now, $tokenId]);
            if ($st->rowCount() !== 1) {          // déjà utilisé entre-temps
                $this->pdo->rollBack();
                return false;
            }
            $st = $this->pdo->prepare(
                "UPDATE users SET email_verified_at = COALESCE(email_verified_at, ?) WHERE id = ?"
            );
            $st->execute([$now, $userId]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function findProfile(int $id): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT u.id, u.nom, u.prenom, u.email, u.telephone, u.created_at,
                u.email_verified_at, u.is_active, u.id_role, r.libelle AS role_nom
         FROM users u
         JOIN role r ON r.id_role = u.id_role
         WHERE u.id = ? LIMIT 1'
        );
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function updateProfile(int $id, string $nom, string $prenom, ?string $telephone): void
    {
        $this->pdo->prepare('UPDATE users SET nom = ?, prenom = ?, telephone = ? WHERE id = ?')
            ->execute([$nom, $prenom, $telephone, $id]);
    }

    public function updatePassword(int $id, string $hash): void
    {
        $this->pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $id]);
    }

    public function findPreferences(int $id): array
    {
        $st = $this->pdo->prepare(
            'SELECT language, notifications_enabled FROM user_preferences WHERE id_user = ?'
        );
        $st->execute([$id]);
        $preferences = $st->fetch(PDO::FETCH_ASSOC);
        return $preferences ?: ['language' => 'fr', 'notifications_enabled' => 1];
    }

    public function savePreferences(int $id, string $language, bool $notifications): void
    {
        $st = $this->pdo->prepare(
            'INSERT INTO user_preferences (id_user, language, notifications_enabled, updated_at)
             VALUES (?, ?, ?, datetime(\'now\'))
             ON CONFLICT(id_user) DO UPDATE SET
                 language = excluded.language,
                 notifications_enabled = excluded.notifications_enabled,
                 updated_at = datetime(\'now\')'
        );
        $st->execute([$id, $language, $notifications ? 1 : 0]);
    }
}
