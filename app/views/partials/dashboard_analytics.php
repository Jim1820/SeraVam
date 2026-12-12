<?php
$trend = $stats['trend'] ?? [];
$maximumRevenue = 0.0;
foreach ($trend as $point) {
    $maximumRevenue = max(
        $maximumRevenue,
        (float)$point['sales_revenue'] + (float)$point['rental_revenue']
    );
}
$maximumRevenue = max(1.0, $maximumRevenue);
?>
<?php if (!empty($flash)): ?>
  <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
<?php endif; ?>

<section class="ts-dashboard-analytics" aria-labelledby="activity-title">
  <header class="ts-pagehead">
    <div>
      <small>Vue d’ensemble</small>
      <h2 id="activity-title">Activité commerciale</h2>
      <p>Suivez les commandes et le chiffre d’affaires des ventes et locations.</p>
    </div>
  </header>

  <form method="get" action="<?= e($user['role'] === 'admin' ? '/admin' : '/manager') ?>" class="card card-body mb-4">
    <div class="row g-3 align-items-end">
      <div class="col-md-4">
        <label class="form-label" for="dashboard-period">Période</label>
        <select class="form-select" id="dashboard-period" name="periode">
          <?php foreach ([
              'aujourdhui' => 'Aujourd’hui',
              '7jours' => '7 derniers jours',
              '30jours' => '30 derniers jours',
              'mois' => 'Ce mois',
              'annee' => 'Cette année',
              'tout' => 'Tout l’historique',
              'personnalisee' => 'Période personnalisée',
          ] as $value => $label): ?>
            <option value="<?= e($value) ?>" <?= $stats['period'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="dashboard-start">Du</label>
        <input class="form-control" id="dashboard-start" name="date_debut" type="date"
               value="<?= e($stats['period'] === 'personnalisee' ? $stats['period_start'] : '') ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label" for="dashboard-end">Au</label>
        <input class="form-control" id="dashboard-end" name="date_fin" type="date"
               value="<?= e($stats['period'] === 'personnalisee' ? $stats['period_end'] : '') ?>">
      </div>
      <div class="col-md-2">
        <button class="btn btn-primary w-100" type="submit">Appliquer</button>
      </div>
    </div>
    <small class="form-text mt-2">Les dates « Du » et « Au » s’appliquent à la période personnalisée. Les commandes du jour restent calculées sur la date actuelle.</small>
  </form>

  <div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
      <article class="card h-100"><div class="card-body">
        <div class="text-muted">Commandes du jour</div>
        <div class="display-6"><?= e($stats['orders_today']) ?></div>
        <small class="text-muted">Ventes + locations enregistrées aujourd’hui</small>
      </div></article>
    </div>
    <div class="col-sm-6 col-xl-3">
      <article class="card h-100"><div class="card-body">
        <div class="text-muted">Chiffre d’affaires</div>
        <div class="h4 mt-2"><?= e(number_format($stats['revenue'], 0, ',', ' ')) ?> Ar</div>
        <small class="text-muted">Montants nets des ventes confirmées et locations validées</small>
      </div></article>
    </div>
    <div class="col-sm-6 col-xl-3">
      <article class="card h-100"><div class="card-body">
        <div class="text-muted">Commandes en attente</div>
        <div class="display-6"><?= e($stats['pending_orders']) ?></div>
        <small class="text-muted"><?= e($stats['pending_sales_in_period']) ?> ventes · <?= e($stats['pending_rentals_in_period']) ?> locations sur la période</small>
      </div></article>
    </div>
    <div class="col-sm-6 col-xl-3">
      <article class="card h-100"><div class="card-body">
        <div class="text-muted">Commandes sur la période</div>
        <div class="display-6"><?= e($stats['orders_in_period']) ?></div>
        <small class="text-muted"><?= e($stats['sales_in_period']) ?> ventes · <?= e($stats['rentals_in_period']) ?> locations, tous statuts</small>
      </div></article>
    </div>
  </div>

  <section class="card mb-4" aria-labelledby="revenue-trend-title">
    <div class="card-header">
      <h3 id="revenue-trend-title" class="h6 mb-0">Évolution du chiffre d’affaires</h3>
    </div>
    <div class="card-body">
      <div class="ts-dashboard-legend" aria-label="Légende">
        <span><i class="ts-dashboard-legend__sales"></i>Ventes</span>
        <span><i class="ts-dashboard-legend__rentals"></i>Locations</span>
      </div>
      <?php if ($trend): ?>
        <div class="ts-dashboard-chart" role="img" aria-label="Graphique du chiffre d’affaires des ventes et locations par période">
          <?php foreach ($trend as $point):
            $sales = (float)$point['sales_revenue'];
            $rentals = (float)$point['rental_revenue'];
            $salesHeight = $sales > 0 ? max(2, $sales / $maximumRevenue * 100) : 0;
            $rentalHeight = $rentals > 0 ? max(2, $rentals / $maximumRevenue * 100) : 0;
          ?>
            <div class="ts-dashboard-chart__column">
              <div class="ts-dashboard-chart__bars">
                <span class="ts-dashboard-chart__bar ts-dashboard-chart__bar--sales"
                      style="height:<?= e($salesHeight) ?>%"
                      title="Ventes : <?= e(number_format($sales, 0, ',', ' ')) ?> Ar · <?= e($point['sales_count']) ?> commande(s)"></span>
                <span class="ts-dashboard-chart__bar ts-dashboard-chart__bar--rentals"
                      style="height:<?= e($rentalHeight) ?>%"
                      title="Locations : <?= e(number_format($rentals, 0, ',', ' ')) ?> Ar · <?= e($point['rentals_count']) ?> commande(s)"></span>
              </div>
              <span class="ts-dashboard-chart__label"><?= e($point['label']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
        <p class="small text-muted mt-3 mb-0">
          <?= $stats['trend_monthly'] ? 'Regroupement par mois' : 'Regroupement par jour' ?>.
          Les infobulles indiquent le montant et le nombre de commandes de chaque type.
        </p>
      <?php else: ?>
        <p class="text-muted mb-0">Aucune commande enregistrée sur cette période.</p>
      <?php endif; ?>
    </div>
  </section>
</section>
