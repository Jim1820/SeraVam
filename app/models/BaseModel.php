<?php
abstract class BaseModel
{
    protected PDO $pdo;
    protected AuthorizationModel $authorization;
    protected AuditModel $audit;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->authorization = new AuthorizationModel($pdo);
        $this->audit = new AuditModel($pdo);
    }

    protected function transaction(callable $callback)
    {
        $this->pdo->beginTransaction();
        try {
            $result = $callback();
            $this->pdo->commit();
            return $result;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    protected function exists(string $sql, array $params = []): bool
    {
        $q = $this->pdo->prepare($sql);
        $q->execute($params);
        return $q->fetchColumn() !== false;
    }

    /** id_type_service à partir de 'location' / 'vente'. */
    protected function serviceId(string $service): int
    {
        $st = $this->pdo->prepare('SELECT id_type_service FROM type_service WHERE libelle = ?');
        $st->execute([$service]);
        $id = $st->fetchColumn();
        if ($id === false) {
            throw new RuntimeException('Type de service absent de la base : ' . $service);
        }
        return (int)$id;
    }
}
