<?php
class EmployeeController
{
    public static function dashboard(): void
    {
        $user = require_role('vendeur');
        Flight::render('employee/dashboard', [
            'user'    => $user,
            'clients' => (new ClientModel(Flight::db()))->all($user),
            'flash'   => self::takeFlash(),
        ]);
    }

    public static function createSalePage(): void
    {
        $user = require_role('vendeur');
        Flight::render('employee/create_sale', [
            'user'    => $user,
            'options' => (new TransactionFormModel(Flight::db()))->options($user),
            'flash'   => self::takeFlash(),
        ]);
    }

    public static function createRentalPage(): void
    {
        $user = require_role('vendeur');
        Flight::render('employee/create_rental', [
            'user'    => $user,
            'options' => (new TransactionFormModel(Flight::db()))->options($user),
            'flash'   => self::takeFlash(),
        ]);
    }

    public static function createClient(): void
    {
        self::run(function (array $user, array $data): void {
            (new ClientModel(Flight::db()))->create($user, $data);
            self::flash('success', 'Le client a été enregistré.');
        });
        Flight::redirect('/employee');
    }

    public static function createSale(): void
    {
        self::run(function (array $user, array $data): void {
            (new VenteModel(Flight::db()))->create($user, $data);
            self::flash('success', 'La vente a été créée en attente de validation.');
        });
        Flight::redirect('/employee/sales/new');
    }

    public static function createRental(): void
    {
        self::run(function (array $user, array $data): void {
            (new LocationModel(Flight::db()))->create($user, $data);
            self::flash('success', 'La location a été créée en attente de validation.');
        });
        Flight::redirect('/employee/rentals/new');
    }

    private static function run(callable $action): void
    {
        $user = require_role('vendeur');
        $data = (array) Flight::request()->data->getData();
        $requestId = trim((string) ($data['request_id'] ?? ''));
        $route = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $idempotency = new IdempotencyModel(Flight::db());
        if ($requestId !== '' && $idempotency->alreadyUsed($requestId, (int) $user['id'], $route)) {
            self::flash('success', 'Cette action a déjà été enregistrée.');
            return;
        }
        if (!Csrf::check($data['_csrf'] ?? null)) {
            self::flash('danger', 'Session expirée. Rechargez la page puis réessayez.');
            return;
        }

        try {
            $action($user, $data);
            $idempotency->record($requestId, (int) $user['id'], $route);
        } catch (DomainException $error) {
            self::flash('danger', $error->getMessage());
        }
    }

    private static function flash(string $type, string $message): void
    {
        $_SESSION['employee_flash'] = ['type' => $type, 'message' => $message];
    }

    private static function takeFlash(): ?array
    {
        $flash = $_SESSION['employee_flash'] ?? null;
        unset($_SESSION['employee_flash']);
        return $flash;
    }
}
