<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Rapports</title><link rel="stylesheet" href="/css/bootstrap.min.css"><link rel="stylesheet" href="/css/madadrive.css"></head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/role_nav.php'; ?>
<main class="container py-4">
  <h1 class="h3 mb-4">Rapports et statistiques</h1>
  <?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
  <form method="get" action="/manager/reports" class="card card-body mb-4">
    <div class="row g-2 align-items-end">
      <div class="col-sm-5"><label class="form-label" for="date-debut">Du</label><input class="form-control" id="date-debut" type="date" name="date_debut" value="<?= e($stats['period_start']) ?>"></div>
      <div class="col-sm-5"><label class="form-label" for="date-fin">Au</label><input class="form-control" id="date-fin" type="date" name="date_fin" value="<?= e($stats['period_end']) ?>"></div>
      <div class="col-sm-2"><button class="btn btn-primary w-100">Filtrer</button></div>
    </div>
  </form>
  <div class="row g-3">
    <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted">Ventes confirmées</div><div class="h4"><?= e(number_format($stats['sales'], 0, ',', ' ')) ?> Ar</div></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted">Locations confirmées / terminées</div><div class="h4"><?= e(number_format($stats['rentals'], 0, ',', ' ')) ?> Ar</div></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted">Paiements reçus</div><div class="h4"><?= e(number_format($stats['payments'], 0, ',', ' ')) ?> Ar</div></div></div></div>
  </div>
  <div class="card mt-4"><div class="card-header">Véhicules par statut</div><div class="table-responsive">
    <table class="table table-striped mb-0"><thead><tr><th>Statut</th><th>Nombre</th></tr></thead><tbody>
    <?php foreach ($stats['fleet'] as $row): ?><tr><td><?= e($row['libelle']) ?></td><td><?= e($row['total']) ?></td></tr><?php endforeach; ?>
    <?php if (!$stats['fleet']): ?><tr><td colspan="2" class="text-center text-muted">Aucun véhicule.</td></tr><?php endif; ?>
    </tbody></table>
  </div></div>
  <p class="text-muted mt-3">Les montants sont calculés<?= $stats['period_start'] || $stats['period_end'] ? ' sur la période sélectionnée' : ' depuis le début des enregistrements' ?>. Le parc automobile présente l’état actuel.</p>
</main>
</body>
</html>
