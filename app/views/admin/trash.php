<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Corbeille</title><link rel="stylesheet" href="/css/bootstrap.min.css"><link rel="stylesheet" href="/css/madadrive.css"></head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/role_nav.php'; ?>
<main class="container py-4">
  <header class="ts-pagehead">
    <div><small>Administration · Corbeille</small><h1>Véhicules archivés</h1><p>Restaurez un véhicule ou supprimez définitivement un élément de la corbeille.</p></div>
  </header>
  <?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div><?php endif; ?>
  <div class="alert alert-warning">La suppression définitive supprime aussi les ventes, locations, paiements, mouvements et statuts liés à ce véhicule. Cette action est irréversible.</div>
  <div class="card"><div class="table-responsive">
    <table class="table table-striped align-middle mb-0">
      <thead><tr><th>Véhicule</th><th>Prix</th><th>Historique lié</th><th>Archivé le</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($vehicles as $vehicle): ?>
        <tr>
          <td><strong><?= e($vehicle['marque'] . ' ' . $vehicle['modele']) ?></strong><small class="d-block text-muted"><?= e($vehicle['matricule']) ?></small></td>
          <td><?= e(number_format((float)$vehicle['prix'], 0, ',', ' ')) ?> Ar</td>
          <td><?= e($vehicle['sales_count']) ?> vente(s) · <?= e($vehicle['rentals_count']) ?> location(s)</td>
          <td><?= e($vehicle['archived_at']) ?></td>
          <td class="text-end">
            <div class="d-flex justify-content-end gap-2">
              <form method="post" action="/admin/trash/restore">
                <?= Csrf::field() ?><input type="hidden" name="vehicle_id" value="<?= e($vehicle['id']) ?>">
                <button class="btn btn-sm btn-outline-primary" type="submit">Restaurer</button>
              </form>
              <form method="post" action="/admin/trash/delete" onsubmit="return confirm('Supprimer définitivement ce véhicule et toutes ses données liées ?')">
                <?= Csrf::field() ?><input type="hidden" name="vehicle_id" value="<?= e($vehicle['id']) ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit">Supprimer définitivement</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$vehicles): ?><tr><td colspan="5" class="text-center text-muted py-4">La corbeille est vide.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div></div>
</main>
</body>
</html>
