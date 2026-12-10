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
  <div class="row g-3">
    <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted">Ventes à valider</div><div class="display-6"><?= e($stats['pending_sales']) ?></div></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted">Locations à valider</div><div class="display-6"><?= e($stats['pending_rentals']) ?></div></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted">Paiements enregistrés</div><div class="display-6"><?= e(number_format($stats['payments'], 0, ',', ' ')) ?> Ar</div></div></div></div>
  </div>
  <div class="card mt-4"><div class="card-header">Parc automobile par statut</div><div class="table-responsive">
    <table class="table table-striped mb-0"><thead><tr><th>Statut</th><th>Nombre</th></tr></thead><tbody>
    <?php foreach ($stats['fleet'] as $row): ?><tr><td><?= e($row['libelle']) ?></td><td><?= e($row['total']) ?></td></tr><?php endforeach; ?>
    <?php if (!$stats['fleet']): ?><tr><td colspan="2" class="text-muted text-center">Aucun véhicule.</td></tr><?php endif; ?>
    </tbody></table>
  </div></div>
  <p class="text-muted mt-3">Le rapport financier prend en compte les ventes confirmées, les locations actives/terminées et les paiements manuellement enregistrés.</p>
</main>
</body>
</html>
