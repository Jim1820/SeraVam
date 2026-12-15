<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Traitement des locations</title><link rel="stylesheet" href="/css/bootstrap.min.css"><link rel="stylesheet" href="/css/madadrive.css"></head>
<body class="bg-light ts-app-body">
<?php include __DIR__ . '/../partials/role_nav.php'; ?>
<main class="container py-4 ts-app-main">
  <header class="ts-pagehead">
    <div><small>Espace gestionnaire · Exploitation</small><h1>Traitement des locations</h1><p>Consultez et traitez chaque contrat depuis sa fiche dédiée.</p></div>
    <div class="ts-actions"><span class="md-count-pill"><?= count($rentals) ?> dossier<?= count($rentals) === 1 ? '' : 's' ?></span></div>
  </header>
  <?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div><?php endif; ?>
  <?php if ($filters['overdue']): ?>
    <div class="alert alert-warning">Liste filtrée : locations dont la date de fin est dépassée.</div>
  <?php endif; ?>
  <div class="ts-tablewrap">
      <table class="ts-table">
        <thead><tr><th>Dossier</th><th>Client</th><th>Véhicule</th><th>Période</th><th>Total</th><th>État</th><th class="text-end">Traitement</th></tr></thead>
        <tbody>
        <?php foreach ($rentals as $rental):
          $status = [
              'en_attente' => ['En attente', 'ts-chip--orange'],
              'confirmee' => ['Confirmée', 'ts-chip--blue'],
              'en_cours' => ['En cours', 'ts-chip--green'],
              'terminee' => ['Terminée', ''],
              'annulee' => ['Annulée', ''],
          ][$rental['statut']] ?? [$rental['statut'], ''];
        ?>
          <tr>
            <td><span class="fw-bold">Location #<?= e($rental['id']) ?></span><small class="d-block text-muted">Vendeur : <?= e($rental['employe'] ?? '—') ?></small></td>
            <td class="fw-semibold"><?= e(trim($rental['client_prenom'] . ' ' . $rental['client_nom'])) ?></td>
            <td><span class="fw-semibold"><?= e($rental['modele']) ?></span><small class="d-block text-muted"><?= e($rental['matricule']) ?></small></td>
            <td><?= e($rental['date_debut']) ?><small class="d-block text-muted">au <?= e($rental['date_fin']) ?></small></td>
            <td class="fw-bold"><?= e(number_format((float)$rental['montant_total'], 0, ',', ' ')) ?> Ar</td>
            <td><span class="ts-chip <?= e($status[1]) ?>"><i></i><?= e($status[0]) ?></span></td>
            <td class="text-end"><a class="ts-btn ts-btn--secondary ts-btn--sm" href="/manager/rentals/<?= e($rental['id']) ?>">Ouvrir le dossier</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rentals): ?><tr><td colspan="7" class="text-center text-muted py-5">Aucune location à traiter.</td></tr><?php endif; ?>
        </tbody>
      </table>
  </div>
</main>
</body>
</html>
