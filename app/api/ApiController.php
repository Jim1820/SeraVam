<?php

/** Base des contrôleurs REST : authentification, rôle, corps JSON, erreurs. */
abstract class ApiController
{
    /**
     * Utilisateur authentifié par la session web (cookie PHPSESSID).
     *
     * Pour tester avec curl sans passer par le navigateur : démarrer le serveur avec
     * la variable d'environnement API_DEV=1, puis envoyer l'en-tête "X-Dev-User: <id>".
     * Ce mode ne fonctionne que pour une requête venant de la machine locale.
     */
    protected static function acteur(): array
    {
        $id = (int) ($_SESSION['user']['id'] ?? 0);

        if ($id < 1 && getenv('API_DEV') === '1'
            && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
            $id = (int) ($_SERVER['HTTP_X_DEV_USER'] ?? 0);
        }
        if ($id < 1) {
            static::erreur('Authentification requise.', 401);
        }

        $role = (new AuthorizationModel(Flight::db()))->currentRole(['id' => $id]);
        if ($role === null) {
            static::erreur('Compte introuvable ou inactif.', 401);
        }
        return ['id' => $id, 'role' => $role];
    }

    protected static function exiger(array $user, string $role): void
    {
        if (($user['role'] ?? '') !== $role) {
            static::erreur("Accès refusé : rôle « $role » requis.", 403);
        }
    }

    /** Point d'extension : forme d'une réponse de succès (la v2 ajoute l'enveloppe "data"). */
    protected static function ok(mixed $data, int $code = 200): void
    {
        Reponse::ok($data, $code);
    }

    /** Point d'extension : forme d'une erreur (la v2 renvoie code + message + champs). */
    protected static function erreur(string $message, int $code, ?string $type = null, array $champs = []): void
    {
        Reponse::erreur($message, $code);
    }

    /** Corps JSON d'une écriture. Exiger ce Content-Type bloque les formulaires d'un site tiers. */
    protected static function corps(): array
    {
        $type = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
        if (stripos($type, 'application/json') !== 0) {
            static::erreur('Content-Type application/json requis.', 415);
        }
        $brut = trim((string) Flight::request()->getBody());
        if ($brut === '') {
            return [];
        }
        $data = json_decode($brut, true);
        if (!is_array($data)) {
            static::erreur('Corps JSON invalide.', 400);
        }
        return $data;
    }

    protected static function id(string $id): int
    {
        $valeur = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($valeur === false) {
            static::erreur('Identifiant invalide.', 400);
        }
        return $valeur;
    }

    /** Traduit les exceptions des models : règle métier violée => 400, autre => 500 générique. */
    protected static function executer(callable $action): void
    {
        try {
            $action();
        } catch (DomainException $e) {
            static::erreur($e->getMessage(), 400, 'REGLE_METIER');
        } catch (Throwable $e) {
            error_log((string) $e);                       // le détail reste dans les logs
            static::erreur('Erreur interne du serveur.', 500);
        }
    }
}
