<?php

/** Réponses JSON de l'API (formats imposés par le TP). */
final class Reponse
{
    /** Succès : le JSON est envoyé tel quel (pas d'enveloppe en v1). */
    public static function ok(mixed $data, int $code = 200): void
    {
        Flight::json($data, $code);
    }

    /** Erreur v1 : { "erreur": "message" }. Arrête la requête. */
    public static function erreur(string $message, int $code): void
    {
        Flight::jsonHalt(['erreur' => $message], $code);
    }

    /** Erreur v2 : { "erreur": { "code", "message", "champs"? } }. Arrête la requête. */
    public static function erreurV2(string $message, int $http, string $code, array $champs = []): void
    {
        $erreur = ['code' => $code, 'message' => $message];
        if ($champs) {
            $erreur['champs'] = $champs;
        }
        Flight::jsonHalt(['erreur' => $erreur], $http);
    }

    /** 204 : succès sans corps. */
    public static function vide(): void
    {
        Flight::response()->status(204);
    }
}
