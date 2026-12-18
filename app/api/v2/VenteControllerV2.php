<?php

/**
 * Version 2 : mêmes cas d'usage que la v1 (on en hérite), mais
 *  - enveloppe { data, meta }, - date_creation, - montants en objet,
 *  - pagination ?page=&limite=, - filtre ?statut=, - erreurs { code, message, champs }.
 * Aucun SQL ici : tout passe par VenteModel.
 */
class VenteControllerV2 extends VenteControllerV1
{
    private const LIMITE_DEFAUT = 10;
    private const LIMITE_MAX = 100;

    /** GET /ventes?page=1&limite=10&statut=confirmee */
    public static function index(): void
    {
        $user = static::acteur();
        static::exiger($user, 'gestionnaire');
        $query = (array) Flight::request()->query->getData();

        $champs = [];
        $page = static::entierOuDefaut($query['page'] ?? null, 1, 'page', $champs);
        $limite = static::entierOuDefaut($query['limite'] ?? null, self::LIMITE_DEFAUT, 'limite', $champs);
        $statut = trim((string) ($query['statut'] ?? ''));
        if ($statut !== '' && !in_array($statut, VenteModel::STATUTS, true)) {
            $champs['statut'] = 'valeurs autorisées : ' . implode(', ', VenteModel::STATUTS);
        }
        if ($champs) {
            static::erreur('Paramètres invalides.', 400, 'VALIDATION', $champs);
        }
        $limite = min($limite, self::LIMITE_MAX);

        static::executer(function () use ($page, $limite, $statut): void {
            $modele = new VenteModel(Flight::db());
            $filtre = $statut !== '' ? $statut : null;
            $ventes = $modele->lister($filtre, $limite, ($page - 1) * $limite);
            Reponse::ok([
                'data' => array_map(fn(array $v): array => static::presenter($v), $ventes),
                'meta' => ['page' => $page, 'limite' => $limite, 'total' => $modele->compter($filtre)],
            ]);
        });
    }

    protected static function entierOuDefaut(mixed $valeur, int $defaut, string $nom, array &$champs): int
    {
        if ($valeur === null || $valeur === '') {
            return $defaut;
        }
        $n = filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($n === false) {
            $champs[$nom] = 'entier positif attendu';
            return $defaut;
        }
        return $n;
    }

    // ---- Points d'extension ----

    protected static function cheminBase(): string
    {
        return '/api/v2';
    }

    protected static function presenter(array $vente): array
    {
        return VentePresenterV2::presenter($vente);
    }

    protected static function ok(mixed $data, int $code = 200): void
    {
        Reponse::ok(['data' => $data], $code);
    }

    protected static function erreur(string $message, int $code, ?string $type = null, array $champs = []): void
    {
        $types = [
            400 => 'REQUETE_INVALIDE', 401 => 'NON_AUTHENTIFIE', 403 => 'INTERDIT',
            404 => 'NON_TROUVE', 409 => 'CONFLIT', 415 => 'MEDIA_NON_SUPPORTE', 500 => 'ERREUR_INTERNE',
        ];
        Reponse::erreurV2($message, $code, $type ?? ($types[$code] ?? 'ERREUR'), $champs);
    }

    /** Validation champ par champ avant d'appeler le modèle. */
    protected static function controler(array $data, bool $creation): void
    {
        $champs = VenteModel::valider($data, $creation);
        if ($champs) {
            static::erreur('Données invalides.', 400, 'VALIDATION', $champs);
        }
    }
}
