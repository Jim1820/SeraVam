<?php
class VehicleService
{
    private AuthorizationService $authorization;
    private AuditService $audit;

    public function __construct(private PDO $pdo)
    {
        $this->authorization = new AuthorizationService($pdo);
        $this->audit = new AuditService($pdo);
    }

    public function publicCatalog(array $filters, int $page = 1): array
    {
        $pageSize = 12;
        $page = max(1, $page);
        $where = [
            'v.archived_at IS NULL',
            "s.libelle = 'disponible'",
        ];
        $params = [];

        $search = trim((string)($filters['q'] ?? ''));
        if ($search !== '') {
            $where[] = '(v.modele LIKE ? OR v.matricule LIKE ? OR m.nom LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }
        if (!empty($filters['brand'])) {
            $where[] = 'm.id_marque = ?';
            $params[] = (int)$filters['brand'];
        }
        if (isset($filters['min_price']) && is_numeric($filters['min_price'])) {
            $where[] = 'v.prix >= ?';
            $params[] = (float)$filters['min_price'];
        }
        if (isset($filters['max_price']) && is_numeric($filters['max_price'])) {
            $where[] = 'v.prix <= ?';
            $params[] = (float)$filters['max_price'];
        }
        $predicate = implode(' AND ', $where);

        $count = $this->pdo->prepare(
            'SELECT COUNT(*) FROM voiture v
             JOIN marque m ON m.id_marque = v.id_marque
             JOIN status_vehicule sv ON sv.id = (
                 SELECT sv2.id FROM status_vehicule sv2
                 WHERE sv2.id_vehicule = v.id ORDER BY sv2.id DESC LIMIT 1
             )
             JOIN status s ON s.id_status = sv.id_status
             WHERE ' . $predicate
        );
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $query = $this->pdo->prepare(
            'SELECT v.id, v.detail, v.modele, v.prix, v.matricule, v.image, m.nom AS marque
             FROM voiture v
             JOIN marque m ON m.id_marque = v.id_marque
             JOIN status_vehicule sv ON sv.id = (
                 SELECT sv2.id FROM status_vehicule sv2
                 WHERE sv2.id_vehicule = v.id ORDER BY sv2.id DESC LIMIT 1
             )
             JOIN status s ON s.id_status = sv.id_status
             WHERE ' . $predicate . '
             ORDER BY v.created_at DESC, v.id DESC
             LIMIT ? OFFSET ?'
        );
        foreach ($params as $index => $value) {
            $query->bindValue($index + 1, $value);
        }
        $query->bindValue(count($params) + 1, $pageSize, PDO::PARAM_INT);
        $query->bindValue(count($params) + 2, ($page - 1) * $pageSize, PDO::PARAM_INT);
        $query->execute();

        return [
            'vehicles' => $query->fetchAll(PDO::FETCH_ASSOC),
            'brands' => $this->pdo->query('SELECT id_marque, nom FROM marque ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC),
            'page' => $page,
            'page_size' => $pageSize,
            'total' => $total,
        ];
    }

    public function publicVehicle(int $id): ?array
    {
        $st = $this->pdo->prepare(
            "SELECT v.id, v.detail, v.modele, v.prix, v.matricule, v.image, m.nom AS marque
             FROM voiture v
             JOIN marque m ON m.id_marque = v.id_marque
             JOIN status_vehicule sv ON sv.id = (
                 SELECT sv2.id FROM status_vehicule sv2
                 WHERE sv2.id_vehicule = v.id ORDER BY sv2.id DESC LIMIT 1
             )
             JOIN status s ON s.id_status = sv.id_status
             WHERE v.id = ? AND v.archived_at IS NULL AND s.libelle = 'disponible'"
        );
        $st->execute([$id]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function managerVehicles(array $actor, array $filters = []): array
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $status = is_scalar($filters['status'] ?? null) ? trim((string)$filters['status']) : '';
        $conditions = [];
        $parameters = [];
        if ($status !== '') {
            $conditions[] = 's.libelle = ?';
            $parameters[] = $status;
        }
        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $query = $this->pdo->prepare(
            "SELECT v.id, v.detail, v.modele, v.prix, v.matricule, v.archived_at,
                    m.nom AS marque, s.libelle AS statut
             FROM voiture v
             JOIN marque m ON m.id_marque = v.id_marque
             LEFT JOIN status_vehicule sv ON sv.id = (
                 SELECT sv2.id FROM status_vehicule sv2
                 WHERE sv2.id_vehicule = v.id ORDER BY sv2.id DESC LIMIT 1
             )
             LEFT JOIN status s ON s.id_status = sv.id_status
             {$where}
             ORDER BY v.archived_at IS NOT NULL, v.id DESC"
        );
        $query->execute($parameters);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveVehicle(array $actor, array $input): int
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $id = (int)($input['id'] ?? 0);
        $brand = trim((string)($input['marque'] ?? ''));
        $model = trim((string)($input['modele'] ?? ''));
        $plate = strtoupper(trim((string)($input['matricule'] ?? '')));
        $price = filter_var($input['prix'] ?? null, FILTER_VALIDATE_FLOAT);

        if ($brand === '' || $model === '' || $plate === '' || $price === false || $price < 0) {
            throw new DomainException('Renseignez une marque, un modèle, une immatriculation et un prix valides.');
        }

        $this->pdo->beginTransaction();
        try {
            $brandQuery = $this->pdo->prepare('SELECT id_marque FROM marque WHERE nom = ? COLLATE NOCASE');
            $brandQuery->execute([$brand]);
            $brandId = $brandQuery->fetchColumn();
            if ($brandId === false) {
                $createBrand = $this->pdo->prepare('INSERT INTO marque (nom) VALUES (?)');
                $createBrand->execute([$brand]);
                $brandId = (int)$this->pdo->lastInsertId();
            }

            if ($id > 0) {
                $update = $this->pdo->prepare(
                    'UPDATE voiture SET detail = ?, id_marque = ?, modele = ?, prix = ?, matricule = ?
                     WHERE id = ? AND archived_at IS NULL'
                );
                $update->execute([
                    trim((string)($input['detail'] ?? '')) ?: null,
                    (int)$brandId,
                    $model,
                    (float)$price,
                    $plate,
                    $id,
                ]);
                if ($update->rowCount() === 0) {
                    $exists = $this->pdo->prepare('SELECT 1 FROM voiture WHERE id = ? AND archived_at IS NULL');
                    $exists->execute([$id]);
                    if (!$exists->fetchColumn()) {
                        throw new DomainException('Véhicule introuvable ou archivé.');
                    }
                }
                $savedId = $id;
                $action = 'modification';
            } else {
                $insert = $this->pdo->prepare(
                    'INSERT INTO voiture (detail, id_marque, modele, prix, matricule)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $insert->execute([
                    trim((string)($input['detail'] ?? '')) ?: null,
                    (int)$brandId,
                    $model,
                    (float)$price,
                    $plate,
                ]);
                $savedId = (int)$this->pdo->lastInsertId();
                $action = 'creation';
                $this->recordStatus($savedId, 'disponible');
            }

            $this->audit->record($actor, $action, 'voiture', $savedId, ['modele' => $model]);
            $this->pdo->commit();
            return $savedId;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($error instanceof PDOException && str_contains($error->getMessage(), 'UNIQUE')) {
                throw new DomainException('Cette immatriculation est déjà attribuée à un véhicule.');
            }
            throw $error;
        }
    }

    public function changeStatus(array $actor, int $id, string $status): void
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $allowed = ['disponible', 'reserve', 'loue', 'vendu', 'maintenance', 'indisponible'];
        if ($id < 1 || !in_array($status, $allowed, true)) {
            throw new DomainException('Statut de véhicule invalide.');
        }
        $this->pdo->beginTransaction();
        try {
            $exists = $this->pdo->prepare('SELECT 1 FROM voiture WHERE id = ? AND archived_at IS NULL');
            $exists->execute([$id]);
            if (!$exists->fetchColumn()) {
                throw new DomainException('Véhicule introuvable ou archivé.');
            }

            if ($status === 'disponible' && $this->hasActiveOperation($id, true)) {
                throw new DomainException('Ce véhicule est réservé, vendu ou fait encore l’objet d’une location.');
            }
            if ($status === 'vendu' && $this->hasActiveOperation($id, false)) {
                throw new DomainException('Une vente ou une location en attente/en cours empêche ce changement.');
            }

            $this->recordStatus($id, $status);
            $this->audit->record($actor, 'changement_statut', 'voiture', $id, ['statut' => $status]);
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function removeOrArchive(array $actor, int $id): string
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        if ($id < 1) {
            throw new DomainException('Véhicule invalide.');
        }

        $this->pdo->beginTransaction();
        try {
            $vehicle = $this->pdo->prepare('SELECT modele, archived_at FROM voiture WHERE id = ?');
            $vehicle->execute([$id]);
            $row = $vehicle->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                throw new DomainException('Véhicule introuvable.');
            }
            if ($row['archived_at'] !== null) {
                throw new DomainException('Ce véhicule est déjà archivé.');
            }
            if ($this->hasActiveOperation($id, false)) {
                throw new DomainException('Terminez ou annulez les opérations en cours avant d’archiver ce véhicule.');
            }

            $history = $this->pdo->prepare(
                'SELECT
                    (SELECT COUNT(*) FROM mouvement_vehicule WHERE id_voiture = ?) +
                    (SELECT COUNT(*) FROM location WHERE id_voiture = ?) +
                    (SELECT COUNT(*) FROM vente WHERE id_voiture = ?)'
            );
            $history->execute([$id, $id, $id]);
            $hasHistory = (int)$history->fetchColumn() > 0;

            if ($hasHistory) {
                $update = $this->pdo->prepare(
                    "UPDATE voiture SET archived_at = datetime('now') WHERE id = ?"
                );
                $update->execute([$id]);
                $result = 'archivé';
                $action = 'archivage';
            } else {
                $delete = $this->pdo->prepare('DELETE FROM voiture WHERE id = ?');
                $delete->execute([$id]);
                $result = 'supprimé';
                $action = 'suppression';
            }

            $this->audit->record($actor, $action, 'voiture', $id, ['modele' => $row['modele']]);
            $this->pdo->commit();
            return $result;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function brands(): array
    {
        return $this->pdo->query('SELECT id_marque, nom FROM marque ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function managerStatuses(): array
    {
        return $this->pdo->query('SELECT id_status, libelle FROM status ORDER BY id_status')->fetchAll(PDO::FETCH_ASSOC);
    }

    private function recordStatus(int $vehicleId, string $status): void
    {
        $query = $this->pdo->prepare('SELECT id_status FROM status WHERE libelle = ?');
        $query->execute([$status]);
        $statusId = $query->fetchColumn();
        if ($statusId === false) {
            throw new RuntimeException('Vehicle status is missing from the database: ' . $status);
        }

        $insert = $this->pdo->prepare(
            'INSERT INTO status_vehicule (id_vehicule, id_status) VALUES (?, ?)'
        );
        $insert->execute([$vehicleId, (int)$statusId]);
    }

    private function hasActiveOperation(int $vehicleId, bool $includeCompletedSales): bool
    {
        $saleStatuses = $includeCompletedSales ? "('en_attente', 'confirmee')" : "('en_attente')";
        $st = $this->pdo->prepare(
            "SELECT
                (SELECT COUNT(*) FROM vente WHERE id_voiture = ? AND statut IN {$saleStatuses}) +
                (SELECT COUNT(*) FROM location
                 WHERE id_voiture = ?
                   AND (
                       statut = 'en_attente'
                       OR (statut IN ('confirmee', 'en_cours') AND date_fin >= date('now'))
                   ))"
        );
        $st->execute([$vehicleId, $vehicleId]);
        return (int)$st->fetchColumn() > 0;
    }
}
