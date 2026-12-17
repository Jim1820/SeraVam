<?php
class ManagerController
{
    // ------------------------------------------------------------------
    //  Pages
    // ------------------------------------------------------------------

    public static function dashboard(): void
    {
        $user    = require_role('gestionnaire');
        $model   = new RapportModel(Flight::db());
        $filters = (array)Flight::request()->query->getData();
        $flash   = self::takeFlash();
        try {
            $activity = $model->dashboardActivityStats($user, $filters);
        } catch (DomainException $error) {
            // Période invalide : période par défaut + message d'erreur.
            $activity = $model->dashboardActivityStats($user);
            $flash = ['type' => 'danger', 'message' => $error->getMessage()];
        }
        Flight::render('manager/dashboard', [
            'user'  => $user,
            'stats' => array_merge(
                $model->reports($user),
                $activity,
                ['alerts' => $model->dashboardAlerts($user)]
            ),
            'flash' => $flash,
        ]);
    }

    public static function vehicles(): void
    {
        $user = require_role('gestionnaire');
        $model = new VoitureModel(Flight::db());
        $filters = (array)Flight::request()->query->getData();
        Flight::render('manager/vehicles', [
            'user'     => $user,
            'vehicles' => $model->managerList($user, $filters),
            'statuses' => $model->statuses(),
            'filters'  => ['status' => trim((string)($filters['status'] ?? ''))],
            'flash'    => self::takeFlash(),
        ]);
    }

    public static function sales(): void
    {
        $user = require_role('gestionnaire');
        Flight::render('manager/sales', [
            'user'  => $user,
            'sales' => (new VenteModel(Flight::db()))->all($user),
            'flash' => self::takeFlash(),
        ]);
    }

    public static function saleDetails(string $id): void
    {
        $user   = require_role('gestionnaire');
        $pdo    = Flight::db();
        $saleId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $sale   = $saleId !== false ? (new VenteModel($pdo))->find($user, $saleId) : null;
        if ($sale === null) {
            Flight::halt(404, 'Vente introuvable.');
            return;
        }
        Flight::render('manager/sale_details', [
            'user'          => $user,
            'sale'          => $sale,
            'clients'       => (new ClientModel($pdo))->forSelect($user),
            'payments'      => (new PaiementModel($pdo))->forSale($user, (int)$sale['id']),
            'statusHistory' => (new OperationStatusHistoryModel($pdo))->forOperation($user, 'vente', (int)$sale['id']),
            'flash'         => self::takeFlash(),
        ]);
    }

    public static function rentals(): void
    {
        $user = require_role('gestionnaire');
        $filters = (array)Flight::request()->query->getData();
        Flight::render('manager/rentals', [
            'user'    => $user,
            'rentals' => (new LocationModel(Flight::db()))->all($user, $filters),
            'filters' => ['overdue' => ($filters['overdue'] ?? '') === '1'],
            'flash'   => self::takeFlash(),
        ]);
    }

    public static function rentalDetails(string $id): void
    {
        $user     = require_role('gestionnaire');
        $pdo      = Flight::db();
        $rentalId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $rental   = $rentalId !== false ? (new LocationModel($pdo))->find($user, $rentalId) : null;
        if ($rental === null) {
            Flight::halt(404, 'Location introuvable.');
            return;
        }
        Flight::render('manager/rental_details', [
            'user'          => $user,
            'rental'        => $rental,
            'clients'       => (new ClientModel($pdo))->forSelect($user),
            'statusHistory' => (new OperationStatusHistoryModel($pdo))->forOperation($user, 'location', (int)$rental['id']),
            'flash'         => self::takeFlash(),
        ]);
    }

    public static function payments(): void
    {
        $user = require_role('gestionnaire');
        $model = new PaiementModel(Flight::db());
        Flight::render('manager/payments', [
            'user'       => $user,
            'payments'   => $model->all($user),
            'operations' => $model->payableOperations($user),
            'flash'      => self::takeFlash(),
        ]);
    }

    public static function pricing(): void
    {
        $user = require_role('gestionnaire');
        $pdo  = Flight::db();
        Flight::render('manager/pricing', [
            'user'  => $user,
            'data'  => [
                'tariffs' => (new TarifModel($pdo))->all($user),
                'offers'  => (new OffreModel($pdo))->all($user),
            ],
            'flash' => self::takeFlash(),
        ]);
    }

    public static function reports(): void
    {
        $user    = require_role('gestionnaire');
        $filters = (array)Flight::request()->query->getData();
        $model   = new RapportModel(Flight::db());
        $flash   = null;
        try {
            $stats = $model->reports($user, $filters);
        } catch (DomainException $error) {
            $stats = $model->reports($user);
            $flash = ['type' => 'danger', 'message' => $error->getMessage()
                . ' Les chiffres affichés couvrent toute la période.'];
        }
        Flight::render('manager/reports', [
            'user'  => $user,
            'stats' => $stats,
            'flash' => $flash ?? self::takeFlash(),
        ]);
    }

    public static function history(): void
    {
        $user = require_role('gestionnaire');
        Flight::render('manager/history', [
            'user'    => $user,
            'entries' => (new AuditModel(Flight::db()))->recent($user, false),
        ]);
    }

    public static function historyEntryDetails(string $id): void
    {
        $user = require_role('gestionnaire');
        $entryId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $details = $entryId === false
            ? null
            : (new AuditModel(Flight::db()))->managerEntryDetails($user, $entryId);

        if ($details === null) {
            Flight::halt(404, 'Entrée d’historique introuvable.');
            return;
        }
        Flight::json($details);
    }

    // ------------------------------------------------------------------
    //  Véhicules
    // ------------------------------------------------------------------

    public static function saveVehicle(): void
    {
        self::run('/manager/vehicles', function (array $user, array $data): void {
            (new VoitureModel(Flight::db()))->save($user, $data);
            self::flash('success', 'Le véhicule a été enregistré.');
        });
    }

    public static function setVehicleStatus(): void
    {
        self::run('/manager/vehicles', function (array $user, array $data): void {
            (new VoitureModel(Flight::db()))->changeStatus(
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
            $result = (new VoitureModel(Flight::db()))->removeOrArchive($user, (int)($data['vehicle_id'] ?? 0));
            self::flash('success', 'Le véhicule a été ' . $result . '.');
        });
    }

    // ------------------------------------------------------------------
    //  Ventes
    // ------------------------------------------------------------------

    public static function updateSale(): void
    {
        self::run(self::backTo('sale_id', '/manager/sales'), function (array $user, array $data): void {
            (new VenteModel(Flight::db()))->update($user, $data);
            self::flash('success', 'La vente a été modifiée.');
        });
    }

    public static function saleAction(): void
    {
        self::run(self::backTo('sale_id', '/manager/sales'), function (array $user, array $data): void {
            (new VenteModel(Flight::db()))->act(
                $user,
                (int)($data['sale_id'] ?? 0),
                (string)($data['action'] ?? ''),
                (string)($data['motif'] ?? '')
            );
            self::flash('success', 'La vente a été mise à jour.');
        });
    }

    // ------------------------------------------------------------------
    //  Locations
    // ------------------------------------------------------------------

    public static function updateRental(): void
    {
        self::run(self::backTo('rental_id', '/manager/rentals'), function (array $user, array $data): void {
            (new LocationModel(Flight::db()))->update($user, $data);
            self::flash('success', 'La location a été modifiée.');
        });
    }

    public static function rentalAction(): void
    {
        self::run(self::backTo('rental_id', '/manager/rentals'), function (array $user, array $data): void {
            (new LocationModel(Flight::db()))->act(
                $user,
                (int)($data['rental_id'] ?? 0),
                (string)($data['action'] ?? ''),
                $data
            );
            self::flash('success', 'La location a été mise à jour.');
        });
    }

    // ------------------------------------------------------------------
    //  Paiements
    // ------------------------------------------------------------------

    public static function savePayment(): void
    {
        self::run('/manager/payments', function (array $user, array $data): void {
            (new PaiementModel(Flight::db()))->record($user, $data);
            self::flash('success', 'Le paiement a été enregistré.');
        });
    }

    public static function saveSalePayment(): void
    {
        self::run(self::backTo('sale_id', '/manager/sales'), function (array $user, array $data): void {
            (new PaiementModel(Flight::db()))->record($user, $data);
            self::flash('success', 'Le paiement de la vente a été enregistré.');
        });
    }

    public static function refundPayment(): void
    {
        self::run('/manager/payments', function (array $user, array $data): void {
            (new PaiementModel(Flight::db()))->refund($user, (int)($data['payment_id'] ?? 0));
            self::flash('success', 'Le remboursement a été enregistré.');
        });
    }

    // ------------------------------------------------------------------
    //  Tarifs et offres
    // ------------------------------------------------------------------

    public static function saveTariff(): void
    {
        self::run('/manager/pricing', function (array $user, array $data): void {
            (new TarifModel(Flight::db()))->save($user, $data);
            self::flash('success', 'Le tarif a été enregistré.');
        });
    }

    public static function saveOffer(): void
    {
        self::run('/manager/pricing', function (array $user, array $data): void {
            (new OffreModel(Flight::db()))->save($user, $data);
            self::flash('success', 'L’offre a été enregistrée.');
        });
    }

    public static function setPricingActive(): void
    {
        self::run('/manager/pricing', function (array $user, array $data): void {
            $type   = (string)($data['type'] ?? '');
            $id     = (int)($data['id'] ?? 0);
            $active = ($data['active'] ?? '') === '1';
            $pdo    = Flight::db();

            if ($type === 'tarif') {
                (new TarifModel($pdo))->setActive($user, $id, $active);
            } elseif ($type === 'offre') {
                (new OffreModel($pdo))->setActive($user, $id, $active);
            } else {
                throw new DomainException('Élément tarifaire invalide.');
            }
            self::flash('success', 'L’état du tarif ou de l’offre a été modifié.');
        });
    }

    // ------------------------------------------------------------------
    //  Outils internes
    // ------------------------------------------------------------------

    /** Page de retour après une action : /manager/<...>/<id> si un id est posté, sinon la liste. */
    private static function backTo(string $field, string $listPath): string
    {
        $post = (array)Flight::request()->data->getData();
        $id = (int)($post[$field] ?? 0);
        return $id > 0 ? $listPath . '/' . $id : $listPath;
    }

    private static function run(string $path, callable $action): void
    {
        $user = require_role('gestionnaire');
        $data = (array)Flight::request()->data->getData();
        $requestId = trim((string)($data['request_id'] ?? ''));
        $idempotency = new IdempotencyModel(Flight::db());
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
