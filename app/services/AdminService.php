<?php
class AdminService
{
    private AuthorizationService $authorization;
    private AuditService $audit;

    public function __construct(private PDO $pdo)
    {
        $this->authorization = new AuthorizationService($pdo);
        $this->audit = new AuditService($pdo);
    }

    public function dashboardStats(array $actor, array $filters = []): array
    {
        $this->authorization->requireRole($actor, 'admin');

        $stats = [
            'users' => (int)$this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'vehicles' => (int)$this->pdo->query('SELECT COUNT(*) FROM voiture')->fetchColumn(),
            'rentals' => (int)$this->pdo->query('SELECT COUNT(*) FROM location')->fetchColumn(),
            'sales' => (int)$this->pdo->query('SELECT COUNT(*) FROM vente')->fetchColumn(),
            'confirmed_sales' => (int)$this->pdo->query(
                "SELECT COUNT(*) FROM vente WHERE statut = 'confirmee'"
            )->fetchColumn(),
            'pending_sales' => (int)$this->pdo->query(
                "SELECT COUNT(*) FROM vente WHERE statut = 'en_attente'"
            )->fetchColumn(),
            'sales_revenue' => (float)$this->pdo->query(
                "SELECT COALESCE(SUM(prix_vente - montant_remise), 0)
                 FROM vente WHERE statut = 'confirmee'"
            )->fetchColumn(),
            'sales_payments' => (float)$this->pdo->query(
                "SELECT COALESCE(SUM(montant), 0)
                 FROM paiement WHERE id_vente IS NOT NULL AND statut = 'paye'"
            )->fetchColumn(),
        ];

        return array_merge(
            $stats,
            (new BusinessService($this->pdo))->dashboardActivityStats($actor, $filters)
        );
    }

    public function usersAndRoles(array $actor, array $filters = []): array
    {
        $this->authorization->requireRole($actor, 'admin');

        $rawSearch = $filters['q'] ?? '';
        $search = is_scalar($rawSearch) ? trim((string)$rawSearch) : '';
        $rawRole = $filters['role'] ?? '';
        $roleFilter = is_scalar($rawRole) ? trim((string)$rawRole) : '';
        $allowedRoles = ['admin', 'gestionnaire', 'vendeur'];
        if (!in_array($roleFilter, $allowedRoles, true)) {
            $roleFilter = '';
        }

        $rawPage = filter_var($filters['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = $rawPage === false ? 1 : max(1, (int)$rawPage);
        $pageSize = 10;

        $conditions = [];
        $parameters = [];
        if ($search !== '') {
            $conditions[] = '(u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ? OR COALESCE(u.telephone, \'\') LIKE ?)';
            $term = '%' . $search . '%';
            array_push($parameters, $term, $term, $term, $term);
        }
        if ($roleFilter !== '') {
            $conditions[] = 'r.libelle = ?';
            $parameters[] = $roleFilter;
        }
        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

        $count = $this->pdo->prepare(
            'SELECT COUNT(*) FROM users u JOIN role r ON r.id_role = u.id_role' . $where
        );
        $count->execute($parameters);
        $total = (int)$count->fetchColumn();
        $totalPages = max(1, (int)ceil($total / $pageSize));
        $page = min($page, $totalPages);

        $query = $this->pdo->prepare(
            'SELECT u.id, u.nom, u.prenom, u.email, u.telephone,
                    u.created_at, u.is_active, r.libelle AS role
             FROM users u
             JOIN role r ON r.id_role = u.id_role' . $where . '
             ORDER BY u.id DESC
             LIMIT ? OFFSET ?'
        );
        foreach ($parameters as $index => $value) {
            $query->bindValue($index + 1, $value);
        }
        $query->bindValue(count($parameters) + 1, $pageSize, PDO::PARAM_INT);
        $query->bindValue(count($parameters) + 2, ($page - 1) * $pageSize, PDO::PARAM_INT);
        $query->execute();
        $users = $query->fetchAll(PDO::FETCH_ASSOC);

        $roles = $this->pdo->query(
            "SELECT id_role, libelle FROM role
             WHERE libelle IN ('admin', 'gestionnaire', 'vendeur')
             ORDER BY CASE libelle
                 WHEN 'admin' THEN 1
                 WHEN 'gestionnaire' THEN 2
                 ELSE 3
             END"
        )->fetchAll(PDO::FETCH_ASSOC);

        return [
            'users' => $users,
            'roles' => $roles,
            'filters' => ['q' => $search, 'role' => $roleFilter],
            'pagination' => [
                'page' => $page,
                'per_page' => $pageSize,
                'total' => $total,
                'pages' => $totalPages,
            ],
        ];
    }

public function journal(array $actor, array $filters = []): array
{
    $this->authorization->requireRole($actor, 'admin');
    $action = is_scalar($filters['action'] ?? null) ? trim((string)$filters['action']) : '';
    $userId = filter_var($filters['user_id'] ?? '', FILTER_VALIDATE_INT);
    $userId = $userId === false ? 0 : (int)$userId;
    $start = is_scalar($filters['date_debut'] ?? null) ? trim((string)$filters['date_debut']) : '';
    $end = is_scalar($filters['date_fin'] ?? null) ? trim((string)$filters['date_fin']) : '';
    $page = filter_var($filters['page'] ?? 1, FILTER_VALIDATE_INT);
    $page = $page === false ? 1 : max(1, (int)$page);
    $pageSize = 20;

    $conditions = [];
    $parameters = [];
    if ($action !== '') {
        $conditions[] = 'j.action = ?';
        $parameters[] = $action;
    }
    if ($userId > 0) {
        $conditions[] = 'j.id_user = ?';
        $parameters[] = $userId;
    }
    if ($start !== '') {
        $conditions[] = 'date(j.created_at) >= ?';
        $parameters[] = $start;
    }
    if ($end !== '') {
        $conditions[] = 'date(j.created_at) <= ?';
        $parameters[] = $end;
    }
    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

    $count = $this->pdo->prepare('SELECT COUNT(*) FROM journal_actions j' . $where);
    $count->execute($parameters);
    $total = (int)$count->fetchColumn();
    $pages = max(1, (int)ceil($total / $pageSize));
    $page = min($page, $pages);

    $query = $this->pdo->prepare(
        'SELECT j.id, j.action, j.entite, j.entite_id, j.details, j.created_at,
                u.prenom, u.nom, u.email
         FROM journal_actions j
         LEFT JOIN users u ON u.id = j.id_user' . $where . '
         ORDER BY j.id DESC LIMIT ? OFFSET ?'
    );
    foreach ($parameters as $index => $value) {
        $query->bindValue($index + 1, $value);
    }
    $offset = ($page - 1) * $pageSize;
    $query->bindValue(count($parameters) + 1, $pageSize, PDO::PARAM_INT);
    $query->bindValue(count($parameters) + 2, $offset, PDO::PARAM_INT);
    $query->execute();

    $actions = $this->pdo->query(
        'SELECT DISTINCT action FROM journal_actions ORDER BY action'
    )->fetchAll(PDO::FETCH_COLUMN);
    $users = $this->pdo->query(
        'SELECT u.id, u.nom, u.prenom, u.email
         FROM users u WHERE EXISTS (
             SELECT 1 FROM journal_actions j WHERE j.id_user = u.id
         ) ORDER BY u.nom, u.prenom'
    )->fetchAll(PDO::FETCH_ASSOC);

    return [
        'entries' => $query->fetchAll(PDO::FETCH_ASSOC),
        'actions' => $actions,
        'users' => $users,
        'filters' => [
            'action' => $action,
            'user_id' => $userId,
            'date_debut' => $start,
            'date_fin' => $end,
        ],
        'pagination' => [
            'page' => $page,
            'per_page' => $pageSize,
            'total' => $total,
            'pages' => $pages,
        ],
    ];
}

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

public function restoreVehicle(array $actor, int $vehicleId): void
{
    $this->authorization->requireRole($actor, 'admin');
    if ($vehicleId < 1) {
        throw new DomainException('Véhicule invalide.');
    }
    $this->pdo->beginTransaction();
    try {
        $check = $this->pdo->prepare(
            'SELECT modele, archived_at FROM voiture WHERE id = ?'
        );
        $check->execute([$vehicleId]);
        $vehicle = $check->fetch(PDO::FETCH_ASSOC);
        if (!$vehicle || $vehicle['archived_at'] === null) {
            throw new DomainException('Ce véhicule ne se trouve pas dans la corbeille.');
        }
        $active = $this->pdo->prepare(
            "SELECT
                (SELECT COUNT(*) FROM vente WHERE id_voiture = ? AND statut IN ('en_attente', 'confirmee')) +
                (SELECT COUNT(*) FROM location
                 WHERE id_voiture = ? AND statut IN ('en_attente', 'confirmee', 'en_cours'))"
        );
        $active->execute([$vehicleId, $vehicleId]);
        if ((int)$active->fetchColumn() > 0) {
            throw new DomainException('Une opération active empêche la restauration de ce véhicule.');
        }
        $restore = $this->pdo->prepare('UPDATE voiture SET archived_at = NULL WHERE id = ?');
        $restore->execute([$vehicleId]);
        $this->audit->record($actor, 'restauration', 'voiture', $vehicleId, [
            'modele' => $vehicle['modele'],
        ]);
        $this->pdo->commit();
    } catch (Throwable $error) {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
        throw $error;
    }
}

public function permanentlyDeleteVehicle(array $actor, int $vehicleId): void
{
    $this->authorization->requireRole($actor, 'admin');
    if ($vehicleId < 1) {
        throw new DomainException('Véhicule invalide.');
    }
    $this->pdo->beginTransaction();
    try {
        $check = $this->pdo->prepare(
            'SELECT modele, archived_at FROM voiture WHERE id = ?'
        );
        $check->execute([$vehicleId]);
        $vehicle = $check->fetch(PDO::FETCH_ASSOC);
        if (!$vehicle || $vehicle['archived_at'] === null) {
            throw new DomainException('Seul un véhicule de la corbeille peut être supprimé définitivement.');
        }

        $deletePayments = $this->pdo->prepare(
            'DELETE FROM paiement
             WHERE id_vente IN (SELECT id FROM vente WHERE id_voiture = ?)
                OR id_location IN (SELECT id FROM location WHERE id_voiture = ?)'
        );
        $deletePayments->execute([$vehicleId, $vehicleId]);
        $this->pdo->prepare('DELETE FROM location WHERE id_voiture = ?')->execute([$vehicleId]);
        $this->pdo->prepare('DELETE FROM vente WHERE id_voiture = ?')->execute([$vehicleId]);
        $this->pdo->prepare('DELETE FROM mouvement_vehicule WHERE id_voiture = ?')->execute([$vehicleId]);
        $this->pdo->prepare('DELETE FROM status_vehicule WHERE id_vehicule = ?')->execute([$vehicleId]);
        $this->pdo->prepare('DELETE FROM voiture WHERE id = ?')->execute([$vehicleId]);

        $this->audit->record($actor, 'suppression_definitive', 'voiture', $vehicleId, [
            'modele' => $vehicle['modele'],
        ]);
        $this->pdo->commit();
    } catch (Throwable $error) {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
        throw $error;
    }
}

    public function updateUserRole(array $actor, int $userId, int $roleId): void
    {
        $this->authorization->requireRole($actor, 'admin');

        if ($userId < 1 || $roleId < 1) {
            throw new DomainException('Sélectionnez un compte et un rôle valides.');
        }

        $this->pdo->beginTransaction();
        try {
            $userQuery = $this->pdo->prepare(
                'SELECT u.id, u.id_role, r.libelle AS role
                 FROM users u
                 JOIN role r ON r.id_role = u.id_role
                 WHERE u.id = ?'
            );
            $userQuery->execute([$userId]);
            $target = $userQuery->fetch(PDO::FETCH_ASSOC);
            if (!$target) {
                throw new DomainException('Ce compte utilisateur est introuvable.');
            }

            $newRole = $this->findAssignableRole($roleId);

            if ((int)$actor['id'] === $userId && $target['role'] !== $newRole['libelle']) {
                throw new DomainException('Vous ne pouvez pas modifier votre propre rôle.');
            }

            if ($target['role'] === 'admin' && $newRole['libelle'] !== 'admin') {
                $adminCount = (int)$this->pdo->query(
                    "SELECT COUNT(*) FROM users u
                     JOIN role r ON r.id_role = u.id_role
                     WHERE r.libelle = 'admin' AND u.is_active = 1"
                )->fetchColumn();
                if ($adminCount <= 1) {
                    throw new DomainException('Il doit rester au moins un administrateur.');
                }
            }

            $update = $this->pdo->prepare('UPDATE users SET id_role = ? WHERE id = ?');
            $update->execute([(int)$newRole['id_role'], $userId]);
            $this->audit->record($actor, 'changement_role', 'utilisateur', $userId, [
                'ancien_role' => $target['role'],
                'nouveau_role' => $newRole['libelle'],
            ]);
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function setUserActive(array $actor, int $userId, bool $isActive): void
    {
        $this->authorization->requireRole($actor, 'admin');
        if ($userId < 1) {
            throw new DomainException('Sélectionnez un compte valide.');
        }
        if ((int)$actor['id'] === $userId && !$isActive) {
            throw new DomainException('Vous ne pouvez pas désactiver votre propre compte.');
        }

        $this->pdo->beginTransaction();
        try {
            $query = $this->pdo->prepare(
                'SELECT u.id, u.is_active, r.libelle AS role
                 FROM users u JOIN role r ON r.id_role = u.id_role
                 WHERE u.id = ?'
            );
            $query->execute([$userId]);
            $target = $query->fetch(PDO::FETCH_ASSOC);
            if (!$target) {
                throw new DomainException('Ce compte utilisateur est introuvable.');
            }

            if (!$isActive && $target['role'] === 'admin' && (bool)$target['is_active']) {
                $activeAdmins = (int)$this->pdo->query(
                    "SELECT COUNT(*) FROM users u
                     JOIN role r ON r.id_role = u.id_role
                     WHERE r.libelle = 'admin' AND u.is_active = 1"
                )->fetchColumn();
                if ($activeAdmins <= 1) {
                    throw new DomainException('Il doit rester au moins un administrateur actif.');
                }
            }

            $update = $this->pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?');
            $update->execute([$isActive ? 1 : 0, $userId]);
            $this->audit->record($actor, $isActive ? 'activation_compte' : 'desactivation_compte', 'utilisateur', $userId);
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    private function findAssignableRole(int $roleId): array
    {
        $query = $this->pdo->prepare(
            "SELECT id_role, libelle FROM role
             WHERE id_role = ? AND libelle IN ('admin', 'gestionnaire', 'vendeur')"
        );
        $query->execute([$roleId]);
        $role = $query->fetch(PDO::FETCH_ASSOC);
        if (!$role) {
            throw new DomainException('Le rôle sélectionné est invalide.');
        }
        return $role;
    }
}
