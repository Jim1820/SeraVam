<?php
final class VoitureModel extends BaseModel
{
    /** Statuts dans lesquels un véhicule peut être vendu ou loué. */
    private const BOOKABLE = ['disponible'];
    private const STATUSES = ['disponible', 'reserve', 'loue', 'vendu', 'maintenance', 'indisponible'];

    /** Sous-requête : dernier statut du véhicule v. */
    private const LAST_STATUS_JOIN =
        'JOIN status_vehicule sv ON sv.id = (
             SELECT sv2.id FROM status_vehicule sv2
             WHERE sv2.id_vehicule = v.id ORDER BY sv2.id DESC LIMIT 1
         )
         JOIN status s ON s.id_status = sv.id_status';

    // ------------------------------------------------------------------
    //  Vente / location
    // ------------------------------------------------------------------

    /** Remplace availableVehicle() ET assertVehicleStillAvailable() (appelée dans la transaction). */
    public function findAvailable(int $id): array
    {
        if ($id < 1) {
            throw new DomainException('Sélectionnez un véhicule.');
        }
        $q = $this->pdo->prepare('SELECT * FROM voiture WHERE id = ? AND archived_at IS NULL');
        $q->execute([$id]);
        $vehicle = $q->fetch(PDO::FETCH_ASSOC);
        if (!$vehicle) {
            throw new DomainException('Véhicule introuvable.');
        }
        if (!in_array($this->currentStatus($id), self::BOOKABLE, true)) {
            throw new DomainException('Ce véhicule n’est plus disponible.');
        }
        return $vehicle;
    }

    public function currentStatus(int $id): ?string
    {
        $q = $this->pdo->prepare(
            'SELECT s.libelle FROM status_vehicule sv
             JOIN status s ON s.id_status = sv.id_status
             WHERE sv.id_vehicule = ?
             ORDER BY sv.id DESC LIMIT 1'
        );
        $q->execute([$id]);
        $label = $q->fetchColumn();
        return $label === false ? null : (string)$label;
    }

    public function setStatus(int $id, string $status): void
    {
        $q = $this->pdo->prepare(
            'INSERT INTO status_vehicule (id_vehicule, id_status)
             SELECT ?, id_status FROM status WHERE libelle = ?'
        );
        $q->execute([$id, $status]);
        if ($q->rowCount() === 0) {
            throw new DomainException("Statut de véhicule inconnu : $status.");
        }
    }

    /** À appeler APRÈS la mise à jour de la vente/location. Même logique que l'ancien restoreVehicleStatus(). */
    public function restoreStatus(int $id): void
    {
        if ($this->exists("SELECT 1 FROM vente WHERE id_voiture = ? AND statut = 'confirmee' LIMIT 1", [$id])) {
            $this->setStatus($id, 'vendu');
            return;
        }
        $q = $this->pdo->prepare(
            "SELECT date_debut FROM location
             WHERE id_voiture = ? AND statut IN ('confirmee', 'en_cours') AND date_fin >= date('now')
             ORDER BY date_debut LIMIT 1"
        );
        $q->execute([$id]);
        $start = $q->fetchColumn();
        if ($start !== false) {
            $this->setStatus($id, $start <= date('Y-m-d') ? 'loue' : 'reserve');
            return;
        }
        if ($this->exists("SELECT 1 FROM vente WHERE id_voiture = ? AND statut = 'en_attente' LIMIT 1", [$id])
            || $this->exists("SELECT 1 FROM location WHERE id_voiture = ? AND statut = 'en_attente' LIMIT 1", [$id])) {
            $this->setStatus($id, 'reserve');
            return;
        }
        $this->setStatus($id, 'disponible');
    }

    /** Véhicules proposés dans les formulaires de vente / location. */
    public function bookable(array $actor): array
    {
        $this->authorization->requireRole($actor, 'vendeur');
        return $this->pdo->query(
            "SELECT v.id, v.modele, v.prix, v.matricule, m.nom AS marque
             FROM voiture v
             JOIN marque m ON m.id_marque = v.id_marque
             " . self::LAST_STATUS_JOIN . "
             WHERE v.archived_at IS NULL AND s.libelle = 'disponible'
             ORDER BY m.nom, v.modele"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    // ------------------------------------------------------------------
    //  Catalogue public
    // ------------------------------------------------------------------

    public function publicCatalog(array $filters, int $page = 1): array
    {
        $pageSize = 12;
        $page = max(1, $page);
        $where = ['v.archived_at IS NULL', "s.libelle = 'disponible'"];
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
             ' . self::LAST_STATUS_JOIN . '
             WHERE ' . $predicate
        );
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $query = $this->pdo->prepare(
            'SELECT v.id, v.detail, v.modele, v.prix, v.matricule, v.image, m.nom AS marque
             FROM voiture v
             JOIN marque m ON m.id_marque = v.id_marque
             ' . self::LAST_STATUS_JOIN . '
             WHERE ' . $predicate . '
             ORDER BY v.created_at DESC, v.id DESC
             LIMIT ? OFFSET ?'
        );
        foreach ($params as $i => $value) {
            $query->bindValue($i + 1, $value);
        }
        $query->bindValue(count($params) + 1, $pageSize, PDO::PARAM_INT);
        $query->bindValue(count($params) + 2, ($page - 1) * $pageSize, PDO::PARAM_INT);
        $query->execute();

        return [
            'vehicles'  => $query->fetchAll(PDO::FETCH_ASSOC),
            'brands'    => $this->brands(),
            'page'      => $page,
            'page_size' => $pageSize,
            'total'     => $total,
        ];
    }

    public function publicVehicle(int $id): ?array
    {
        $st = $this->pdo->prepare(
            "SELECT v.id, v.detail, v.modele, v.prix, v.matricule, v.image, m.nom AS marque
             FROM voiture v
             JOIN marque m ON m.id_marque = v.id_marque
             " . self::LAST_STATUS_JOIN . "
             WHERE v.id = ? AND v.archived_at IS NULL AND s.libelle = 'disponible'"
        );
        $st->execute([$id]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function brands(): array
    {
        return $this->pdo->query('SELECT id_marque, nom FROM marque ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC);
    }

    // ------------------------------------------------------------------
    //  Espace gestionnaire
    // ------------------------------------------------------------------

    /** Liste du gestionnaire, filtrable par statut (?status=disponible). */
    public function managerList(array $actor, array $filters = []): array
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $status = is_scalar($filters['status'] ?? null) ? trim((string)$filters['status']) : '';
        $where = '';
        $parameters = [];
        if ($status !== '') {
            $where = ' WHERE s.libelle = ?';
            $parameters[] = $status;
        }
        $q = $this->pdo->prepare(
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
        $q->execute($parameters);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    // ------------------------------------------------------------------
    //  Corbeille (administrateur) — ex-AdminService::trash/restore/delete
    // ------------------------------------------------------------------

    public function trash(array $actor): array
    {
        $this->authorization->requireRole($actor, 'admin');
        return $this->pdo->query(
            "SELECT v.id, v.modele, v.matricule, v.detail, v.prix, v.archived_at,
                    m.nom AS marque,
                    (SELECT COUNT(*) FROM vente x WHERE x.id_voiture = v.id) AS sales_count,
                    (SELECT COUNT(*) FROM location l WHERE l.id_voiture = v.id) AS rentals_count
             FROM voiture v
             JOIN marque m ON m.id_marque = v.id_marque
             WHERE v.archived_at IS NOT NULL
             ORDER BY v.archived_at DESC, v.id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function restore(array $actor, int $id): void
    {
        $this->authorization->requireRole($actor, 'admin');
        if ($id < 1) {
            throw new DomainException('Véhicule invalide.');
        }
        $this->transaction(function () use ($actor, $id): void {
            $q = $this->pdo->prepare('SELECT modele, archived_at FROM voiture WHERE id = ?');
            $q->execute([$id]);
            $vehicle = $q->fetch(PDO::FETCH_ASSOC);
            if (!$vehicle || $vehicle['archived_at'] === null) {
                throw new DomainException('Ce véhicule ne se trouve pas dans la corbeille.');
            }
            $active = $this->pdo->prepare(
                "SELECT
                    (SELECT COUNT(*) FROM vente WHERE id_voiture = ? AND statut IN ('en_attente', 'confirmee')) +
                    (SELECT COUNT(*) FROM location
                     WHERE id_voiture = ? AND statut IN ('en_attente', 'confirmee', 'en_cours'))"
            );
            $active->execute([$id, $id]);
            if ((int)$active->fetchColumn() > 0) {
                throw new DomainException('Une opération active empêche la restauration de ce véhicule.');
            }
            $this->pdo->prepare('UPDATE voiture SET archived_at = NULL WHERE id = ?')->execute([$id]);
            $this->audit->record($actor, 'restauration', 'voiture', $id, ['modele' => $vehicle['modele']]);
        });
    }

    public function deletePermanently(array $actor, int $id): void
    {
        $this->authorization->requireRole($actor, 'admin');
        if ($id < 1) {
            throw new DomainException('Véhicule invalide.');
        }
        $this->transaction(function () use ($actor, $id): void {
            $q = $this->pdo->prepare('SELECT modele, archived_at FROM voiture WHERE id = ?');
            $q->execute([$id]);
            $vehicle = $q->fetch(PDO::FETCH_ASSOC);
            if (!$vehicle || $vehicle['archived_at'] === null) {
                throw new DomainException('Seul un véhicule de la corbeille peut être supprimé définitivement.');
            }

            $this->pdo->prepare(
                'DELETE FROM paiement
                 WHERE id_vente IN (SELECT id FROM vente WHERE id_voiture = ?)
                    OR id_location IN (SELECT id FROM location WHERE id_voiture = ?)'
            )->execute([$id, $id]);
            $this->pdo->prepare('DELETE FROM location WHERE id_voiture = ?')->execute([$id]);
            $this->pdo->prepare('DELETE FROM vente WHERE id_voiture = ?')->execute([$id]);
            $this->pdo->prepare('DELETE FROM mouvement_vehicule WHERE id_voiture = ?')->execute([$id]);
            $this->pdo->prepare('DELETE FROM status_vehicule WHERE id_vehicule = ?')->execute([$id]);
            $this->pdo->prepare('DELETE FROM voiture WHERE id = ?')->execute([$id]);

            $this->audit->record($actor, 'suppression_definitive', 'voiture', $id, ['modele' => $vehicle['modele']]);
        });
    }

    public function statuses(): array
    {
        return $this->pdo->query('SELECT id_status, libelle FROM status ORDER BY id_status')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function save(array $actor, array $input): int
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $id    = (int)($input['id'] ?? 0);
        $brand = trim((string)($input['marque'] ?? ''));
        $model = trim((string)($input['modele'] ?? ''));
        $plate = strtoupper(trim((string)($input['matricule'] ?? '')));
        $price = filter_var($input['prix'] ?? null, FILTER_VALIDATE_FLOAT);

        if ($brand === '' || $model === '' || $plate === '' || $price === false || $price < 0) {
            throw new DomainException('Renseignez une marque, un modèle, une immatriculation et un prix valides.');
        }
        $detail = trim((string)($input['detail'] ?? '')) ?: null;

        try {
            return $this->transaction(function () use ($actor, $id, $brand, $model, $plate, $price, $detail): int {
                $q = $this->pdo->prepare('SELECT id_marque FROM marque WHERE nom = ? COLLATE NOCASE');
                $q->execute([$brand]);
                $brandId = $q->fetchColumn();
                if ($brandId === false) {
                    $this->pdo->prepare('INSERT INTO marque (nom) VALUES (?)')->execute([$brand]);
                    $brandId = (int)$this->pdo->lastInsertId();
                }

                if ($id > 0) {
                    $update = $this->pdo->prepare(
                        'UPDATE voiture SET detail = ?, id_marque = ?, modele = ?, prix = ?, matricule = ?
                         WHERE id = ? AND archived_at IS NULL'
                    );
                    $update->execute([$detail, (int)$brandId, $model, (float)$price, $plate, $id]);
                    if ($update->rowCount() === 0
                        && !$this->exists('SELECT 1 FROM voiture WHERE id = ? AND archived_at IS NULL', [$id])) {
                        throw new DomainException('Véhicule introuvable ou archivé.');
                    }
                    $savedId = $id;
                    $action  = 'modification';
                } else {
                    $this->pdo->prepare(
                        'INSERT INTO voiture (detail, id_marque, modele, prix, matricule) VALUES (?, ?, ?, ?, ?)'
                    )->execute([$detail, (int)$brandId, $model, (float)$price, $plate]);
                    $savedId = (int)$this->pdo->lastInsertId();
                    $action  = 'creation';
                    $this->setStatus($savedId, 'disponible');
                }
                $this->audit->record($actor, $action, 'voiture', $savedId, ['modele' => $model]);
                return $savedId;
            });
        } catch (PDOException $error) {
            if (str_contains($error->getMessage(), 'UNIQUE')) {
                throw new DomainException('Cette immatriculation est déjà attribuée à un véhicule.');
            }
            throw $error;
        }
    }

    public function changeStatus(array $actor, int $id, string $status): void
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        if ($id < 1 || !in_array($status, self::STATUSES, true)) {
            throw new DomainException('Statut de véhicule invalide.');
        }
        $this->transaction(function () use ($actor, $id, $status): void {
            if (!$this->exists('SELECT 1 FROM voiture WHERE id = ? AND archived_at IS NULL', [$id])) {
                throw new DomainException('Véhicule introuvable ou archivé.');
            }
            if ($status === 'disponible' && $this->hasActiveOperation($id, true)) {
                throw new DomainException('Ce véhicule est réservé, vendu ou fait encore l’objet d’une location.');
            }
            if ($status === 'vendu' && $this->hasActiveOperation($id, false)) {
                throw new DomainException('Une vente ou une location en attente/en cours empêche ce changement.');
            }
            $this->setStatus($id, $status);
            $this->audit->record($actor, 'changement_statut', 'voiture', $id, ['statut' => $status]);
        });
    }

    /** @return string 'archivé' ou 'supprimé' */
    public function removeOrArchive(array $actor, int $id): string
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        if ($id < 1) {
            throw new DomainException('Véhicule invalide.');
        }
        return $this->transaction(function () use ($actor, $id): string {
            $q = $this->pdo->prepare('SELECT modele, archived_at FROM voiture WHERE id = ?');
            $q->execute([$id]);
            $row = $q->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                throw new DomainException('Véhicule introuvable.');
            }
            if ($row['archived_at'] !== null) {
                throw new DomainException('Ce véhicule est déjà archivé.');
            }
            if ($this->hasActiveOperation($id, false)) {
                throw new DomainException('Terminez ou annulez les opérations en cours avant d’archiver ce véhicule.');
            }

            $h = $this->pdo->prepare(
                'SELECT (SELECT COUNT(*) FROM mouvement_vehicule WHERE id_voiture = ?) +
                        (SELECT COUNT(*) FROM location WHERE id_voiture = ?) +
                        (SELECT COUNT(*) FROM vente WHERE id_voiture = ?)'
            );
            $h->execute([$id, $id, $id]);

            if ((int)$h->fetchColumn() > 0) {
                $this->pdo->prepare("UPDATE voiture SET archived_at = datetime('now') WHERE id = ?")->execute([$id]);
                $result = 'archivé';
                $action = 'archivage';
            } else {
                $this->pdo->prepare('DELETE FROM voiture WHERE id = ?')->execute([$id]);
                $result = 'supprimé';
                $action = 'suppression';
            }
            $this->audit->record($actor, $action, 'voiture', $id, ['modele' => $row['modele']]);
            return $result;
        });
    }

    private function hasActiveOperation(int $vehicleId, bool $includeCompletedSales): bool
    {
        $saleStatuses = $includeCompletedSales ? "('en_attente', 'confirmee')" : "('en_attente')";
        $st = $this->pdo->prepare(
            "SELECT
                (SELECT COUNT(*) FROM vente WHERE id_voiture = ? AND statut IN {$saleStatuses}) +
                (SELECT COUNT(*) FROM location
                 WHERE id_voiture = ?
                   AND (statut = 'en_attente'
                        OR (statut IN ('confirmee', 'en_cours') AND date_fin >= date('now'))))"
        );
        $st->execute([$vehicleId, $vehicleId]);
        return (int)$st->fetchColumn() > 0;
    }
}
