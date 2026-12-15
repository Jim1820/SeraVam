<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Journal des actions</title><link rel="stylesheet" href="/css/bootstrap.min.css"><link rel="stylesheet" href="/css/madadrive.css"></head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/role_nav.php'; ?>
<main class="container py-4">
  <header class="ts-pagehead">
    <div><small>Administration · Traçabilité</small><h1>Journal des actions</h1><p>Consultez les actions sensibles enregistrées par l’application.</p></div>
  </header>

  <form method="get" action="/admin/journal" class="card card-body mb-4">
    <div class="row g-3 align-items-end">
      <div class="col-md-3">
        <label class="form-label" for="journal-action">Action</label>
        <select class="form-select" id="journal-action" name="action">
          <option value="">Toutes les actions</option>
          <?php foreach ($actions as $action): ?>
            <option value="<?= e($action) ?>" <?= $filters['action'] === $action ? 'selected' : '' ?>><?= e($action) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="journal-user">Utilisateur</label>
        <select class="form-select" id="journal-user" name="user_id">
          <option value="">Tous les utilisateurs</option>
          <?php foreach ($users as $account): ?>
            <option value="<?= e($account['id']) ?>" <?= (int)$filters['user_id'] === (int)$account['id'] ? 'selected' : '' ?>>
              <?= e(trim($account['prenom'] . ' ' . $account['nom']) . ' · ' . $account['email']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label" for="journal-start">Du</label>
        <input class="form-control" id="journal-start" name="date_debut" type="date" value="<?= e($filters['date_debut']) ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label" for="journal-end">Au</label>
        <input class="form-control" id="journal-end" name="date_fin" type="date" value="<?= e($filters['date_fin']) ?>">
      </div>
      <div class="col-md-2 d-flex gap-2">
        <button class="btn btn-primary" type="submit">Filtrer</button>
        <a class="btn btn-outline-secondary" href="/admin/journal">Effacer</a>
      </div>
    </div>
  </form>

  <div class="card"><div class="table-responsive">
    <table class="table table-striped align-middle mb-0">
      <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Élément</th><th>Détails</th></tr></thead>
      <tbody>
      <?php foreach ($entries as $entry): ?>
        <tr>
          <td><?= e($entry['created_at']) ?></td>
          <td><?= e(trim(($entry['prenom'] ?? '') . ' ' . ($entry['nom'] ?? '')) ?: 'Système') ?><small class="d-block text-muted"><?= e($entry['email'] ?? '') ?></small></td>
          <td><?= e($entry['action']) ?></td>
          <td><?= e($entry['entite'] . ($entry['entite_id'] ? ' #' . $entry['entite_id'] : '')) ?></td>
          <td><code class="small"><?= e($entry['details'] ?? '—') ?></code></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$entries): ?><tr><td colspan="5" class="text-center text-muted py-4">Aucune action ne correspond aux filtres.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pagination['pages'] > 1): ?>
    <nav class="card-footer" aria-label="Pagination du journal">
      <ul class="pagination justify-content-center mb-0">
        <?php $query = array_filter($filters + ['page' => $pagination['page'] - 1], fn($v) => $v !== '' && $v !== 0); ?>
        <li class="page-item <?= $pagination['page'] <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="/admin/journal?<?= e(http_build_query($query)) ?>">Précédent</a></li>
        <?php for ($number = 1; $number <= $pagination['pages']; $number++): ?>
          <?php $query = array_filter($filters + ['page' => $number], fn($v) => $v !== '' && $v !== 0); ?>
          <li class="page-item <?= $number === $pagination['page'] ? 'active' : '' ?>"><a class="page-link" href="/admin/journal?<?= e(http_build_query($query)) ?>"><?= e($number) ?></a></li>
        <?php endfor; ?>
        <?php $query = array_filter($filters + ['page' => $pagination['page'] + 1], fn($v) => $v !== '' && $v !== 0); ?>
        <li class="page-item <?= $pagination['page'] >= $pagination['pages'] ? 'disabled' : '' ?>"><a class="page-link" href="/admin/journal?<?= e(http_build_query($query)) ?>">Suivant</a></li>
      </ul>
    </nav>
  <?php endif; ?>
  </div>
</main>
</body>
</html>
