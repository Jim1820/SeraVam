<?php
/** Remplace UserRepository + UserService + AdminService (partie utilisateurs). */
final class UserModel extends BaseModel
{
    private const ASSIGNABLE_ROLES = ['admin', 'gestionnaire', 'vendeur'];

    // ------------------------------------------------------------------
    //  Lecture / écriture de base (ex-UserRepository)
    // ------------------------------------------------------------------

    public function findById(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT u.*, r.libelle AS role
             FROM users u
             LEFT JOIN role r ON r.id_role = u.id_role
             WHERE u.email = ? LIMIT 1'
        );
        $st->execute([$email]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function emailExists(string $email): bool
    {
        return $this->findByEmail($email) !== null;
    }

    /**
     * Crée un compte INACTIF (à activer par un admin). Rôle par défaut : 'vendeur'.
     * (L'ancien DEFAULT_ROLE_ID = 7 n'existe pas dans la base : clé étrangère violée.)
     */
    public function create($nom, $prenom, $email, $hash, $telephone): int
    {
        $st = $this->pdo->prepare(
            "INSERT INTO users (nom, prenom, email, telephone, password_hash, id_role, is_active)
             VALUES (?, ?, ?, ?, ?, (SELECT id_role FROM role WHERE libelle = 'vendeur'), 0)"
        );
        $st->execute([$nom, $prenom, $email, $telephone ?: null, $hash]);
        return (int)$this->pdo->lastInsertId();
    }

    public function markEmailVerified(int $userId): void
    {
        $this->pdo->prepare(
            "UPDATE users SET email_verified_at = COALESCE(email_verified_at, datetime('now')) WHERE id = ?"
        )->execute([$userId]);
    }

    public function updatePassword(int $id, string $hash): void
    {
        $this->pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $id]);
    }

    // ------------------------------------------------------------------
    //  Profil (ex-UserService)
    // ------------------------------------------------------------------

    public function getProfile(int $id): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT u.id, u.nom, u.prenom, u.email, u.telephone, u.created_at,
                    u.email_verified_at, u.is_active, u.id_role, r.libelle AS role_nom
             FROM users u
             JOIN role r ON r.id_role = u.id_role
             WHERE u.id = ? LIMIT 1'
        );
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    /** @return array{ok:bool,errors:array,values:array} */
    public function updateProfile(int $id, array $in): array
    {
        $v = [
            'nom'       => trim((string)($in['nom'] ?? '')),
            'prenom'    => trim((string)($in['prenom'] ?? '')),
            'telephone' => trim((string)($in['telephone'] ?? '')),
        ];
        $err = [];
        if ($v['nom'] === '' || mb_strlen($v['nom']) > 100) {
            $err['nom'] = 'Le nom est requis (100 caractères max).';
        }
        if ($v['prenom'] === '' || mb_strlen($v['prenom']) > 100) {
            $err['prenom'] = 'Le prénom est requis (100 caractères max).';
        }
        if ($v['telephone'] !== '' && !preg_match('/^\+?[0-9 .\-]{7,20}$/', $v['telephone'])) {
            $err['telephone'] = 'Numéro de téléphone invalide.';
        }
        if (!$err) {
            $this->pdo->prepare('UPDATE users SET nom = ?, prenom = ?, telephone = ? WHERE id = ?')
                ->execute([$v['nom'], $v['prenom'], $v['telephone'] ?: null, $id]);
        }
        return ['ok' => !$err, 'errors' => $err, 'values' => $v];
    }

    /** @return array{ok:bool,errors:array} */
    public function changePassword(int $id, string $current, string $new, string $confirm): array
    {
        $err = [];
        $user = $this->findById($id);
        if (!$user || !password_verify($current, $user['password_hash'])) {
            $err['current_password'] = 'Mot de passe actuel incorrect.';
        }
        if (strlen($new) < 10 || !preg_match('/[A-Z]/', $new) || !preg_match('/[a-z]/', $new) || !preg_match('/\d/', $new)) {
            $err['new_password'] = '10 caractères min., avec majuscule, minuscule et chiffre.';
        } elseif ($new === $current) {
            $err['new_password'] = 'Le nouveau mot de passe doit être différent de l’ancien.';
        }
        if ($new !== $confirm) {
            $err['confirm_password'] = 'La confirmation ne correspond pas.';
        }
        if (!$err) {
            $this->updatePassword($id, password_hash($new, PASSWORD_DEFAULT));
        }
        return ['ok' => !$err, 'errors' => $err];
    }

    // ------------------------------------------------------------------
    //  Préférences (langue, notifications) — ex-UserService/UserRepository
    // ------------------------------------------------------------------

    /** @return array{language:string,notifications_enabled:int} */
    public function getPreferences(int $id): array
    {
        $this->ensurePreferencesTable();
        $st = $this->pdo->prepare(
            'SELECT language, notifications_enabled FROM user_preferences WHERE id_user = ?'
        );
        $st->execute([$id]);
        $preferences = $st->fetch(PDO::FETCH_ASSOC);
        return $preferences ?: ['language' => 'fr', 'notifications_enabled' => 1];
    }

    /** @return array{language:string,notifications_enabled:int} valeurs réellement enregistrées */
    public function updatePreferences(int $id, array $input): array
    {
        $language = (string)($input['language'] ?? 'fr');
        if (!in_array($language, ['fr', 'mg'], true)) {
            $language = 'fr';
        }
        $notifications = ($input['notifications_enabled'] ?? '') === '1';

        $this->ensurePreferencesTable();
        $this->pdo->prepare(
            "INSERT INTO user_preferences (id_user, language, notifications_enabled, updated_at)
             VALUES (?, ?, ?, datetime('now'))
             ON CONFLICT(id_user) DO UPDATE SET
                 language = excluded.language,
                 notifications_enabled = excluded.notifications_enabled,
                 updated_at = datetime('now')"
        )->execute([$id, $language, $notifications ? 1 : 0]);

        return ['language' => $language, 'notifications_enabled' => $notifications ? 1 : 0];
    }

    /** Sans effet si la table existe déjà (cas normal) ; évite une erreur sur une base ancienne. */
    private function ensurePreferencesTable(): void
    {
        $this->pdo->exec(
            "CREATE TABLE IF NOT EXISTS user_preferences (
                id_user               INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
                language              TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'mg')),
                notifications_enabled INTEGER NOT NULL DEFAULT 1,
                updated_at            TEXT NOT NULL DEFAULT (datetime('now'))
             )"
        );
    }

    // ------------------------------------------------------------------
    //  Administration (ex-AdminService)
    // ------------------------------------------------------------------

    public function usersAndRoles(array $actor, array $filters = []): array
    {
        $this->authorization->requireRole($actor, 'admin');

        $rawSearch  = $filters['q'] ?? '';
        $search     = is_scalar($rawSearch) ? trim((string)$rawSearch) : '';
        $rawRole    = $filters['role'] ?? '';
        $roleFilter = is_scalar($rawRole) ? trim((string)$rawRole) : '';
        if (!in_array($roleFilter, self::ASSIGNABLE_ROLES, true)) {
            $roleFilter = '';
        }
        $rawPage  = filter_var($filters['page'] ?? 1, FILTER_VALIDATE_INT);
        $page     = $rawPage === false ? 1 : max(1, (int)$rawPage);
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

        $count = $this->pdo->prepare('SELECT COUNT(*) FROM users u JOIN role r ON r.id_role = u.id_role' . $where);
        $count->execute($parameters);
        $total      = (int)$count->fetchColumn();
        $totalPages = max(1, (int)ceil($total / $pageSize));
        $page       = min($page, $totalPages);

        $query = $this->pdo->prepare(
            'SELECT u.id, u.nom, u.prenom, u.email, u.telephone,
                    u.created_at, u.is_active, r.libelle AS role
             FROM users u
             JOIN role r ON r.id_role = u.id_role' . $where . '
             ORDER BY u.id DESC
             LIMIT ? OFFSET ?'
        );
        foreach ($parameters as $i => $value) {
            $query->bindValue($i + 1, $value);
        }
        $query->bindValue(count($parameters) + 1, $pageSize, PDO::PARAM_INT);
        $query->bindValue(count($parameters) + 2, ($page - 1) * $pageSize, PDO::PARAM_INT);
        $query->execute();

        $roles = $this->pdo->query(
            "SELECT id_role, libelle FROM role
             WHERE libelle IN ('admin', 'gestionnaire', 'vendeur')
             ORDER BY CASE libelle WHEN 'admin' THEN 1 WHEN 'gestionnaire' THEN 2 ELSE 3 END"
        )->fetchAll(PDO::FETCH_ASSOC);

        return [
            'users'      => $query->fetchAll(PDO::FETCH_ASSOC),
            'roles'      => $roles,
            'filters'    => ['q' => $search, 'role' => $roleFilter],
            'pagination' => ['page' => $page, 'per_page' => $pageSize, 'total' => $total, 'pages' => $totalPages],
        ];
    }

    public function updateRole(array $actor, int $userId, int $roleId): void
    {
        $this->authorization->requireRole($actor, 'admin');
        if ($userId < 1 || $roleId < 1) {
            throw new DomainException('Sélectionnez un compte et un rôle valides.');
        }

        $this->transaction(function () use ($actor, $userId, $roleId): void {
            $q = $this->pdo->prepare(
                'SELECT u.id, u.id_role, r.libelle AS role
                 FROM users u JOIN role r ON r.id_role = u.id_role
                 WHERE u.id = ?'
            );
            $q->execute([$userId]);
            $target = $q->fetch(PDO::FETCH_ASSOC);
            if (!$target) {
                throw new DomainException('Ce compte utilisateur est introuvable.');
            }

            $r = $this->pdo->prepare(
                "SELECT id_role, libelle FROM role
                 WHERE id_role = ? AND libelle IN ('admin', 'gestionnaire', 'vendeur')"
            );
            $r->execute([$roleId]);
            $newRole = $r->fetch(PDO::FETCH_ASSOC);
            if (!$newRole) {
                throw new DomainException('Le rôle sélectionné est invalide.');
            }

            if ((int)$actor['id'] === $userId && $target['role'] !== $newRole['libelle']) {
                throw new DomainException('Vous ne pouvez pas modifier votre propre rôle.');
            }
            if ($target['role'] === 'admin' && $newRole['libelle'] !== 'admin' && $this->activeAdmins() <= 1) {
                throw new DomainException('Il doit rester au moins un administrateur.');
            }

            $this->pdo->prepare('UPDATE users SET id_role = ? WHERE id = ?')
                ->execute([(int)$newRole['id_role'], $userId]);
            $this->audit->record($actor, 'changement_role', 'utilisateur', $userId, [
                'ancien_role'  => $target['role'],
                'nouveau_role' => $newRole['libelle'],
            ]);
        });
    }

    public function setActive(array $actor, int $userId, bool $isActive): void
    {
        $this->authorization->requireRole($actor, 'admin');
        if ($userId < 1) {
            throw new DomainException('Sélectionnez un compte valide.');
        }
        if ((int)$actor['id'] === $userId && !$isActive) {
            throw new DomainException('Vous ne pouvez pas désactiver votre propre compte.');
        }

        $this->transaction(function () use ($actor, $userId, $isActive): void {
            $q = $this->pdo->prepare(
                'SELECT u.id, u.is_active, r.libelle AS role
                 FROM users u JOIN role r ON r.id_role = u.id_role
                 WHERE u.id = ?'
            );
            $q->execute([$userId]);
            $target = $q->fetch(PDO::FETCH_ASSOC);
            if (!$target) {
                throw new DomainException('Ce compte utilisateur est introuvable.');
            }
            if (!$isActive && $target['role'] === 'admin' && (bool)$target['is_active'] && $this->activeAdmins() <= 1) {
                throw new DomainException('Il doit rester au moins un administrateur actif.');
            }

            $this->pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?')
                ->execute([$isActive ? 1 : 0, $userId]);
            $this->audit->record($actor, $isActive ? 'activation_compte' : 'desactivation_compte', 'utilisateur', $userId);
        });
    }

    private function activeAdmins(): int
    {
        return (int)$this->pdo->query(
            "SELECT COUNT(*) FROM users u JOIN role r ON r.id_role = u.id_role
             WHERE r.libelle = 'admin' AND u.is_active = 1"
        )->fetchColumn();
    }
}
