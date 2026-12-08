<?php
class UserRepository
{
    public function __construct(private PDO $pdo) {}

    public function findByEmail(string $email): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT u.*, r.libelle AS role
             FROM users u
             JOIN role r ON r.id_role = u.id_role
             WHERE u.email = ?
             LIMIT 1'
        );
        $st->execute([mb_strtolower($email)]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findById(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function emailExists(string $email): bool
    {
        return $this->findByEmail($email) !== null;
    }

    public function create(array $v, string $passwordHash): int
    {
        $st = $this->pdo->prepare(
            "INSERT INTO users (nom, prenom, email, telephone, password_hash, id_role, is_active)
             VALUES (?, ?, ?, ?, ?, (SELECT id_role FROM role WHERE libelle = 'vendeur'), 0)
             RETURNING id"
        );
        $st->execute([$v['nom'], $v['prenom'], mb_strtolower($v['email']), $v['telephone'] ?: null, $passwordHash]);
        return (int)$st->fetchColumn();
    }

    public function markEmailVerified(int $id): void
    {
        $this->pdo->prepare("UPDATE users SET email_verified_at = datetime('now') WHERE id = ?")->execute([$id]);
    }

    public function updatePassword(int $id, string $hash): void
    {
        $this->pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $id]);
    }
}
