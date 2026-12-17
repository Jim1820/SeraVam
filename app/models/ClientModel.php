<?php
final class ClientModel extends BaseModel
{
    public function assertExists(int $id): void
    {
        if ($id < 1 || !$this->exists('SELECT 1 FROM client WHERE id = ?', [$id])) {
            throw new DomainException('Client introuvable.');
        }
    }

    /** Liste complète (espace vendeur). */
    public function all(array $actor): array
    {
        $this->authorization->requireRole($actor, 'vendeur');
        return $this->pdo->query(
            'SELECT id, nom, prenom, telephone, email, adresse FROM client ORDER BY id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Liste courte pour les <select> (vendeur ou gestionnaire). */
    public function forSelect(array $actor, string $role = 'gestionnaire'): array
    {
        $this->authorization->requireRole($actor, $role);
        return $this->pdo->query('SELECT id, nom, prenom FROM client ORDER BY nom, prenom')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(array $actor, array $input): int
    {
        $this->authorization->requireRole($actor, 'vendeur');
        $nom       = trim((string)($input['nom'] ?? ''));
        $prenom    = trim((string)($input['prenom'] ?? ''));
        $telephone = trim((string)($input['telephone'] ?? ''));
        $email     = mb_strtolower(trim((string)($input['email'] ?? '')));
        $adresse   = trim((string)($input['adresse'] ?? ''));

        if (mb_strlen($nom) < 2) {
            throw new DomainException('Le nom du client doit contenir au moins 2 caractères.');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('L’adresse e-mail du client est invalide.');
        }

        return $this->transaction(function () use ($actor, $nom, $prenom, $telephone, $email, $adresse): int {
            $this->pdo->prepare(
                'INSERT INTO client (nom, prenom, telephone, email, adresse) VALUES (?, ?, ?, ?, ?)'
            )->execute([$nom, $prenom ?: null, $telephone ?: null, $email ?: null, $adresse ?: null]);
            $id = (int)$this->pdo->lastInsertId();
            $this->audit->record($actor, 'creation', 'client', $id, ['nom' => $nom]);
            return $id;
        });
    }
}
