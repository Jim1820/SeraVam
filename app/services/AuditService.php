<?php
class AuditService
{
    public function __construct(private PDO $pdo) {}

    public function record(array $actor, string $action, string $entity, ?int $entityId, array $details = []): void
    {
        $st = $this->pdo->prepare(
            'INSERT INTO journal_actions (id_user, action, entite, entite_id, details)
             VALUES (?, ?, ?, ?, ?)'
        );
        $st->execute([
            (int)($actor['id'] ?? 0) ?: null,
            $action,
            $entity,
            $entityId,
            json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    public function recent(array $actor, bool $admin, int $limit = 100): array
    {
        (new AuthorizationService($this->pdo))->requireRole(
            $actor,
            $admin ? 'admin' : 'gestionnaire'
        );

        $sql = 'SELECT j.id, j.action, j.entite, j.entite_id, j.details, j.created_at,
                       u.prenom, u.nom
                FROM journal_actions j
                LEFT JOIN users u ON u.id = j.id_user';
        if (!$admin) {
            $sql .= " WHERE j.entite IN ('voiture', 'vente', 'location', 'paiement', 'tarif', 'offre', 'client')";
        }
        $sql .= ' ORDER BY j.id DESC LIMIT ?';
        $st = $this->pdo->prepare($sql);
        $st->bindValue(1, $limit, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }
}
