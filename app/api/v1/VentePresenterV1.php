<?php

/** Forme JSON d'une vente en v1 : les champs tels que la base les fournit. */
final class VentePresenterV1
{
    public static function presenter(array $vente): array
    {
        return $vente;
    }

    public static function liste(array $ventes): array
    {
        return array_map([self::class, 'presenter'], $ventes);
    }
}
