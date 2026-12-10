<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Traitement des ventes</title><link rel="stylesheet" href="/css/bootstrap.min.css"><link rel="stylesheet" href="/css/madadrive.css"></head>
<body class="bg-light ts-app-body">
<?php include __DIR__ . '/../partials/role_nav.php'; ?>
<main class="container py-4 ts-app-main">
  <header class="ts-pagehead">
    <div><small>Espace gestionnaire · Commercial</small><h1>Traitement des ventes</h1><p>Ouvrez une vente pour vérifier ses informations, l’ajuster ou la valider.</p></div>
    <div class="ts-actions"><span class="md-count-pill"><?= count($sales) ?> dossier<?= count($sales) === 1 ? '' : 's' ?></span></div>
  </header>
  <?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div><?php endif; ?>
  <div class="ts-tablewrap">
      <table class="ts-table">
        <thead><tr><th>Dossier</th><th>Client</th><th>Véhicule</th><th>Montant net</th><th>État</th><th class="text-end">Traitement</th></tr></thead>
        <tbody>
        <?php foreach ($sales as $sale):
          $status = [
              'en_attente' => ['En attente', 'ts-chip--orange'],
              'confirmee' => ['Confirmée', 'ts-chip--green'],
              'annulee' => ['Annulée', ''],
          ][$sale['statut']] ?? [$sale['statut'], ''];
          $net = max(0, (float)$sale['prix_vente'] - (float)$sale['montant_remise']);
        ?>
          <tr>
            <td><span class="fw-bold">Vente #<?= e($sale['id']) ?></span><small class="d-block text-muted"><?= e($sale['date_vente']) ?></small></td>
            <td><span class="fw-semibold"><?= e(trim($sale['client_prenom'] . ' ' . $sale['client_nom'])) ?></span><small class="d-block text-muted">Vendeur : <?= e($sale['employe'] ?? '—') ?></small></td>
            <td><span class="fw-semibold"><?= e($sale['modele']) ?></span><small class="d-block text-muted"><?= e($sale['matricule']) ?></small></td>
            <td><span class="fw-bold"><?= e(number_format($net, 0, ',', ' ')) ?> Ar</span><?php if ((float)$sale['montant_remise'] > 0): ?><small class="d-block text-muted">Remise : <?= e(number_format((float)$sale['montant_remise'], 0, ',', ' ')) ?> Ar</small><?php endif; ?></td>
            <td><span class="ts-chip <?= e($status[1]) ?>"><i></i><?= e($status[0]) ?></span></td>
            <td class="text-end"><a class="ts-btn ts-btn--secondary ts-btn--sm" href="/manager/sales/<?= e($sale['id']) ?>"><?= $sale['statut'] === 'en_attente' ? 'Paiement & traitement' : 'Ouvrir le dossier' ?></a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$sales): ?><tr><td colspan="6" class="text-center text-muted py-5">Aucune vente à traiter.</td></tr><?php endif; ?>
        </tbody>
      </table>
  </div>
</main>
</body>
</html>
