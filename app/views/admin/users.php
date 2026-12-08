<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Comptes utilisateurs</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/role_nav.php'; ?>

<main class="container py-4">
  <h1 class="h3 mb-4">Gestion des comptes</h1>
  <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
  <?php endif; ?>

  <form class="card card-body mb-4" method="get" action="/admin/users">
    <div class="row g-2 align-items-end">
      <div class="col-md-6">
        <label class="form-label" for="search-users">Recherche</label>
        <input class="form-control" id="search-users" name="q" value="<?= e($filters['q']) ?>" placeholder="Nom, prénom, e-mail ou téléphone">
      </div>
      <div class="col-md-4">
        <label class="form-label" for="filter-role">Filtrer par rôle</label>
        <select class="form-select" id="filter-role" name="role">
          <option value="">Tous les rôles</option>
          <?php foreach ($roles as $role): ?>
            <option value="<?= e($role['libelle']) ?>" <?= $filters['role'] === $role['libelle'] ? 'selected' : '' ?>><?= e($role['libelle']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 d-flex gap-2">
        <button class="btn btn-primary" type="submit">Rechercher</button>
        <a class="btn btn-outline-secondary" href="/admin/users">Effacer</a>
      </div>
    </div>
  </form>

  <div class="card">
    <div class="card-header">Utilisateurs (<?= e($pagination['total']) ?> au total · <?= e($pagination['per_page']) ?> par page)</div>
    <div class="table-responsive">
      <table class="table table-striped align-middle mb-0">
        <thead><tr>
          <th>Nom</th><th>E-mail</th><th>Rôle / action</th><th>État</th><th>E-mail vérifié</th>
        </tr></thead>
        <tbody>
        <?php foreach ($users as $account): ?>
          <tr>
            <td><?= e($account['prenom'] . ' ' . $account['nom']) ?></td>
            <td><?= e($account['email']) ?></td>
            <td>
              <form class="d-flex gap-2" method="post" action="/admin/users/role">
                <?= Csrf::field() ?>
                <input type="hidden" name="user_id" value="<?= e($account['id']) ?>">
                <select class="form-select form-select-sm" name="role_id" aria-label="Rôle de <?= e($account['email']) ?>">
                  <?php foreach ($roles as $role): ?>
                    <option value="<?= e($role['id_role']) ?>" <?= $role['libelle'] === $account['role'] ? 'selected' : '' ?>>
                      <?= e($role['libelle']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <button class="btn btn-sm btn-primary" type="submit"
                  <?= (int)$account['id'] === (int)$user['id'] ? 'disabled title="Vous ne pouvez pas modifier votre propre rôle."' : '' ?>>
                  Enregistrer
                </button>
              </form>
            </td>
            <td>
              <form method="post" action="/admin/users/status">
                <?= Csrf::field() ?>
                <input type="hidden" name="user_id" value="<?= e($account['id']) ?>">
                <input type="hidden" name="is_active" value="<?= $account['is_active'] ? '0' : '1' ?>">
                <button class="btn btn-sm <?= $account['is_active'] ? 'btn-outline-danger' : 'btn-outline-success' ?>"
                  type="submit" <?= (int)$account['id'] === (int)$user['id'] ? 'disabled' : '' ?>>
                  <?= $account['is_active'] ? 'Désactiver' : 'Activer' ?>
                </button>
              </form>
            </td>
            <td><?= $account['email_verified_at'] !== null ? 'Oui' : 'Non' ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$users): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">Aucun utilisateur pour ces critères.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php if ($pagination['pages'] > 1): ?>
      <?php
        $firstPage = max(1, $pagination['page'] - 2);
        $lastPage = min($pagination['pages'], $pagination['page'] + 2);
      ?>
      <nav class="card-footer" aria-label="Pagination des utilisateurs">
        <ul class="pagination justify-content-center mb-0">
          <?php $previousQuery = http_build_query($filters + ['page' => $pagination['page'] - 1]); ?>
          <li class="page-item <?= $pagination['page'] <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="/admin/users?<?= e($previousQuery) ?>">Précédent</a>
          </li>
          <?php for ($pageNumber = $firstPage; $pageNumber <= $lastPage; $pageNumber++): ?>
            <?php $pageQuery = http_build_query($filters + ['page' => $pageNumber]); ?>
            <li class="page-item <?= $pageNumber === $pagination['page'] ? 'active' : '' ?>">
              <a class="page-link" href="/admin/users?<?= e($pageQuery) ?>"><?= e($pageNumber) ?></a>
            </li>
          <?php endfor; ?>
          <?php $nextQuery = http_build_query($filters + ['page' => $pagination['page'] + 1]); ?>
          <li class="page-item <?= $pagination['page'] >= $pagination['pages'] ? 'disabled' : '' ?>">
            <a class="page-link" href="/admin/users?<?= e($nextQuery) ?>">Suivant</a>
          </li>
        </ul>
      </nav>
    <?php endif; ?>
  </div>
</main>
</body>
</html>
