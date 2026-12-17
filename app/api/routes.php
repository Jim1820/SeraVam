<?php
require_once __DIR__ . '/Reponse.php';
require_once __DIR__ . '/ApiController.php';
require_once __DIR__ . '/DeprecationMiddleware.php';
require_once __DIR__ . '/v1/VenteControllerV1.php';
 
$routesVentes = function (string $controleur): void {
    Flight::route('GET /ventes', [$controleur, 'index']);
    Flight::route('POST /ventes', [$controleur, 'store']);
    Flight::route('GET /ventes/@id', [$controleur, 'show']);
    Flight::route('PUT /ventes/@id', [$controleur, 'update']);
    Flight::route('POST /ventes/@id/confirmation', [$controleur, 'confirmer']);
    Flight::route('POST /ventes/@id/annulation', [$controleur, 'annuler']);
    Flight::route('GET /ventes/@id/paiements', [$controleur, 'paiements']);
    Flight::route('GET /ventes/@id/historique', [$controleur, 'historique']);
};
 
Flight::group('/api/v1', function () use ($routesVentes): void {
    $routesVentes(VenteControllerV1::class);
}, [new DeprecationMiddleware('2026-12-17', '2027-06-30', '/api/v2')]);
 

?>