<?php
class ManagerController
{
    public static function dashboard(): void
    {
        $user = require_role('gestionnaire');
        $service = new BusinessService(Flight::db());
        $filters = (array)Flight::request()->query->getData();
        $flash = self::takeFlash();
        try {
            $activity = $service->dashboardActivityStats($user, $filters);
        } catch (DomainException $error) {
            $activity = $service->dashboardActivityStats($user);
            $flash = ['type' => 'danger', 'message' => $error->getMessage()];
        }
        Flight::render('manager/dashboard', [
            'user' => $user,
            'stats' => array_merge(
                $service->reports($user),
                $activity,
                ['alerts' => $service->dashboardAlerts($user)]
            ),
            'flash' => $flash,
        ]);
    }

    public static function vehicles(): void
    {
        $user = require_role('gestionnaire');
        $service = new VehicleService(Flight::db());
        $filters = (array)Flight::request()->query->getData();
        Flight::render('manager/vehicles', [
            'user' => $user,
            'vehicles' => $service->managerVehicles($user, $filters),
            'statuses' => $service->managerStatuses(),
            'filters' => ['status' => trim((string)($filters['status'] ?? ''))],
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
            'flash' => self::takeFlash(),
        ]);
    }

    public static function saleDetails(string $id): void
    {
        $user = require_role('gestionnaire');
        $service = new BusinessService(Flight::db());
        $saleId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $sale = null;
        if ($saleId !== false) {
            foreach ($service->sales($user) as $row) {
                if ((int)$row['id'] === $saleId) {
                    $sale = $row;
                    break;
                }
            }
        }
        if ($sale === null) {
            Flight::halt(404, 'Vente introuvable.');
            return;
        }
        Flight::render('manager/sale_details', [
            'user' => $user,
            'sale' => $sale,
            'clients' => $service->managerClients($user),
            'payments' => $service->paymentsForSale($user, (int)$sale['id']),
            'statusHistory' => $service->statusHistory($user, 'vente', (int)$sale['id']),
            'flash' => self::takeFlash(),
        ]);
    }

    public static function rentals(): void
    {
        $user = require_role('gestionnaire');
        $service = new BusinessService(Flight::db());
        $filters = (array)Flight::request()->query->getData();
        Flight::render('manager/rentals', [
            'user' => $user,
            'rentals' => $service->rentals($user, $filters),
            'filters' => ['overdue' => ($filters['overdue'] ?? '') === '1'],
            'flash' => self::takeFlash(),
        ]);
    }

    public static function rentalDetails(string $id): void
    {
        $user = require_role('gestionnaire');
        $service = new BusinessService(Flight::db());
        $rentalId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $rental = null;
        if ($rentalId !== false) {
            foreach ($service->rentals($user) as $row) {
                if ((int)$row['id'] === $rentalId) {
                    $rental = $row;
                    break;
                }
            }
        }
        if ($rental === null) {
            Flight::halt(404, 'Location introuvable.');
            return;
        }
        Flight::render('manager/rental_details', [
            'user' => $user,
            'rental' => $rental,
            'clients' => $service->managerClients($user),
            'statusHistory' => $service->statusHistory($user, 'location', (int)$rental['id']),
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

    public static function historyEntryDetails(string $id): void
    {
        $user = require_role('gestionnaire');
        $entryId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $details = $entryId === false
            ? null
            : (new AuditService(Flight::db()))->managerEntryDetails($user, $entryId);

        if ($details === null) {
            Flight::halt(404, 'Entrée d’historique introuvable.');
            return;
        }

        Flight::json($details);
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
        $post = (array)Flight::request()->data->getData();
        $id = (int)($post['sale_id'] ?? 0);
        self::run($id > 0 ? '/manager/sales/' . $id : '/manager/sales', function (array $user, array $data): void {
            (new BusinessService(Flight::db()))->updateSale($user, $data);
            self::flash('success', 'La vente a été modifiée.');
        });
    }

    public static function saleAction(): void
    {
        $post = (array)Flight::request()->data->getData();
        $id = (int)($post['sale_id'] ?? 0);
        self::run($id > 0 ? '/manager/sales/' . $id : '/manager/sales', function (array $user, array $data): void {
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
        $post = (array)Flight::request()->data->getData();
        $id = (int)($post['rental_id'] ?? 0);
        self::run($id > 0 ? '/manager/rentals/' . $id : '/manager/rentals', function (array $user, array $data): void {
            (new BusinessService(Flight::db()))->updateRental($user, $data);
            self::flash('success', 'La location a été modifiée.');
        });
    }

    public static function rentalAction(): void
    {
        $post = (array)Flight::request()->data->getData();
        $id = (int)($post['rental_id'] ?? 0);
        self::run($id > 0 ? '/manager/rentals/' . $id : '/manager/rentals', function (array $user, array $data): void {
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

    public static function saveSalePayment(): void
    {
        $post = (array)Flight::request()->data->getData();
        $id = (int)($post['sale_id'] ?? 0);
        self::run($id > 0 ? '/manager/sales/' . $id : '/manager/sales', function (array $user, array $data): void {
            (new BusinessService(Flight::db()))->recordPayment($user, $data);
            self::flash('success', 'Le paiement de la vente a été enregistré.');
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
        $requestId = trim((string)($data['request_id'] ?? ''));
        $idempotency = new IdempotencyService(Flight::db());
        if ($requestId !== '' && $idempotency->alreadyUsed($requestId, (int)$user['id'], $path)) {
            self::flash('success', 'Cette action a déjà été enregistrée.');
            Flight::redirect($path);
            return;
        }
        if (!Csrf::check($data['_csrf'] ?? null)) {
            self::flash('danger', 'Session expirée. Rechargez la page puis réessayez.');
        } else {
            try {
                $action($user, $data);
                $idempotency->record($requestId, (int)$user['id'], $path);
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
