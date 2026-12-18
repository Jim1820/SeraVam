<?php

/** Forme JSON d'une vente en v2. Le modèle ne change pas : seul ce présentateur transforme. */
final class VentePresenterV2
{
    public static function presenter(array $v): array
    {
        return [
            'id'             => (int) $v['id'],
            'id_voiture'     => (int) $v['id_voiture'],
            'id_client'      => (int) $v['id_client'],
            'prix_vente'     => self::montant($v['prix_vente']),
            'montant_remise' => self::montant($v['montant_remise']),
            'montant_paye'   => self::montant($v['montant_paye']),
            'statut'         => $v['statut'],
            'date_creation'  => $v['date_vente'],          // v1 : date_vente
            'client_nom'     => $v['client_nom'],
            'client_prenom'  => $v['client_prenom'],
            'modele'         => $v['modele'],
            'matricule'      => $v['matricule'],
            'employe'        => $v['employe'],
        ];
    }

    /** 15000 devient { "valeur": 15000, "devise": "MGA" } */
    private static function montant(mixed $valeur): array
    {
        $nombre = (float) $valeur;
        return [
            'valeur' => floor($nombre) === $nombre ? (int) $nombre : $nombre,
            'devise' => 'MGA',
        ];
    }
}
