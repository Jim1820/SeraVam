<?php
class ManagerController
{
    public static function dashboard(): void
    {
        $user = require_role('gestionnaire');
        Flight::render('manager/dashboard', [
            'user' => $user,
            'stats' => (new BusinessService(Flight::db()))->reports($user),
        ]);
    }

    public static function vehicles(): void
    {
        $user = require_role('gestionnaire');
        $service = new VehicleService(Flight::db());
        Flight::render('manager/vehicles', [
            'user' => $user,
            'vehicles' => $service->managerVehicles($user),
            'statuses' => $service->managerStatuses(),
            'flash' => self::takeFlash(),
        ]);
    }

    public static function sales(): void
    {
        $user = require_role('gestionnaire');
        $service = new BusinessService(Flight::db());
        Flight::render('manager/sales', [
            'user' => $user,
            'sales' => $service->sales($user),
            'clients' => $service->managerClients($user),
            'flash' => self::takeFlash(),
        ]);
    }

    public static function rentals(): void
    {
        $user = require_role('gestionnaire');
        $service = new BusinessService(Flight::db());
        Flight::render('manager/rentals', [
            'user' => $user,
            'rentals' => $service->rentals($user),
            'clients' => $service->managerClients($user),
            'flash' => self::takeFlash(),
        ]);
    }

    public static function payments(): void
    {
        $user = require_role('gestionnaire');
        $service = new BusinessService(Flight::db());
        Flight::render('manager/payments', [
            'user' => $user,
            'payments' => $service->payments($user),
            'operations' => $service->payableOperations($user),
            'flash' => self::takeFlash(),
        ]);
    }

    public static function pricing(): void
    {
        $user = require_role('gestionnaire');
        Flight::render('manager/pricing', [
            'user' => $user,
            'data' => (new BusinessService(Flight::db()))->pricing($user),
            'flash' => self::takeFlash(),
        ]);
    }

    public static function reports(): void
    {
        $user = require_role('gestionnaire');
        $filters = (array)Flight::request()->query->getData();
        $service = new BusinessService(Flight::db());
        $flash = null;
        try {
            $stats = $service->reports($user, $filters);
        } catch (DomainException $error) {
            $stats = $service->reports($user);
            $flash = ['type' => 'danger', 'message' => $error->getMessage()
                . ' Les chiffres affichés couvrent toute la période.'];
        }
        Flight::render('manager/reports', [
            'user' => $user,
            'stats' => $stats,
            'flash' => $flash ?? self::takeFlash(),
        ]);
    }

    public static function history(): void
    {
        $user = require_role('gestionnaire');
        Flight::render('manager/history', [
            'user' => $user,
            'entries' => (new AuditService(Flight::db()))->recent($user, false),
        ]);
    }

    public static function saveVehicle(): void
    {
        self::run('/manager/vehicles', function (array $user, array $data): void {
            (new VehicleService(Flight::db()))->saveVehicle($user, $data);
            self::flash('success', 'Le véhicule a été enregistré.');
        });
    }

    public static function setVehicleStatus(): void
    {
        self::run('/manager/vehicles', function (array $user, array $data): void {
            (new VehicleService(Flight::db()))->changeStatus(
                $user,
                (int)($data['vehicle_id'] ?? 0),
                (string)($data['status'] ?? '')
            );
            self::flash('success', 'Le statut du véhicule a été modifié.');
        });
    }

    public static function removeVehicle(): void
    {
        self::run('/manager/vehicles', function (array $user, array $data): void {
            $result = (new VehicleService(Flight::db()))->removeOrArchive(
                $user,
                (int)($data['vehicle_id'] ?? 0)
            );
            self::flash('success', 'Le véhicule a été ' . $result . '.');
        });
    }

    public static function updateSale(): void
    {
        self::run('/manager/sales', function (array $user, array $data): void {
            (new BusinessService(Flight::db()))->updateSale($user, $data);
            self::flash('success', 'La vente a été modifiée.');
        });
    }

    public static function saleAction(): void
    {
        self::run('/manager/sales', function (array $user, array $data): void {
            (new BusinessService(Flight::db()))->actOnSale(
                $user,
                (int)($data['sale_id'] ?? 0),
                (string)($data['action'] ?? ''),
                (string)($data['motif'] ?? '')
            );
            self::flash('success', 'La vente a été mise à jour.');
        });
    }

    public static function updateRental(): void
    {
        self::run('/manager/rentals', function (array $user, array $data): void {
            (new BusinessService(Flight::db()))->updateRental($user, $data);
            self::flash('success', 'La location a été modifiée.');
        });
    }

    public static function rentalAction(): void
    {
        self::run('/manager/rentals', function (array $user, array $data): void {
            (new BusinessService(Flight::db()))->actOnRental(
                $user,
                (int)($data['rental_id'] ?? 0),
                (string)($data['action'] ?? ''),
                $data
            );
            self::flash('success', 'La location a été mise à jour.');
        });
    }

    public static function savePayment(): void
    {
        self::run('/manager/payments', function (array $user, array $data): void {
            (new BusinessService(Flight::db()))->recordPayment($user, $data);
            self::flash('success', 'Le paiement a été enregistré.');
        });
    }

    public static function refundPayment(): void
    {
        self::run('/manager/payments', function (array $user, array $data): void {
            (new BusinessService(Flight::db()))->refundPayment(
                $user,
                (int)($data['payment_id'] ?? 0)
            );
            self::flash('success', 'Le remboursement a été enregistré.');
        });
    }

    public static function saveTariff(): void
    {
        self::run('/manager/pricing', function (array $user, array $data): void {
            (new BusinessService(Flight::db()))->saveTariff($user, $data);
            self::flash('success', 'Le tarif a été enregistré.');
        });
    }

    public static function saveOffer(): void
    {
        self::run('/manager/pricing', function (array $user, array $data): void {
            (new BusinessService(Flight::db()))->saveOffer($user, $data);
            self::flash('success', 'L’offre a été enregistrée.');
        });
    }

    public static function setPricingActive(): void
    {
        self::run('/manager/pricing', function (array $user, array $data): void {
            (new BusinessService(Flight::db()))->setPricingActive(
                $user,
                (string)($data['type'] ?? ''),
                (int)($data['id'] ?? 0),
                ($data['active'] ?? '') === '1'
            );
            self::flash('success', 'L’état du tarif ou de l’offre a été modifié.');
        });
    }

    private static function run(string $path, callable $action): void
    {
        $user = require_role('gestionnaire');
        $data = (array)Flight::request()->data->getData();
        if (!Csrf::check($data['_csrf'] ?? null)) {
            self::flash('danger', 'Session expirée. Rechargez la page puis réessayez.');
        } else {
            try {
                $action($user, $data);
            } catch (DomainException $error) {
                self::flash('danger', $error->getMessage());
            }
        }
        Flight::redirect($path);
    }

    private static function flash(string $type, string $message): void
    {
        $_SESSION['manager_flash'] = ['type' => $type, 'message' => $message];
    }

    private static function takeFlash(): ?array
    {
        $flash = $_SESSION['manager_flash'] ?? null;
        unset($_SESSION['manager_flash']);
        return $flash;
    }
}
