<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Administration</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
  <link rel="stylesheet" href="/css/madadrive.css">
</head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/role_nav.php'; ?>

<main class="container py-4">
  <h1 class="h3 mb-4">Tableau de bord général</h1>
  <div class="row g-3">
    <div class="col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body">
      <div class="text-muted">Comptes utilisateurs</div><div class="display-6"><?= e($stats['users']) ?></div>
    </div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body">
      <div class="text-muted">Véhicules</div><div class="display-6"><?= e($stats['vehicles']) ?></div>
    </div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body">
      <div class="text-muted">Locations</div><div class="display-6"><?= e($stats['rentals']) ?></div>
    </div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body">
      <div class="text-muted">Ventes enregistrées</div><div class="display-6"><?= e($stats['sales']) ?></div>
    </div></div></div>
  </div>
  <?php include __DIR__ . '/../partials/dashboard_analytics.php'; ?>
  <h2 class="h5 mt-4 mb-3">Totaux des ventes (tout l’historique)</h2>
  <div class="row g-3">
    <div class="col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body">
      <div class="text-muted">Ventes confirmées</div><div class="display-6"><?= e($stats['confirmed_sales']) ?></div>
    </div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body">
      <div class="text-muted">Ventes à valider</div><div class="display-6"><?= e($stats['pending_sales']) ?></div>
    </div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body">
      <div class="text-muted">Montant des ventes confirmées</div><div class="h4 mt-2"><?= e(number_format($stats['sales_revenue'], 0, ',', ' ')) ?> Ar</div>
    </div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body">
      <div class="text-muted">Paiements reçus pour les ventes</div><div class="h4 mt-2"><?= e(number_format($stats['sales_payments'], 0, ',', ' ')) ?> Ar</div>
    </div></div></div>
  </div>
  <p class="text-muted mt-3">Les statistiques affichent le total des enregistrements et montants depuis le début de l’activité, sans filtre de période.</p>
  <a class="btn btn-primary" href="/admin/users">Gérer les comptes</a>
  <a class="btn btn-outline-secondary" href="/admin/history">Consulter l’historique</a>
</main>
</body>
</html>
