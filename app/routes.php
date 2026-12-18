<?php
Flight::route('GET /', function () {
    CatalogController::index();
});
Flight::route('GET /vehicles/detail', [CatalogController::class, 'vehicle']);

// Connexion / déconnexion (déconnexion en POST + CSRF)
Flight::route('GET /login',               [AuthController::class, 'showLogin']);
Flight::route('POST /login',              [AuthController::class, 'postLogin']);
Flight::route('POST /logout',             [AuthController::class, 'logout']);
Flight::route('GET /register',            [AuthController::class, 'showRegister']);
Flight::route('POST /register',           [AuthController::class, 'postRegister']);
Flight::route('POST /register/validate',  [AuthController::class, 'validateRegisterAjax']);

// Mot de passe oublié
Flight::route('GET /forgot-password',     [AuthController::class, 'showForgot']);
Flight::route('POST /forgot-password',    [AuthController::class, 'postForgot']);
Flight::route('GET /reset-password',      [AuthController::class, 'showReset']);
Flight::route('POST /reset-password',     [AuthController::class, 'postReset']);

// Administration (chaque action vérifie aussi le rôle côté contrôleur/service)
Flight::route('GET /admin', [AdminController::class, 'dashboard']);
Flight::route('GET /admin/users', [AdminController::class, 'users']);
Flight::route('POST /admin/users/role', [AdminController::class, 'updateRole']);
Flight::route('POST /admin/users/status', [AdminController::class, 'updateStatus']);
Flight::route('GET /admin/history', [AdminController::class, 'history']);
Flight::route('GET /admin/history/@id', [AdminController::class, 'historyEntryDetails']);
Flight::route('GET /admin/journal', [AdminController::class, 'journal']);
Flight::route('GET /admin/trash', [AdminController::class, 'trash']);
Flight::route('POST /admin/trash/restore', [AdminController::class, 'restoreVehicle']);
Flight::route('POST /admin/trash/delete', [AdminController::class, 'permanentlyDeleteVehicle']);

// Espace employé : saisie des clients et des opérations à valider
Flight::route('GET /employee', [EmployeeController::class, 'dashboard']);
Flight::route('GET /employee/sales/new', [EmployeeController::class, 'createSalePage']);
Flight::route('GET /employee/rentals/new', [EmployeeController::class, 'createRentalPage']);
Flight::route('POST /employee/clients', [EmployeeController::class, 'createClient']);
Flight::route('POST /employee/sales', [EmployeeController::class, 'createSale']);
Flight::route('POST /employee/rentals', [EmployeeController::class, 'createRental']);

// Espace gestionnaire : parc, opérations, paiements et rapports
Flight::route('GET /manager', [ManagerController::class, 'dashboard']);
Flight::route('GET /manager/vehicles', [ManagerController::class, 'vehicles']);
Flight::route('POST /manager/vehicles/save', [ManagerController::class, 'saveVehicle']);
Flight::route('POST /manager/vehicles/status', [ManagerController::class, 'setVehicleStatus']);
Flight::route('POST /manager/vehicles/remove', [ManagerController::class, 'removeVehicle']);
Flight::route('GET /manager/sales/@id', [ManagerController::class, 'saleDetails']);
Flight::route('GET /manager/sales', [ManagerController::class, 'sales']);
Flight::route('POST /manager/sales/update', [ManagerController::class, 'updateSale']);
Flight::route('POST /manager/sales/action', [ManagerController::class, 'saleAction']);
Flight::route('POST /manager/sales/payment', [ManagerController::class, 'saveSalePayment']);
Flight::route('GET /manager/rentals/@id', [ManagerController::class, 'rentalDetails']);
Flight::route('GET /manager/rentals', [ManagerController::class, 'rentals']);
Flight::route('POST /manager/rentals/update', [ManagerController::class, 'updateRental']);
Flight::route('POST /manager/rentals/action', [ManagerController::class, 'rentalAction']);
Flight::route('GET /manager/payments', [ManagerController::class, 'payments']);
Flight::route('POST /manager/payments', [ManagerController::class, 'savePayment']);
Flight::route('POST /manager/payments/refund', [ManagerController::class, 'refundPayment']);
Flight::route('GET /manager/pricing', [ManagerController::class, 'pricing']);
Flight::route('POST /manager/pricing/tariff', [ManagerController::class, 'saveTariff']);
Flight::route('POST /manager/pricing/offer', [ManagerController::class, 'saveOffer']);
Flight::route('POST /manager/pricing/status', [ManagerController::class, 'setPricingActive']);
Flight::route('GET /manager/reports', [ManagerController::class, 'reports']);
Flight::route('GET /manager/history', [ManagerController::class, 'history']);
Flight::route('GET /manager/history/@id', [ManagerController::class, 'historyEntryDetails']);
Flight::route('GET /profile',           ['AuthController', 'getProfile']);
Flight::route('POST /profile',          ['AuthController', 'postProfile']);
Flight::route('POST /profile/password', ['AuthController', 'postPassword']);
Flight::route('GET /verify-email', ['AuthController', 'getVerify']);
Flight::route('POST /resend-verification', ['AuthController', 'postResend']);

Flight::map('notFound', function () {
    $request = Flight::request();

    // URL inconnue sous /api : réponse JSON, pas la page HTML
    if (str_starts_with($request->url, '/api/v2')) {
        Reponse::erreurV2('Route introuvable.', 404, 'NON_TROUVE');
    }
    if (str_starts_with($request->url, '/api')) {
        Reponse::erreur('Route introuvable.', 404);
    }

    $html = Flight::view()->fetch('errors/404', [
        'base' => rtrim($request->base, '/'),
        'url'  => $request->url,
    ]);

    Flight::response()
        ->clearBody()
        ->status(404)
        ->write($html)
        ->send();
});

// Page protégée d'exemple
Flight::route('GET /home', function () {
    require_auth();
    Flight::render('auth/home', ['user' => $_SESSION['user']]);
});

require __DIR__ . '/api/routes.php';
