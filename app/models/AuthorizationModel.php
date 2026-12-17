<?php
/** Remplace AuthorizationService. Ne dérive PAS de BaseModel (BaseModel l'instancie). */
final class AuthorizationModel
{
    public function __construct(private PDO $pdo) {}

    public function currentRole(array $user): ?string
    {
        if (empty($user['id'])) {
            return null;
        }
        $st = $this->pdo->prepare(
            'SELECT r.libelle
             FROM users u
             JOIN role r ON r.id_role = u.id_role
             WHERE u.id = ? AND u.is_active = 1
             LIMIT 1'
        );
        $st->execute([(int)$user['id']]);
        $role = $st->fetchColumn();
        return $role === false ? null : (string)$role;
    }

    public function requireRole(array $user, string $role): void
    {
        if ($this->currentRole($user) !== $role) {
            throw new DomainException('Vous n’avez pas les droits nécessaires pour cette action.');
        }
    }
}
