<?php
final class VoitureModel extends BaseModel
{
    /** Statuts dans lesquels un véhicule peut être vendu ou loué. */
    private const BOOKABLE = ['disponible'];

    /** Remplace availableVehicle() ET assertVehicleStillAvailable() (appelée dans la transaction). */
    public function findAvailable(int $id): array
    {
        $q = $this->pdo->prepare('SELECT * FROM voiture WHERE id = ? AND archived_at IS NULL');
        $q->execute([$id]);
        $vehicle = $q->fetch(PDO::FETCH_ASSOC);
        if (!$vehicle) {
            throw new DomainException('Véhicule introuvable.');
        }
        if (!in_array($this->currentStatus($id), self::BOOKABLE, true)) {
            throw new DomainException('Ce véhicule n’est plus disponible.');
        }
        return $vehicle;
    }

    public function currentStatus(int $id): ?string
    {
        $q = $this->pdo->prepare(
            'SELECT s.libelle FROM status_vehicule sv
             JOIN status s ON s.id_status = sv.id_status
             WHERE sv.id_vehicule = ?
             ORDER BY sv.date DESC, sv.id DESC LIMIT 1'
        );
        $q->execute([$id]);
        $label = $q->fetchColumn();
        return $label === false ? null : (string)$label;
    }

    public function setStatus(int $id, string $status): void
    {
        $q = $this->pdo->prepare(
            'INSERT INTO status_vehicule (id_vehicule, id_status)
             SELECT ?, id_status FROM status WHERE libelle = ?'
        );
        $q->execute([$id, $status]);
        if ($q->rowCount() === 0) {
            throw new DomainException("Statut de véhicule inconnu : $status.");
        }
    }

    /** À appeler APRÈS la mise à jour de la vente/location (comme dans ton code actuel). */
    public function restoreStatus(int $id): void
    {
        $today = date('Y-m-d');
        if ($this->exists("SELECT 1 FROM vente WHERE id_voiture = ? AND statut = 'confirmee'", [$id])) {
            $status = 'vendu';
        } elseif ($this->exists("SELECT 1 FROM location WHERE id_voiture = ? AND statut = 'en_cours'", [$id])) {
            $status = 'loue';
        } elseif ($this->exists("SELECT 1 FROM vente WHERE id_voiture = ? AND statut = 'en_attente'", [$id])
            || $this->exists(
                "SELECT 1 FROM location WHERE id_voiture = ?
                   AND statut IN ('en_attente', 'confirmee') AND date_fin >= ?",
                [$id, $today]
            )) {
            $status = 'reserve';
        } else {
            $status = 'disponible';
        }
        $this->setStatus($id, $status);
    }
}