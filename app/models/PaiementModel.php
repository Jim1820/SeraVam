<?php
final class PaiementModel extends BaseModel
{
    public function paidForSale(int $saleId): float
    {
        return $this->sum('id_vente', $saleId);
    }

    public function paidForLocation(int $rentalId): float
    {
        return $this->sum('id_location', $rentalId);
    }

    /** $type = 'vente' ou 'location'. */
    public function assertNoUnrefunded(string $type, int $id): void
    {
        $column = $type === 'vente' ? 'id_vente' : 'id_location';
        if ($this->exists("SELECT 1 FROM paiement WHERE $column = ? AND statut = 'paye'", [$id])) {
            throw new DomainException('Des paiements non remboursés existent : remboursez-les avant d’annuler.');
        }
    }

    private function sum(string $column, int $id): float
    {
        $q = $this->pdo->prepare(
            "SELECT COALESCE(SUM(montant), 0) FROM paiement WHERE $column = ? AND statut = 'paye'"
        );
        $q->execute([$id]);
        return (float)$q->fetchColumn();
    }
}