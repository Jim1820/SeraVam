<?php
require_once __DIR__ . '/Reponse.php';
require_once __DIR__ . '/ApiController.php';
require_once __DIR__ . '/DeprecationMiddleware.php';
require_once __DIR__ . '/v1/VentePresenterV1.php';
require_once __DIR__ . '/v1/VenteControllerV1.php';
require_once __DIR__ . '/v2/VentePresenterV2.php';
require_once __DIR__ . '/v2/VenteControllerV2.php';

/** Routes d'une version : seule la classe contrôleur change d'une version à l'autre. */
$routesVentes = function (string $controleur): void {
    Flight::route('GET /ventes', [$controleur, 'index']);
    Flight::route('POST /ventes', [$controleur, 'store']);
    Flight::route('GET /ventes/@id', [$controleur, 'show']);
    Flight::route('PUT /ventes/@id', [$controleur, 'update']);
    Flight::route('DELETE /ventes/@id', [$controleur, 'destroy']);
    Flight::route('POST /ventes/@id/confirmation', [$controleur, 'confirmer']);
    Flight::route('POST /ventes/@id/annulation', [$controleur, 'annuler']);
    Flight::route('GET /ventes/@id/paiements', [$controleur, 'paiements']);
    Flight::route('GET /ventes/@id/historique', [$controleur, 'historique']);
};

Flight::group('/api/v1', function () use ($routesVentes): void {
    $routesVentes(VenteControllerV1::class);
}, [new DeprecationMiddleware('2026-12-17', '2027-06-30', '/api/v2')]);

// v2 : pas de middleware de dépréciation (seule la v1 est annoncée comme retirée)
Flight::group('/api/v2', function () use ($routesVentes): void {
    $routesVentes(VenteControllerV2::class);
});
