<?php

/** Format JSON unique pour toute l'API. */
final class Reponse
{
    public static function succes(mixed $data, int $code = 200): void
    {
        Flight::json(['success' => true, 'data' => $data], $code);
    }

    /** Envoie l'erreur et arrête la requête. */
    public static function erreur(string $message, int $code): void
    {
        Flight::jsonHalt(['success' => false, 'error' => ['message' => $message]], $code);
    }
}