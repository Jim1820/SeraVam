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

    /**
     * Remplace AdminService::dashboardStats() : totaux + ventes + activité sur la période choisie.
     * @param array $filters periode, date_debut, date_fin (voir dashboardActivityStats)
     */
    public function adminStats(array $actor, array $filters = []): array
    {
        $this->authorization->requireRole($actor, 'admin');
        $stats = [
            'users'    => (int)$this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'vehicles' => (int)$this->pdo->query('SELECT COUNT(*) FROM voiture')->fetchColumn(),
            'rentals'  => (int)$this->pdo->query('SELECT COUNT(*) FROM location')->fetchColumn(),
            'sales'    => (int)$this->pdo->query('SELECT COUNT(*) FROM vente')->fetchColumn(),
            'confirmed_sales' => (int)$this->pdo->query(
                "SELECT COUNT(*) FROM vente WHERE statut = 'confirmee'"
            )->fetchColumn(),
            'pending_sales' => (int)$this->pdo->query(
                "SELECT COUNT(*) FROM vente WHERE statut = 'en_attente'"
            )->fetchColumn(),
            'sales_revenue' => (float)$this->pdo->query(
                "SELECT COALESCE(SUM(prix_vente - montant_remise), 0)
                 FROM vente WHERE statut = 'confirmee'"
            )->fetchColumn(),
            'sales_payments' => (float)$this->pdo->query(
                "SELECT COALESCE(SUM(montant), 0)
                 FROM paiement WHERE id_vente IS NOT NULL AND statut = 'paye'"
            )->fetchColumn(),
        ];
        return array_merge($stats, $this->dashboardActivityStats($actor, $filters));
    }

    /** Remplace BusinessService::dashboardActivityStats() (admin + gestionnaire). */
    public function dashboardActivityStats(array $actor, array $filters = []): array
    {
        $role = $this->authorization->currentRole($actor);
        if (!in_array($role, ['admin', 'gestionnaire'], true)) {
            throw new DomainException('Ces statistiques sont réservées à l’administration et au gestionnaire.');
        }

        $today = date('Y-m-d');
        $period = is_scalar($filters['periode'] ?? null) ? (string)$filters['periode'] : 'mois';
        $start = '';
        $end = '';
        switch ($period) {
            case 'aujourdhui':
                $start = $end = $today;
                break;
            case '7jours':
                $start = (new DateTimeImmutable($today))->modify('-6 days')->format('Y-m-d');
                $end = $today;
                break;
            case '30jours':
                $start = (new DateTimeImmutable($today))->modify('-29 days')->format('Y-m-d');
                $end = $today;
                break;
            case 'annee':
                $start = date('Y-01-01');
                $end = $today;
                break;
            case 'tout':
                break;
            case 'personnalisee':
                $start = is_scalar($filters['date_debut'] ?? null)
                    ? trim((string)$filters['date_debut'])
                    : '';
                $end = is_scalar($filters['date_fin'] ?? null)
                    ? trim((string)$filters['date_fin'])
                    : '';
                if ($start === '' && $end === '') {
                    $start = date('Y-m-01');
                    $end = $today;
                }
                break;
            case 'mois':
            default:
                $period = 'mois';
                $start = date('Y-m-01');
                $end = $today;
                break;
        }

        if (($start !== '' && !$this->validDate($start))
            || ($end !== '' && !$this->validDate($end))
            || ($start !== '' && $end !== '' && $end < $start)) {
            throw new DomainException('La période choisie est invalide.');
        }

        $operations = "
            SELECT date(v.date_vente) AS registered_on, v.statut,
                   CASE WHEN v.statut = 'confirmee'
                        THEN MAX(0, v.prix_vente - v.montant_remise) ELSE 0 END AS sales_revenue,
                   0 AS rental_revenue, 'vente' AS operation_type
            FROM vente v
            UNION ALL
            SELECT date(COALESCE(
                       (SELECT j.created_at FROM journal_actions j
                        WHERE j.entite = 'location' AND j.entite_id = l.id
                          AND j.action = 'initialisation'
                        ORDER BY j.id LIMIT 1),
                       mv.date_mouvement,
                       l.date_debut
                   )) AS registered_on,
                   l.statut, 0 AS sales_revenue,
                   CASE WHEN l.statut IN ('confirmee', 'en_cours', 'terminee')
                        THEN l.montant_total ELSE 0 END AS rental_revenue,
                   'location' AS operation_type
            FROM location l
            LEFT JOIN mouvement_vehicule mv ON mv.id = l.id_mouvement
        ";

        $where = [];
        $parameters = [];
        if ($start !== '') {
            $where[] = 'registered_on >= ?';
            $parameters[] = $start;
        }
        if ($end !== '') {
            $where[] = 'registered_on <= ?';
            $parameters[] = $end;
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $summaryQuery = $this->pdo->prepare(
            "SELECT COUNT(*) AS orders_in_period,
                    COALESCE(SUM(CASE WHEN operation_type = 'vente' THEN 1 ELSE 0 END), 0) AS sales_in_period,
                    COALESCE(SUM(CASE WHEN operation_type = 'location' THEN 1 ELSE 0 END), 0) AS rentals_in_period,
                    COALESCE(SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END), 0) AS pending_orders,
                    COALESCE(SUM(CASE WHEN operation_type = 'vente' AND statut = 'en_attente' THEN 1 ELSE 0 END), 0) AS pending_sales,
                    COALESCE(SUM(CASE WHEN operation_type = 'location' AND statut = 'en_attente' THEN 1 ELSE 0 END), 0) AS pending_rentals,
                    COALESCE(SUM(sales_revenue + rental_revenue), 0) AS revenue
             FROM ({$operations}) operations{$whereSql}"
        );
        $summaryQuery->execute($parameters);
        $summary = $summaryQuery->fetch(PDO::FETCH_ASSOC);
        $todayQuery = $this->pdo->prepare(
            "SELECT COUNT(*) FROM ({$operations}) operations WHERE registered_on = ?"
        );
        $todayQuery->execute([$today]);

        $duration = null;
        if ($start !== '' && $end !== '') {
            $duration = (int)(new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->days;
        }
        $monthly = $duration === null || $duration > 62;
        $bucketExpression = $monthly ? "substr(registered_on, 1, 7)" : 'registered_on';
        $trendQuery = $this->pdo->prepare(
            "SELECT {$bucketExpression} AS bucket,
                    COALESCE(SUM(sales_revenue), 0) AS sales_revenue,
                    COALESCE(SUM(rental_revenue), 0) AS rental_revenue,
                    SUM(CASE WHEN operation_type = 'vente' THEN 1 ELSE 0 END) AS sales_count,
                    SUM(CASE WHEN operation_type = 'location' THEN 1 ELSE 0 END) AS rentals_count
             FROM ({$operations}) operations{$whereSql}
             GROUP BY bucket ORDER BY bucket"
        );
        $trendQuery->execute($parameters);
        $rows = $trendQuery->fetchAll(PDO::FETCH_ASSOC);

        $series = [];
        foreach ($rows as $row) {
            $series[$row['bucket']] = [
                'sales_revenue' => (float)$row['sales_revenue'],
                'rental_revenue' => (float)$row['rental_revenue'],
                'sales_count' => (int)$row['sales_count'],
                'rentals_count' => (int)$row['rentals_count'],
            ];
        }

        if ($start !== '' && $end !== '' && ($duration === null || $duration <= 3660)) {
            $cursor = new DateTimeImmutable($monthly ? substr($start, 0, 7) . '-01' : $start);
            $last = new DateTimeImmutable($monthly ? substr($end, 0, 7) . '-01' : $end);
            $step = $monthly ? 'P1M' : 'P1D';
            for (; $cursor <= $last; $cursor = $cursor->add(new DateInterval($step))) {
                $bucket = $monthly ? $cursor->format('Y-m') : $cursor->format('Y-m-d');
                if (!isset($series[$bucket])) {
                    $series[$bucket] = [
                        'sales_revenue' => 0.0,
                        'rental_revenue' => 0.0,
                        'sales_count' => 0,
                        'rentals_count' => 0,
                    ];
                }
            }
            ksort($series);
        }

        $trend = [];
        foreach ($series as $bucket => $values) {
            $trend[] = array_merge($values, [
                'label' => $monthly
                    ? DateTimeImmutable::createFromFormat('!Y-m', $bucket)->format('m/Y')
                    : DateTimeImmutable::createFromFormat('!Y-m-d', $bucket)->format('d/m'),
            ]);
        }

        return [
            'orders_today' => (int)$todayQuery->fetchColumn(),
            'orders_in_period' => (int)$summary['orders_in_period'],
            'sales_in_period' => (int)$summary['sales_in_period'],
            'rentals_in_period' => (int)$summary['rentals_in_period'],
            'pending_orders' => (int)$summary['pending_orders'],
            'pending_sales_in_period' => (int)$summary['pending_sales'],
            'pending_rentals_in_period' => (int)$summary['pending_rentals'],
            'revenue' => (float)$summary['revenue'],
            'period' => $period,
            'period_start' => $start,
            'period_end' => $end,
            'trend' => $trend,
            'trend_monthly' => $monthly,
        ];
    }

    /** Remplace BusinessService::dashboardAlerts() (admin + gestionnaire). */
    public function dashboardAlerts(array $actor): array
    {
        $role = $this->authorization->currentRole($actor);
        if (!in_array($role, ['admin', 'gestionnaire'], true)) {
            throw new DomainException('Ces alertes sont réservées à l’administration et au gestionnaire.');
        }

        $lowStock = (int)$this->pdo->query(
            "SELECT COUNT(*) FROM voiture v
             JOIN status_vehicule sv ON sv.id = (
                 SELECT sv2.id FROM status_vehicule sv2
                 WHERE sv2.id_vehicule = v.id ORDER BY sv2.id DESC LIMIT 1
             )
             JOIN status s ON s.id_status = sv.id_status
             WHERE v.archived_at IS NULL AND s.libelle = 'disponible'"
        )->fetchColumn();
        $overdue = (int)$this->pdo->query(
            "SELECT COUNT(*) FROM location
             WHERE statut IN ('confirmee', 'en_cours') AND date_fin < date('now')"
        )->fetchColumn();

        $alerts = [];
        if ($lowStock < 3) {
            $alerts[] = [
                'type' => 'low_stock',
                'level' => 'warning',
                'title' => 'Stock disponible faible',
                'message' => $lowStock . ' véhicule(s) disponible(s), seuil recommandé : 3.',
                'link' => '/manager/vehicles?status=disponible',
                'link_label' => 'Voir les véhicules disponibles',
            ];
        }
        if ($overdue > 0) {
            $alerts[] = [
                'type' => 'overdue',
                'level' => 'danger',
                'title' => 'Locations en retard',
                'message' => $overdue . ' contrat(s) dont la date de fin est dépassée.',
                'link' => '/manager/rentals?overdue=1',
                'link_label' => 'Voir les locations en retard',
            ];
        }
        return $alerts;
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
