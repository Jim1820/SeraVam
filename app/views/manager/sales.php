<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Gestion des ventes</title><link rel="stylesheet" href="/css/bootstrap.min.css"></head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/role_nav.php'; ?>
<main class="container py-4">
  <h1 class="h3 mb-4">Gestion des ventes</h1>
  <?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
  <div class="card"><div class="table-responsive">
    <table class="table table-striped align-middle mb-0">
      <thead><tr><th>Vente</th><th>Client / véhicule</th><th>Montant</th><th>Modifier</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($sales as $sale): ?>
        <tr>
          <td>#<?= e($sale['id']) ?><br><span class="badge text-bg-secondary"><?= e($sale['statut']) ?></span><br><small><?= e($sale['date_vente']) ?></small></td>
          <td><?= e($sale['client_prenom'] . ' ' . $sale['client_nom']) ?><br><?= e($sale['modele'] . ' · ' . $sale['matricule']) ?><br><small>Employé : <?= e($sale['employe'] ?? '') ?></small></td>
          <td><?= e(number_format((float)$sale['prix_vente'] - (float)$sale['montant_remise'], 0, ',', ' ')) ?> Ar</td>
          <td>
            <?php if ($sale['statut'] !== 'annulee'): ?>
            <form method="post" action="/manager/sales/update" class="d-flex gap-2">
              <?= Csrf::field() ?><input type="hidden" name="sale_id" value="<?= e($sale['id']) ?>">
              <select class="form-select form-select-sm" name="client_id" required>
                <?php foreach ($clients as $client): ?>
                  <option value="<?= e($client['id']) ?>" <?= (int)$client['id'] === (int)$sale['id_client'] ? 'selected' : '' ?>><?= e($client['nom'] . ' ' . $client['prenom']) ?></option>
                <?php endforeach; ?>
              </select>
              <input class="form-control form-control-sm" type="number" min="0" step="1" name="prix_vente" value="<?= e($sale['prix_vente']) ?>" required>
              <button class="btn btn-sm btn-outline-primary">Modifier</button>
            </form>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($sale['statut'] === 'en_attente'): ?>
              <form method="post" action="/manager/sales/action" class="mb-1"><?= Csrf::field() ?><input type="hidden" name="sale_id" value="<?= e($sale['id']) ?>"><input type="hidden" name="action" value="confirmer"><button class="btn btn-sm btn-success">Valider</button></form>
            <?php endif; ?>
            <?php if ($sale['statut'] !== 'annulee'): ?>
              <form method="post" action="/manager/sales/action" onsubmit="return confirm('Annuler cette vente ?')"><?= Csrf::field() ?><input type="hidden" name="sale_id" value="<?= e($sale['id']) ?>"><input type="hidden" name="action" value="annuler"><input class="form-control form-control-sm mb-1" name="motif" placeholder="Motif d’annulation"><button class="btn btn-sm btn-outline-danger">Annuler</button></form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$sales): ?><tr><td colspan="5" class="text-center text-muted py-4">Aucune vente.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div></div>
</main>
</body>
</html>
