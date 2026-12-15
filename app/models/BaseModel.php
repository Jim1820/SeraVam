<?php
abstract class BaseModel
{
    protected PDO $pdo;
    protected AuthorizationService $authorization;
    protected AuditService $audit;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->authorization = new AuthorizationService($pdo);
        $this->audit = new AuditService($pdo);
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
}