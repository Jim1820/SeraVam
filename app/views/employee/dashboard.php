<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Espace vendeur</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
  <link rel="stylesheet" href="/css/madadrive.css">
</head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/role_nav.php'; ?>
<main class="container py-4">
  <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
    <div>
      <p class="mb-1 text-uppercase small fw-bold text-success">Espace vendeur</p>
      <h1 class="h3 mb-1">Bonjour <?= e($user['prenom'] ?? '') ?></h1>
      <p class="mb-0 text-muted">Choisissez une opération pour démarrer. Chaque transaction a son propre formulaire.</p>
    </div>
    <a class="btn btn-outline-primary" href="/">Voir le catalogue</a>
  </div>

  <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
  <?php endif; ?>

  <section class="row g-3 mb-4" aria-label="Créer une transaction">
    <div class="col-md-6">
      <a class="card h-100 text-decoration-none text-reset" href="/employee/sales/new">
        <div class="card-body d-flex align-items-center gap-3">
          <span class="md-action-icon md-action-icon-sale" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 7h12l1 14H5L6 7Z"/><path d="M9 7V5a3 3 0 0 1 6 0v2"/></svg></span>
          <span class="flex-grow-1">
            <strong class="d-block">Créer une vente</strong>
            <small class="text-muted">Sélectionner un véhicule, un client et une offre.</small>
          </span>
          <span class="text-success fw-bold" aria-hidden="true">→</span>
        </div>
      </a>
    </div>
    <div class="col-md-6">
      <a class="card h-100 text-decoration-none text-reset" href="/employee/rentals/new">
        <div class="card-body d-flex align-items-center gap-3">
          <span class="md-action-icon md-action-icon-rental" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4m8-4v4M3 11h18"/><circle cx="14" cy="16" r="3"/><path d="M14 14.5V16l1 1"/></svg></span>
          <span class="flex-grow-1">
            <strong class="d-block">Créer une location</strong>
            <small class="text-muted">Définir le véhicule, les dates et le tarif.</small>
          </span>
          <span class="text-success fw-bold" aria-hidden="true">→</span>
        </div>
      </a>
    </div>
  </section>

  <section class="card">
    <div class="card-header d-flex align-items-center justify-content-between gap-2">
      <span>Clients enregistrés</span>
      <span class="badge rounded-pill text-bg-light"><?= count($clients) ?></span>
    </div>
    <div class="card-body border-bottom">
      <form class="row g-2 align-items-end" method="post" action="/employee/clients">
        <?= Csrf::field() ?>
        <div class="col-sm-6 col-lg-2"><label class="form-label" for="client-nom">Nom *</label><input class="form-control" id="client-nom" name="nom" required minlength="2"></div>
        <div class="col-sm-6 col-lg-2"><label class="form-label" for="client-prenom">Prénom</label><input class="form-control" id="client-prenom" name="prenom"></div>
        <div class="col-sm-6 col-lg-2"><label class="form-label" for="client-phone">Téléphone</label><input class="form-control" id="client-phone" name="telephone"></div>
        <div class="col-sm-6 col-lg-3"><label class="form-label" for="client-email">E-mail</label><input class="form-control" id="client-email" name="email" type="email"></div>
        <div class="col-sm-8 col-lg-2"><label class="form-label" for="client-address">Adresse</label><input class="form-control" id="client-address" name="adresse"></div>
        <div class="col-sm-4 col-lg-1"><button class="btn btn-primary w-100" type="submit">Ajouter</button></div>
      </form>
    </div>
    <div class="table-responsive">
      <table class="table table-striped align-middle mb-0">
        <thead><tr><th>Client</th><th>Téléphone</th><th>E-mail</th></tr></thead>
        <tbody>
        <?php foreach ($clients as $client): ?>
          <tr>
            <td class="fw-semibold"><?= e(trim(($client['prenom'] ?? '') . ' ' . $client['nom'])) ?></td>
            <td><?= e($client['telephone'] ?? '—') ?></td>
            <td><?= e($client['email'] ?? '—') ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$clients): ?><tr><td colspan="3" class="text-center text-muted py-4">Aucun client enregistré.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>
</body>
</html>
