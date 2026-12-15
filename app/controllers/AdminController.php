<?php
class AdminController
{
    private static function service(): AdminService
    {
        return new AdminService(Flight::db());
    }

    public static function dashboard(): void
    {
        $user = require_role('admin');
        $filters = (array)Flight::request()->query->getData();
        $flash = null;
        try {
            $stats = self::service()->dashboardStats($user, $filters);
        } catch (DomainException $error) {
            $stats = self::service()->dashboardStats($user);
            $flash = ['type' => 'danger', 'message' => $error->getMessage()];
        }
        Flight::render('admin/dashboard', [
            'user' => $user,
            'stats' => $stats,
            'flash' => $flash,
        ]);
    }

    public static function history(): void
    {
        $user = require_role('admin');
        Flight::render('admin/history', [
            'user' => $user,
            'entries' => (new AuditService(Flight::db()))->recent($user, true),
        ]);
    }

    public static function historyEntryDetails(string $id): void
    {
        $user = require_role('admin');
        $entryId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $details = $entryId === false
            ? null
            : (new AuditService(Flight::db()))->adminEntryDetails($user, $entryId);

        if ($details === null) {
            Flight::halt(404, 'Entrée d’historique introuvable.');
            return;
        }

        Flight::json($details);
    }

    public static function journal(): void
    {
        $user = require_role('admin');
        $filters = (array)Flight::request()->query->getData();
        $data = self::service()->journal($user, $filters);
        $data['user'] = $user;
        Flight::render('admin/journal', $data);
    }

    public static function trash(): void
    {
        $user = require_role('admin');
        Flight::render('admin/trash', [
            'user' => $user,
            'vehicles' => self::service()->trash($user),
            'flash' => $_SESSION['admin_flash'] ?? null,
        ]);
        unset($_SESSION['admin_flash']);
    }

    public static function restoreVehicle(): void
    {
        $user = require_role('admin');
        $data = (array)Flight::request()->data->getData();
        $requestId = trim((string)($data['request_id'] ?? ''));
        $idempotency = new IdempotencyService(Flight::db());
        if ($requestId !== '' && $idempotency->alreadyUsed($requestId, (int)$user['id'], '/admin/trash/restore')) {
            self::flash('success', 'Cette action a déjà été enregistrée.');
            Flight::redirect('/admin/trash');
            return;
        }
        if (!Csrf::check($data['_csrf'] ?? null)) {
            self::flash('danger', 'Session expirée. Rechargez la page puis réessayez.');
        } else {
            try {
                self::service()->restoreVehicle($user, (int)($data['vehicle_id'] ?? 0));
                $idempotency->record($requestId, (int)$user['id'], '/admin/trash/restore');
                self::flash('success', 'Le véhicule a été restauré.');
            } catch (DomainException $error) {
                self::flash('danger', $error->getMessage());
            }
        }
        Flight::redirect('/admin/trash');
    }

    public static function permanentlyDeleteVehicle(): void
    {
        $user = require_role('admin');
        $data = (array)Flight::request()->data->getData();
        $requestId = trim((string)($data['request_id'] ?? ''));
        $idempotency = new IdempotencyService(Flight::db());
        if ($requestId !== '' && $idempotency->alreadyUsed($requestId, (int)$user['id'], '/admin/trash/delete')) {
            self::flash('success', 'Cette action a déjà été enregistrée.');
            Flight::redirect('/admin/trash');
            return;
        }
        if (!Csrf::check($data['_csrf'] ?? null)) {
            self::flash('danger', 'Session expirée. Rechargez la page puis réessayez.');
        } else {
            try {
                self::service()->permanentlyDeleteVehicle($user, (int)($data['vehicle_id'] ?? 0));
                $idempotency->record($requestId, (int)$user['id'], '/admin/trash/delete');
                self::flash('success', 'Le véhicule a été supprimé définitivement.');
            } catch (DomainException $error) {
                self::flash('danger', $error->getMessage());
            }
        }
        Flight::redirect('/admin/trash');
    }

    public static function users(): void
    {
        $user = require_role('admin');
        $filters = (array)Flight::request()->query->getData();
        $data = self::service()->usersAndRoles($user, $filters);
        $data['user'] = $user;
        $data['flash'] = $_SESSION['admin_flash'] ?? null;
        unset($_SESSION['admin_flash']);

        Flight::render('admin/users', $data);
    }

    public static function updateRole(): void
    {
        $user = require_role('admin');
        $data = (array)Flight::request()->data->getData();
        $requestId = trim((string)($data['request_id'] ?? ''));
        $idempotency = new IdempotencyService(Flight::db());
        if ($requestId !== '' && $idempotency->alreadyUsed($requestId, (int)$user['id'], '/admin/users/role')) {
            self::flash('success', 'Cette action a déjà été enregistrée.');
            Flight::redirect('/admin/users');
            return;
        }

        if (!Csrf::check($data['_csrf'] ?? null)) {
            self::flash('danger', 'Session expirée. Rechargez la page puis réessayez.');
        } else {
            try {
                self::service()->updateUserRole(
                    $user,
                    (int)($data['user_id'] ?? 0),
                    (int)($data['role_id'] ?? 0)
                );
                $idempotency->record($requestId, (int)$user['id'], '/admin/users/role');
                self::flash('success', 'Le rôle du compte a été mis à jour.');
            } catch (DomainException $error) {
                self::flash('danger', $error->getMessage());
            }
        }

        Flight::redirect('/admin/users');
    }

    public static function updateStatus(): void
    {
        $user = require_role('admin');
        $data = (array)Flight::request()->data->getData();
        $requestId = trim((string)($data['request_id'] ?? ''));
        $idempotency = new IdempotencyService(Flight::db());
        if ($requestId !== '' && $idempotency->alreadyUsed($requestId, (int)$user['id'], '/admin/users/status')) {
            self::flash('success', 'Cette action a déjà été enregistrée.');
            Flight::redirect('/admin/users');
            return;
        }

        if (!Csrf::check($data['_csrf'] ?? null)) {
            self::flash('danger', 'Session expirée. Rechargez la page puis réessayez.');
        } else {
            try {
                self::service()->setUserActive(
                    $user,
                    (int)($data['user_id'] ?? 0),
                    ($data['is_active'] ?? '') === '1'
                );
                $idempotency->record($requestId, (int)$user['id'], '/admin/users/status');
                self::flash('success', 'L’état du compte a été mis à jour.');
            } catch (DomainException $error) {
                self::flash('danger', $error->getMessage());
            }
        }

        Flight::redirect('/admin/users');
    }

    private static function flash(string $type, string $message): void
    {
        $_SESSION['admin_flash'] = ['type' => $type, 'message' => $message];
    }
}
