<?php
class IdempotencyService
{
    public function __construct(private PDO $pdo) {}

    public static function valid(string $requestId): bool
    {
        return preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $requestId
        ) === 1;
    }

    public function alreadyUsed(string $requestId, int $userId, string $route): bool
    {
        if (!self::valid($requestId) || $userId < 1) {
            return false;
        }
        $query = $this->pdo->prepare(
            'SELECT 1 FROM idempotency_keys
             WHERE request_id = ? AND id_user = ? AND route = ? LIMIT 1'
        );
        $query->execute([$requestId, $userId, $route]);
        return (bool)$query->fetchColumn();
    }

    public function record(string $requestId, int $userId, string $route): void
    {
        if (!self::valid($requestId) || $userId < 1) {
            return;
        }
        $insert = $this->pdo->prepare(
            'INSERT OR IGNORE INTO idempotency_keys (request_id, id_user, route)
             VALUES (?, ?, ?)'
        );
        $insert->execute([$requestId, $userId, $route]);
    }
}
