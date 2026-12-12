<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Paiements</title><link rel="stylesheet" href="/css/bootstrap.min.css"><link rel="stylesheet" href="/css/madadrive.css"></head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/role_nav.php'; ?>
<main class="container py-4">
  <h1 class="h3 mb-4">Gestion des paiements</h1>
  <?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
  <section class="card mb-4"><div class="card-header">Enregistrer un paiement reçu</div><div class="card-body">
    <form class="row g-2" method="post" action="/manager/payments">
      <?= Csrf::field() ?>
      <div class="col-lg-5"><label class="form-label" for="sale_id">Vente (laisser vide si paiement de location)</label>
        <select class="form-select" id="sale_id" name="sale_id"><option value="">Aucune</option>
          <?php foreach ($operations as $operation): if ($operation['type'] === 'vente' && (float)$operation['total'] > (float)$operation['paye']): ?>
            <option value="<?= e($operation['id']) ?>">Vente #<?= e($operation['id']) ?> · <?= e($operation['client'] . ' · ' . $operation['vehicule']) ?> · reste <?= e(number_format((float)$operation['total'] - (float)$operation['paye'], 0, ',', ' ')) ?> Ar</option>
          <?php endif; endforeach; ?>
        </select>
      </div>
      <div class="col-lg-5"><label class="form-label" for="rental_id">Location (laisser vide si paiement de vente)</label>
        <select class="form-select" id="rental_id" name="rental_id"><option value="">Aucune</option>
          <?php foreach ($operations as $operation): if ($operation['type'] === 'location' && (float)$operation['total'] > (float)$operation['paye']): ?>
            <option value="<?= e($operation['id']) ?>">Location #<?= e($operation['id']) ?> · <?= e($operation['client'] . ' · ' . $operation['vehicule']) ?> · reste <?= e(number_format((float)$operation['total'] - (float)$operation['paye'], 0, ',', ' ')) ?> Ar</option>
          <?php endif; endforeach; ?>
        </select>
      </div>
      <div class="col-md-3"><label class="form-label" for="montant">Montant reçu</label><input class="form-control" id="montant" name="montant" type="number" min="1" step="1" required></div>
      <div class="col-md-3"><label class="form-label" for="moyen">Moyen</label><select class="form-select" id="moyen" name="moyen" required><option value="especes">Espèces</option><option value="virement">Virement</option><option value="mobile_money">Mobile money</option><option value="carte">Carte (saisie manuelle uniquement)</option><option value="autre">Autre</option></select></div>
      <div class="col-md-3"><label class="form-label" for="reference">Référence</label><input class="form-control" id="reference" name="reference"></div>
      <div class="col-md-3"><label class="form-label" for="note">Note</label><input class="form-control" id="note" name="note"></div>
      <div class="col-12"><button class="btn btn-success" type="submit">Enregistrer comme payé</button></div>
    </form>
  </div></section>
  <div class="card"><div class="table-responsive"><table class="table table-striped mb-0">
    <thead><tr><th>Date</th><th>Opération</th><th>Client / véhicule</th><th>Montant</th><th>Moyen</th><th>Référence</th><th>Action</th></tr></thead><tbody>
    <?php foreach ($payments as $payment): ?>
      <tr><td><?= e($payment['date_paiement']) ?></td><td><?= e($payment['id_vente'] ? 'Vente #' . $payment['id_vente'] : 'Location #' . $payment['id_location']) ?></td><td><?= e(($payment['client_nom'] ?? '') . ' · ' . ($payment['modele'] ?? '')) ?></td><td><?= e(number_format((float)$payment['montant'], 0, ',', ' ')) ?> Ar</td><td><?= e($payment['moyen']) ?> · <?= e($payment['statut']) ?></td><td><?= e($payment['reference'] ?? '') ?></td><td>
        <?php if ($payment['statut'] === 'paye'): ?>
          <form method="post" action="/manager/payments/refund" onsubmit="return confirm('Confirmer le remboursement enregistré ?')">
            <?= Csrf::field() ?><input type="hidden" name="payment_id" value="<?= e($payment['id']) ?>">
            <button class="btn btn-sm btn-outline-danger">Rembourser</button>
          </form>
        <?php else: ?>—<?php endif; ?>
      </td></tr>
    <?php endforeach; ?>
    <?php if (!$payments): ?><tr><td colspan="7" class="text-center text-muted py-4">Aucun paiement.</td></tr><?php endif; ?>
    </tbody>
  </table></div></div>
</main>
</body>
</html>
