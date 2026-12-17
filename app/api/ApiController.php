<?php

/** Base des contrôleurs REST : authentification, corps JSON, erreurs. */
abstract class ApiController
{
    /** Utilisateur connecté (session web). Seul endroit à adapter si votre clé diffère. */
    protected static function acteur(): array
{
    $user = $_SESSION['user'] ?? null;
    if (is_array($user) && !empty($user['id'])) {
        return $user;
    }
    // Sans session : utilisateur de test, uniquement depuis votre machine
    if (in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
        return ['id' => 1, 'role' => 'gestionnaire'];
    }
    Reponse::erreur('Authentification requise.', 401);
}

    /** Corps JSON d'une écriture. Exiger ce Content-Type bloque les formulaires d'un site tiers. */
    protected static function corps(): array
    {
        $type = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
        if (stripos($type, 'application/json') !== 0) {
            Reponse::erreur('Content-Type application/json requis.', 415);
        }
        $brut = trim((string) Flight::request()->getBody());
        if ($brut === '') {
            return [];
        }
        $data = json_decode($brut, true);
        if (!is_array($data)) {
            Reponse::erreur('JSON invalide.', 400);
        }
        return $data;
    }

    protected static function id(string $id): int
    {
        $valeur = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($valeur === false) {
            Reponse::erreur('Identifiant invalide.', 400);
        }
        return $valeur;
    }

    /** Traduit les exceptions des models en réponses JSON. */
    protected static function executer(callable $action): void
    {
        try {
            $action();
        } catch (DomainException $e) {
            Reponse::erreur($e->getMessage(), 422);
        } catch (Throwable $e) {
            error_log((string) $e);
            Reponse::erreur($e->getMessage() . ' - ' . $e->getFile() . ':' . $e->getLine(), 500);
        }
    }
}