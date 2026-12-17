<?php
class AdminController
{
    public static function dashboard(): void
    {
        $user = require_role('admin');
        $filters = (array)Flight::request()->query->getData();
        $model = new RapportModel(Flight::db());
        $flash = null;
        try {
            $stats = $model->adminStats($user, $filters);
        } catch (DomainException $error) {
            // Période invalide : on retombe sur la période par défaut et on prévient.
            $stats = $model->adminStats($user);
            $flash = ['type' => 'danger', 'message' => $error->getMessage()];
        }
        Flight::render('admin/dashboard', [
            'user'  => $user,
            'stats' => $stats,
            'flash' => $flash,
        ]);
    }

    public static function history(): void
    {
        $user = require_role('admin');
        Flight::render('admin/history', [
            'user'    => $user,
            'entries' => (new AuditModel(Flight::db()))->recent($user, true),
        ]);
    }

    public static function historyEntryDetails(string $id): void
    {
        $user = require_role('admin');
        $entryId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $details = $entryId === false
            ? null
            : (new AuditModel(Flight::db()))->adminEntryDetails($user, $entryId);

        if ($details === null) {
            Flight::halt(404, 'Entrée d’historique introuvable.');
            return;
        }
        Flight::json($details);
    }

    // ------------------------------------------------------------------
    //  Journal des actions
    // ------------------------------------------------------------------

    public static function journal(): void
    {
        $user = require_role('admin');
        $filters = (array)Flight::request()->query->getData();
        $data = (new AuditModel(Flight::db()))->journal($user, $filters);
        $data['user'] = $user;
        Flight::render('admin/journal', $data);
    }

    // ------------------------------------------------------------------
    //  Corbeille (véhicules archivés)
    // ------------------------------------------------------------------

    public static function trash(): void
    {
        $user = require_role('admin');
        Flight::render('admin/trash', [
            'user'     => $user,
            'vehicles' => (new VoitureModel(Flight::db()))->trash($user),
            'flash'    => $_SESSION['admin_flash'] ?? null,
        ]);
        unset($_SESSION['admin_flash']);
    }

    public static function restoreVehicle(): void
    {
        self::run('/admin/trash/restore', '/admin/trash', 'Le véhicule a été restauré.',
            function (array $user, array $data): void {
                (new VoitureModel(Flight::db()))->restore($user, (int)($data['vehicle_id'] ?? 0));
            });
    }

    public static function permanentlyDeleteVehicle(): void
    {
        self::run('/admin/trash/delete', '/admin/trash', 'Le véhicule a été supprimé définitivement.',
            function (array $user, array $data): void {
                (new VoitureModel(Flight::db()))->deletePermanently($user, (int)($data['vehicle_id'] ?? 0));
            });
    }

    // ------------------------------------------------------------------
    //  Utilisateurs
    // ------------------------------------------------------------------

    public static function users(): void
    {
        $user = require_role('admin');
        $filters = (array)Flight::request()->query->getData();
        $data = (new UserModel(Flight::db()))->usersAndRoles($user, $filters);
        $data['user'] = $user;
        $data['flash'] = $_SESSION['admin_flash'] ?? null;
        unset($_SESSION['admin_flash']);

        Flight::render('admin/users', $data);
    }

    public static function updateRole(): void
    {
        self::run('/admin/users/role', '/admin/users', 'Le rôle du compte a été mis à jour.',
            function (array $user, array $data): void {
                (new UserModel(Flight::db()))->updateRole(
                    $user,
                    (int)($data['user_id'] ?? 0),
                    (int)($data['role_id'] ?? 0)
                );
            });
    }

    public static function updateStatus(): void
    {
        self::run('/admin/users/status', '/admin/users', 'L’état du compte a été mis à jour.',
            function (array $user, array $data): void {
                (new UserModel(Flight::db()))->setActive(
                    $user,
                    (int)($data['user_id'] ?? 0),
                    ($data['is_active'] ?? '') === '1'
                );
            });
    }

    // ------------------------------------------------------------------
    //  Outils internes
    // ------------------------------------------------------------------

    /**
     * Action POST d'administration : idempotence (request_id) + CSRF + message flash + redirection.
     * $route sert de clé d'idempotence ; $redirect est la page de retour.
     */
    private static function run(string $route, string $redirect, string $successMessage, callable $action): void
    {
        $user = require_role('admin');
        $data = (array)Flight::request()->data->getData();
        $requestId = trim((string)($data['request_id'] ?? ''));
        $idempotency = new IdempotencyModel(Flight::db());
        if ($requestId !== '' && $idempotency->alreadyUsed($requestId, (int)$user['id'], $route)) {
            self::flash('success', 'Cette action a déjà été enregistrée.');
            Flight::redirect($redirect);
            return;
        }

        if (!Csrf::check($data['_csrf'] ?? null)) {
            self::flash('danger', 'Session expirée. Rechargez la page puis réessayez.');
        } else {
            try {
                $action($user, $data);
                $idempotency->record($requestId, (int)$user['id'], $route);
                self::flash('success', $successMessage);
            } catch (DomainException $error) {
                self::flash('danger', $error->getMessage());
            }
        }
        Flight::redirect($redirect);
    }

    private static function flash(string $type, string $message): void
    {
        $_SESSION['admin_flash'] = ['type' => $type, 'message' => $message];
    }
}
