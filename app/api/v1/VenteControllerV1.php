<?php

class VenteControllerV1 extends ApiController
{
    /** GET /ventes */
    public static function index(): void
    {
        $user = static::acteur();
        static::exiger($user, 'gestionnaire');
        static::executer(function (): void {
            $ventes = (new VenteModel(Flight::db()))->all();
            static::ok(array_map(fn(array $v): array => static::presenter($v), $ventes));
        });
    }

    /** GET /ventes/@id */
    public static function show(string $id): void
    {
        $user = static::acteur();
        static::exiger($user, 'gestionnaire');
        $venteId = static::id($id);
        static::executer(function () use ($venteId): void {
            static::ok(static::presenter(static::trouver($venteId)));
        });
    }

    /** POST /ventes {vehicle_id, client_id, offer_id?} */
    public static function store(): void
    {
        $user = static::acteur();
        static::exiger($user, 'vendeur');
        $data = static::corps();
        $data['offer_id'] = (string) ($data['offer_id'] ?? '');
        static::controler($data, true);

        static::executer(function () use ($user, $data): void {
            // Même protection contre le double envoi que côté web
            $cle = trim((string) ($_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? ''));
            $route = static::cheminBase() . '/ventes';
            $idempotence = new IdempotencyModel(Flight::db());
            if ($cle !== '' && $idempotence->alreadyUsed($cle, (int) $user['id'], $route)) {
                static::erreur('Cette vente a déjà été enregistrée.', 409, 'CONFLIT');
            }

            $id = (new VenteModel(Flight::db()))->create($user, $data);
            if ($cle !== '') {
                $idempotence->record($cle, (int) $user['id'], $route);
            }
            Flight::response()->header('Location', static::cheminBase() . "/ventes/$id");
            static::ok(static::presenter(static::trouver($id)), 201);
        });
    }

    /** PUT /ventes/@id {client_id, prix_vente} */
    public static function update(string $id): void
    {
        $user = static::acteur();
        static::exiger($user, 'gestionnaire');
        $venteId = static::id($id);
        $data = static::corps();
        $data['sale_id'] = $venteId; // l'id de l'URL fait foi
        static::controler($data, false);

        static::executer(function () use ($user, $venteId, $data): void {
            static::trouver($venteId);                       // 404 avant toute modification
            (new VenteModel(Flight::db()))->update($user, $data);
            static::ok(static::presenter(static::trouver($venteId)));
        });
    }

    /** DELETE /ventes/@id : uniquement une vente en attente, sans paiement. */
    public static function destroy(string $id): void
    {
        $user = static::acteur();
        static::exiger($user, 'gestionnaire');
        $venteId = static::id($id);

        static::executer(function () use ($user, $venteId): void {
            static::trouver($venteId);
            (new VenteModel(Flight::db()))->supprimer($user, $venteId);
            Reponse::vide();
        });
    }

    /** POST /ventes/@id/confirmation */
    public static function confirmer(string $id): void
    {
        static::agir($id, 'confirmer');
    }

    /** POST /ventes/@id/annulation {motif?} */
    public static function annuler(string $id): void
    {
        static::agir($id, 'annuler');
    }

    /** GET /ventes/@id/paiements */
    public static function paiements(string $id): void
    {
        $user = static::acteur();
        static::exiger($user, 'gestionnaire');
        $venteId = static::id($id);
        static::executer(function () use ($user, $venteId): void {
            static::trouver($venteId);
            static::ok((new PaiementModel(Flight::db()))->forSale($user, $venteId));
        });
    }

    /** GET /ventes/@id/historique */
    public static function historique(string $id): void
    {
        $user = static::acteur();
        static::exiger($user, 'gestionnaire');
        $venteId = static::id($id);
        static::executer(function () use ($user, $venteId): void {
            static::trouver($venteId);
            static::ok((new OperationStatusHistoryModel(Flight::db()))->forOperation($user, 'vente', $venteId));
        });
    }

    protected static function agir(string $id, string $action): void
    {
        $user = static::acteur();
        static::exiger($user, 'gestionnaire');
        $venteId = static::id($id);
        $data = static::corps();

        static::executer(function () use ($user, $venteId, $action, $data): void {
            static::trouver($venteId);
            (new VenteModel(Flight::db()))->act($user, $venteId, $action, (string) ($data['motif'] ?? ''));
            static::ok(static::presenter(static::trouver($venteId)));
        });
    }

    protected static function trouver(int $id): array
    {
        $vente = (new VenteModel(Flight::db()))->find($id);
        if ($vente === null) {
            static::erreur('Vente introuvable.', 404, 'NON_TROUVE');
        }
        return $vente;
    }

    // ---- Points d'extension surchargés par la v2 ----

    protected static function cheminBase(): string
    {
        return '/api/v1';
    }

    protected static function presenter(array $vente): array
    {
        return VentePresenterV1::presenter($vente);
    }

    /** v1 : pas de pré-validation champ par champ (les messages viennent du modèle). */
    protected static function controler(array $data, bool $creation): void
    {
    }
}
