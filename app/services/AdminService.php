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
