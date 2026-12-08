<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Gestion des locations</title><link rel="stylesheet" href="/css/bootstrap.min.css"></head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/role_nav.php'; ?>
<main class="container py-4">
  <h1 class="h3 mb-4">Gestion des locations</h1>
  <?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
  <div class="card"><div class="table-responsive">
    <table class="table table-striped align-middle mb-0">
      <thead><tr><th>Location</th><th>Client / véhicule</th><th>Dates</th><th>Modifier / prolonger</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($rentals as $rental): ?>
        <tr>
          <td>#<?= e($rental['id']) ?><br><span class="badge text-bg-secondary"><?= e($rental['statut']) ?></span><br><small>Employé : <?= e($rental['employe'] ?? '') ?></small></td>
          <td><?= e($rental['client_prenom'] . ' ' . $rental['client_nom']) ?><br><?= e($rental['modele'] . ' · ' . $rental['matricule']) ?></td>
          <td><?= e($rental['date_debut']) ?> → <?= e($rental['date_fin']) ?><br><?= e(number_format((float)$rental['montant_total'], 0, ',', ' ')) ?> Ar</td>
          <td>
            <?php if (!in_array($rental['statut'], ['annulee', 'terminee'], true)): ?>
            <form method="post" action="/manager/rentals/update" class="d-grid gap-1">
              <?= Csrf::field() ?><input type="hidden" name="rental_id" value="<?= e($rental['id']) ?>">
              <select class="form-select form-select-sm" name="client_id" required>
                <?php foreach ($clients as $client): ?>
                  <option value="<?= e($client['id']) ?>" <?= (int)$client['id'] === (int)$rental['id_client'] ? 'selected' : '' ?>><?= e($client['nom'] . ' ' . $client['prenom']) ?></option>
                <?php endforeach; ?>
              </select>
              <input class="form-control form-control-sm" name="date_debut" type="date" value="<?= e($rental['date_debut']) ?>" required>
              <input class="form-control form-control-sm" name="date_fin" type="date" value="<?= e($rental['date_fin']) ?>" required>
              <input class="form-control form-control-sm" name="prix_jour" type="number" min="0" step="1" value="<?= e($rental['prix_jour']) ?>" required>
              <button class="btn btn-sm btn-outline-primary">Enregistrer</button>
            </form>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($rental['statut'] === 'en_attente'): ?>
              <form method="post" action="/manager/rentals/action" class="mb-1"><?= Csrf::field() ?><input type="hidden" name="rental_id" value="<?= e($rental['id']) ?>"><input type="hidden" name="action" value="confirmer"><button class="btn btn-sm btn-success">Valider</button></form>
            <?php endif; ?>
            <?php if (in_array($rental['statut'], ['confirmee', 'en_cours'], true)): ?>
              <?php if ($rental['statut'] === 'confirmee' && $rental['date_debut'] <= date('Y-m-d') && $rental['date_fin'] >= date('Y-m-d')): ?>
                <form method="post" action="/manager/rentals/action" class="mb-1"><?= Csrf::field() ?><input type="hidden" name="rental_id" value="<?= e($rental['id']) ?>"><input type="hidden" name="action" value="demarrer"><button class="btn btn-sm btn-outline-success">Démarrer</button></form>
              <?php endif; ?>
              <form method="post" action="/manager/rentals/action" class="mb-1"><?= Csrf::field() ?><input type="hidden" name="rental_id" value="<?= e($rental['id']) ?>"><input type="hidden" name="action" value="prolonger"><input class="form-control form-control-sm mb-1" type="date" name="date_fin" min="<?= e($rental['date_fin']) ?>" required><button class="btn btn-sm btn-outline-primary">Prolonger</button></form>
              <form method="post" action="/manager/rentals/action" class="mb-1"><?= Csrf::field() ?><input type="hidden" name="rental_id" value="<?= e($rental['id']) ?>"><input type="hidden" name="action" value="terminer"><button class="btn btn-sm btn-outline-success">Terminer</button></form>
            <?php endif; ?>
            <?php if (!in_array($rental['statut'], ['annulee', 'terminee'], true)): ?>
              <form method="post" action="/manager/rentals/action" onsubmit="return confirm('Annuler cette location ?')"><?= Csrf::field() ?><input type="hidden" name="rental_id" value="<?= e($rental['id']) ?>"><input type="hidden" name="action" value="annuler"><input class="form-control form-control-sm mb-1" name="motif" placeholder="Motif d’annulation"><button class="btn btn-sm btn-outline-danger">Annuler</button></form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rentals): ?><tr><td colspan="5" class="text-center text-muted py-4">Aucune location.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div></div>
</main>
</body>
</html>
