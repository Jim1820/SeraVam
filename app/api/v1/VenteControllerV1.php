<?php

class VenteControllerV1 extends ApiController
{
    /** GET /ventes */
    public static function index(): void
    {
        $user = static::acteur();
        static::executer(function () use ($user): void {
            $ventes = (new VenteModel(Flight::db()))->all($user);
            Reponse::succes(array_map([static::class, 'presenter'], $ventes));
        });
    }

    /** GET /ventes/@id */
    public static function show(string $id): void
    {
        $user = static::acteur();
        $venteId = static::id($id);
        static::executer(function () use ($user, $venteId): void {
            Reponse::succes(static::presenter(static::trouver($user, $venteId)));
        });
    }

    /** POST /ventes {vehicle_id, client_id, offer_id?} */
    public static function store(): void
    {
        $user = static::acteur();
        $data = static::corps();
        $data['offer_id'] = (string) ($data['offer_id'] ?? '');

        static::executer(function () use ($user, $data): void {
            // Même protection contre le double envoi que côté web
            $cle = trim((string) ($_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? ''));
            $route = '/api/ventes';
            $idempotence = new IdempotencyModel(Flight::db());
            if ($cle !== '' && $idempotence->alreadyUsed($cle, (int) $user['id'], $route)) {
                Reponse::erreur('Cette vente a déjà été enregistrée.', 409);
            }

            $id = (new VenteModel(Flight::db()))->create($user, $data);
            if ($cle !== '') {
                $idempotence->record($cle, (int) $user['id'], $route);
            }
            // Pas de find() ici : il est réservé au gestionnaire, create() au vendeur
            Reponse::succes(['id' => $id, 'statut' => 'en_attente'], 201);
        });
    }

    /** PUT /ventes/@id {client_id, prix_vente} */
    public static function update(string $id): void
    {
        $user = static::acteur();
        $venteId = static::id($id);
        $data = static::corps();
        $data['sale_id'] = $venteId; // l'id de l'URL fait foi

        static::executer(function () use ($user, $venteId, $data): void {
            static::trouver($user, $venteId);
            (new VenteModel(Flight::db()))->update($user, $data);
            Reponse::succes(static::presenter(static::trouver($user, $venteId)));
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
        $venteId = static::id($id);
        static::executer(function () use ($user, $venteId): void {
            static::trouver($user, $venteId);
            Reponse::succes((new PaiementModel(Flight::db()))->forSale($user, $venteId));
        });
    }

    /** GET /ventes/@id/historique */
    public static function historique(string $id): void
    {
        $user = static::acteur();
        $venteId = static::id($id);
        static::executer(function () use ($user, $venteId): void {
            static::trouver($user, $venteId);
            Reponse::succes(
                (new OperationStatusHistoryModel(Flight::db()))->forOperation($user, 'vente', $venteId)
            );
        });
    }

    protected static function agir(string $id, string $action): void
    {
        $user = static::acteur();
        $venteId = static::id($id);
        $data = static::corps();

        static::executer(function () use ($user, $venteId, $action, $data): void {
            static::trouver($user, $venteId);
            (new VenteModel(Flight::db()))->act($user, $venteId, $action, (string) ($data['motif'] ?? ''));
            Reponse::succes(static::presenter(static::trouver($user, $venteId)));
        });
    }

    protected static function trouver(array $user, int $id): array
    {
        $vente = (new VenteModel(Flight::db()))->find($id);
        if ($vente === null) {
            Reponse::erreur('Vente introuvable.', 404);
        }
        return $vente;
    }

    /** Forme JSON d'une vente en v1 : la ligne SQL telle quelle. */
    protected static function presenter(array $vente): array
    {
        return $vente;
    }
}