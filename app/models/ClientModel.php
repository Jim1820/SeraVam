<?php
final class ClientModel extends BaseModel
{
    public function assertExists(int $id): void
    {
        if ($id < 1 || !$this->exists('SELECT 1 FROM client WHERE id = ?', [$id])) {
            throw new DomainException('Client introuvable.');
        }
    }
}