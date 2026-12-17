<?php
/**
 * Remplace TokenService : jetons aléatoires à durée limitée et usage unique.
 * Le jeton en clair part dans le lien e-mail ; seule son empreinte SHA-256 est en base.
 */
final class AuthTokenModel extends BaseModel
{
    public function issue(int $userId, string $type, int $ttlSeconds): string
    {
        // un seul jeton actif par type : on invalide les précédents
        $this->pdo->prepare('DELETE FROM auth_tokens WHERE user_id = ? AND type = ? AND used_at IS NULL')
            ->execute([$userId, $type]);

        $plain = bin2hex(random_bytes(32));
        $this->pdo->prepare('INSERT INTO auth_tokens (user_id, type, token_hash, expires_at) VALUES (?, ?, ?, ?)')
            ->execute([$userId, $type, hash('sha256', $plain), date('Y-m-d H:i:s', time() + $ttlSeconds)]);
        return $plain;
    }

    /** @return array ['status' => 'ok'|'invalid'|'expired'|'used', 'user_id' => ?int, 'id' => int (si ok)] */
    public function inspect(string $plain, string $type): array
    {
        $st = $this->pdo->prepare(
            'SELECT id, user_id, expires_at, used_at FROM auth_tokens WHERE token_hash = ? AND type = ?'
        );
        $st->execute([hash('sha256', $plain), $type]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['status' => 'invalid', 'user_id' => null];
        }
        if ($row['used_at'] !== null) {
            return ['status' => 'used', 'user_id' => null];
        }
        if (strtotime($row['expires_at']) < time()) {
            return ['status' => 'expired', 'user_id' => (int)$row['user_id']];
        }
        return ['status' => 'ok', 'user_id' => (int)$row['user_id'], 'id' => (int)$row['id']];
    }

    public function consume(int $tokenId): bool
    {
        $st = $this->pdo->prepare("UPDATE auth_tokens SET used_at = datetime('now') WHERE id = ? AND used_at IS NULL");
        $st->execute([$tokenId]);
        return $st->rowCount() === 1;
    }
}
