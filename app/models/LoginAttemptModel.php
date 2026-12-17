<?php
/** Remplace RateLimiter : limite de tentatives stockée en base (par identifiant ET par IP). */
final class LoginAttemptModel extends BaseModel
{
    public function __construct(PDO $pdo, private int $max, private int $window)
    {
        parent::__construct($pdo);
    }

    private function since(): string
    {
        return date('Y-m-d H:i:s', time() - $this->window);
    }

    public function tooMany(string $action, string $identifier, string $ip): bool
    {
        $st = $this->pdo->prepare(
            'SELECT
               (SELECT COUNT(*) FROM login_attempts WHERE action = ? AND identifier = ? AND attempted_at >= ?) AS by_id,
               (SELECT COUNT(*) FROM login_attempts WHERE action = ? AND ip = ? AND attempted_at >= ?) AS by_ip'
        );
        $since = $this->since();
        $st->execute([$action, $identifier, $since, $action, $ip, $since]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        // l'IP a une tolérance plus large (réseaux partagés)
        return (int)$r['by_id'] >= $this->max || (int)$r['by_ip'] >= $this->max * 4;
    }

    public function hit(string $action, string $identifier, string $ip): void
    {
        $this->pdo->prepare('INSERT INTO login_attempts (action, identifier, ip) VALUES (?, ?, ?)')
            ->execute([$action, $identifier, $ip]);
    }

    public function clear(string $action, string $identifier): void
    {
        $this->pdo->prepare('DELETE FROM login_attempts WHERE action = ? AND identifier = ?')
            ->execute([$action, $identifier]);
    }

    public function purgeOld(): void
    {
        $this->pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')
            ->execute([date('Y-m-d H:i:s', time() - 86400)]);
    }
}
