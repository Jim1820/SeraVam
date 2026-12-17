<?php
class CatalogController
{
    public static function index(): void
    {
        $query = Flight::request()->query;
        $filters = [
            'q'         => trim((string)($query->q ?? '')),
            'brand'     => (int)($query->brand ?? 0),
            'min_price' => $query->min_price ?? '',
            'max_price' => $query->max_price ?? '',
        ];
        $page = max(1, (int)($query->page ?? 1));
        $data = (new VoitureModel(Flight::db()))->publicCatalog($filters, $page);
        $data['filters'] = $filters;
        $data['user'] = current_user();
        Flight::render('public/catalog', $data);
    }

    public static function vehicle(): void
    {
        $id = (int)(Flight::request()->query->id ?? 0);
        $vehicle = (new VoitureModel(Flight::db()))->publicVehicle($id);
        if (!$vehicle) {
            Flight::halt(404, 'Véhicule introuvable ou indisponible.');
            return;
        }
        Flight::render('public/vehicle', ['vehicle' => $vehicle, 'user' => current_user()]);
    }
}
