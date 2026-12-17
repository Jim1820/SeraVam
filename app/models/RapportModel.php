<?php
final class RapportModel extends BaseModel
{
    /** Remplace BusinessService::reports(). */
    public function reports(array $actor, array $filters = []): array
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $start = trim((string)($filters['date_debut'] ?? ''));
        $end   = trim((string)($filters['date_fin'] ?? ''));
        if (($start !== '' && !$this->validDate($start))
            || ($end !== '' && !$this->validDate($end))
            || ($start !== '' && $end !== '' && $end < $start)) {
            throw new DomainException('La période du rapport est invalide.');
        }
        $saleRange   = $this->dateRangeSql('date_vente', $start, $end);
        $rentalRange = $this->dateRangeSql('date_debut', $start, $end);

        return [
            'fleet' => $this->pdo->query(
                'SELECT s.libelle, COUNT(*) AS total
                 FROM voiture v
                 JOIN status_vehicule sv ON sv.id = (
                     SELECT sv2.id FROM status_vehicule sv2
                     WHERE sv2.id_vehicule = v.id ORDER BY sv2.id DESC LIMIT 1
                 )
                 JOIN status s ON s.id_status = sv.id_status
                 WHERE v.archived_at IS NULL GROUP BY s.libelle ORDER BY s.libelle'
            )->fetchAll(PDO::FETCH_ASSOC),
            'sales' => $this->sumForPeriod(
                "SELECT COALESCE(SUM(prix_vente - montant_remise), 0) FROM vente WHERE statut = 'confirmee'",
                'date_vente', $start, $end
            ),
            'rentals' => $this->sumForPeriod(
                "SELECT COALESCE(SUM(montant_total), 0) FROM location WHERE statut IN ('confirmee', 'en_cours', 'terminee')",
                'date_debut', $start, $end
            ),
            'payments' => $this->sumForPeriod(
                "SELECT COALESCE(SUM(montant), 0) FROM paiement WHERE statut = 'paye'",
                'date_paiement', $start, $end
            ),
            'pending_sales' => (int)$this->pdo->query(
                "SELECT COUNT(*) FROM vente WHERE statut = 'en_attente'{$saleRange}"
            )->fetchColumn(),
            'pending_rentals' => (int)$this->pdo->query(
                "SELECT COUNT(*) FROM location WHERE statut = 'en_attente'{$rentalRange}"
            )->fetchColumn(),
            'period_start' => $start,
            'period_end'   => $end,
        ];
    }

    /** Remplace AdminService::dashboardStats(). */
    public function adminStats(array $actor): array
    {
        $this->authorization->requireRole($actor, 'admin');
        return [
            'users'    => (int)$this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'vehicles' => (int)$this->pdo->query('SELECT COUNT(*) FROM voiture')->fetchColumn(),
            'rentals'  => (int)$this->pdo->query('SELECT COUNT(*) FROM location')->fetchColumn(),
            'sales'    => (int)$this->pdo->query('SELECT COUNT(*) FROM vente')->fetchColumn(),
        ];
    }

    private function validDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    /** Les dates sont validées par validDate() avant d'arriver ici. */
    private function dateRangeSql(string $column, string $start, string $end): string
    {
        $conditions = [];
        if ($start !== '') {
            $conditions[] = "date({$column}) >= '{$start}'";
        }
        if ($end !== '') {
            $conditions[] = "date({$column}) <= '{$end}'";
        }
        return $conditions ? ' AND ' . implode(' AND ', $conditions) : '';
    }

    private function sumForPeriod(string $sql, string $column, string $start, string $end): float
    {
        return (float)$this->pdo->query($sql . $this->dateRangeSql($column, $start, $end))->fetchColumn();
    }
}
