<?php
final class OperationStatusHistoryModel extends BaseModel
{
    public function record(string $type, int $operationId, ?string $old, string $new, int $userId): void
    {
        $this->pdo->prepare(
            'INSERT INTO operation_status_history
                (operation_type, operation_id, old_status, new_status, id_user)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$type, $operationId, $old, $new, $userId]);
    }

    public function forOperation(array $actor, string $type, int $operationId): array
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $q = $this->pdo->prepare(
            'SELECT h.old_status, h.new_status, h.created_at, u.prenom, u.nom
             FROM operation_status_history h
             LEFT JOIN users u ON u.id = h.id_user
             WHERE h.operation_type = ? AND h.operation_id = ?
             ORDER BY h.created_at DESC, h.id DESC'
        );
        $q->execute([$type, $operationId]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }
}