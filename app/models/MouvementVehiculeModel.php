<?php
final class MouvementVehiculeModel extends BaseModel
{
    /** $type = 'vente' ou 'location' (libellé de type_service). */
    public function create(int $vehicleId, string $type): int
    {
        $q = $this->pdo->prepare(
            'INSERT INTO mouvement_vehicule (id_voiture, id_type_service)
             SELECT ?, id_type_service FROM type_service WHERE libelle = ?'
        );
        $q->execute([$vehicleId, $type]);
        if ($q->rowCount() === 0) {
            throw new DomainException("Type de service inconnu : $type.");
        }
        return (int)$this->pdo->lastInsertId();
    }
}