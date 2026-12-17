<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Espace gestionnaire</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
  <link rel="stylesheet" href="/css/madadrive.css">
</head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/role_nav.php'; ?>
<main class="container py-4">
  <h1 class="h3 mb-4">Tableau de bord gestionnaire</h1>
  <?php $alerts = $stats['alerts'] ?? []; include __DIR__ . '/../partials/dashboard_alerts.php'; ?>
  <?php include __DIR__ . '/../partials/dashboard_analytics.php'; ?>
  <div class="row g-3 mb-4">
    <div class="col-md-6"><div class="card h-100"><div class="card-body">
      <div class="text-muted">Paiements enregistrés (tout l’historique)</div>
      <div class="display-6"><?= e(number_format($stats['payments'], 0, ',', ' ')) ?> Ar</div>
    </div></div></div>
  </div>
  <div class="card mt-4"><div class="card-header">Parc automobile par statut</div><div class="table-responsive">
    <table class="table table-striped mb-0"><thead><tr><th>Statut</th><th>Nombre</th></tr></thead><tbody>
    <?php foreach ($stats['fleet'] as $row): ?><tr><td><?= e($row['libelle']) ?></td><td><?= e($row['total']) ?></td></tr><?php endforeach; ?>
    <?php if (!$stats['fleet']): ?><tr><td colspan="2" class="text-muted text-center">Aucun véhicule.</td></tr><?php endif; ?>
    </tbody></table>
  </div></div>
  <p class="text-muted mt-3">Le chiffre d’affaires correspond aux ventes confirmées et aux locations confirmées, en cours ou terminées. Les commandes en attente et annulées ne sont pas incluses dans ce montant.</p>
</main>
</body>
</html>
