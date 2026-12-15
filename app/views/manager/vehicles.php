<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Gestion du parc</title><link rel="stylesheet" href="/css/bootstrap.min.css"><link rel="stylesheet" href="/css/madadrive.css"></head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/role_nav.php'; ?>
<main class="container py-4">
  <h1 class="h3 mb-4">Gestion du parc automobile</h1>
  <?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
  <form method="get" action="/manager/vehicles" class="card card-body mb-4">
    <div class="row g-2 align-items-end">
      <div class="col-md-4">
        <label class="form-label" for="vehicle-status-filter">Filtrer par statut</label>
        <select class="form-select" id="vehicle-status-filter" name="status">
          <option value="">Tous les statuts</option>
          <?php foreach ($statuses as $status): ?>
            <option value="<?= e($status['libelle']) ?>" <?= $filters['status'] === $status['libelle'] ? 'selected' : '' ?>><?= e($status['libelle']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4 d-flex gap-2">
        <button class="btn btn-primary" type="submit">Filtrer</button>
        <a class="btn btn-outline-secondary" href="/manager/vehicles">Effacer</a>
      </div>
    </div>
  </form>
  <section class="card mb-4">
    <div class="card-header">Ajouter un véhicule</div><div class="card-body">
      <form class="row g-2" method="post" action="/manager/vehicles/save">
        <?= Csrf::field() ?>
        <div class="col-md-2"><input class="form-control" name="marque" placeholder="Marque" required></div>
        <div class="col-md-2"><input class="form-control" name="modele" placeholder="Modèle" required></div>
        <div class="col-md-2"><input class="form-control" name="matricule" placeholder="Immatriculation" required></div>
        <div class="col-md-2"><input class="form-control" name="prix" type="number" min="0" step="1" placeholder="Prix de vente" required></div>
        <div class="col-md-4"><input class="form-control" name="detail" placeholder="Détails (motorisation, année…)"></div>
        <div class="col-12"><button class="btn btn-success" type="submit">Ajouter</button></div>
      </form>
    </div>
  </section>

  <div class="card"><div class="table-responsive">
    <table class="table table-striped align-middle mb-0">
      <thead><tr><th>Véhicule</th><th>Prix</th><th>Modifier</th><th>Statut</th><th>Archivage</th></tr></thead>
      <tbody>
      <?php foreach ($vehicles as $vehicle): ?>
        <tr class="<?= $vehicle['archived_at'] !== null ? 'table-secondary' : '' ?>">
          <td><strong><?= e($vehicle['marque'] . ' ' . $vehicle['modele']) ?></strong><br><small><?= e($vehicle['matricule']) ?> · <?= e($vehicle['detail'] ?? '') ?></small></td>
          <td><?= e(number_format((float)$vehicle['prix'], 0, ',', ' ')) ?> Ar</td>
          <td>
            <?php if ($vehicle['archived_at'] === null): ?>
            <form class="d-flex gap-1" method="post" action="/manager/vehicles/save">
              <?= Csrf::field() ?><input type="hidden" name="id" value="<?= e($vehicle['id']) ?>">
              <input class="form-control form-control-sm" name="marque" value="<?= e($vehicle['marque']) ?>" aria-label="Marque" required>
              <input class="form-control form-control-sm" name="modele" value="<?= e($vehicle['modele']) ?>" aria-label="Modèle" required>
              <input class="form-control form-control-sm" name="matricule" value="<?= e($vehicle['matricule']) ?>" aria-label="Immatriculation" required>
              <input class="form-control form-control-sm" name="prix" type="number" min="0" step="1" value="<?= e($vehicle['prix']) ?>" aria-label="Prix" required>
              <input class="form-control form-control-sm" name="detail" value="<?= e($vehicle['detail'] ?? '') ?>" aria-label="Détails">
              <button class="btn btn-sm btn-primary" type="submit">Enregistrer</button>
            </form>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($vehicle['archived_at'] === null): ?>
            <form class="d-flex gap-1" method="post" action="/manager/vehicles/status">
              <?= Csrf::field() ?><input type="hidden" name="vehicle_id" value="<?= e($vehicle['id']) ?>">
              <select class="form-select form-select-sm" name="status" aria-label="Statut du véhicule">
                <?php foreach ($statuses as $status): ?>
                  <option value="<?= e($status['libelle']) ?>" <?= $status['libelle'] === $vehicle['statut'] ? 'selected' : '' ?>><?= e($status['libelle']) ?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn-sm btn-outline-primary" type="submit">Changer</button>
            </form>
            <?php else: ?><?= e($vehicle['statut']) ?><?php endif; ?>
          </td>
          <td>
            <?php if ($vehicle['archived_at'] === null): ?>
              <form method="post" action="/manager/vehicles/remove" onsubmit="return confirm('Supprimer ce véhicule s’il n’a aucun historique, sinon l’archiver ?')">
                <?= Csrf::field() ?><input type="hidden" name="vehicle_id" value="<?= e($vehicle['id']) ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit">Supprimer / archiver</button>
              </form>
            <?php else: ?><span class="badge text-bg-secondary">Archivé</span><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$vehicles): ?><tr><td colspan="5" class="text-center text-muted py-4">Aucun véhicule.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div></div>
</main>
</body>
</html>
