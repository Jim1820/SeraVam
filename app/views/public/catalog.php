<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Véhicules disponibles</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/role_nav.php'; ?>
<main class="container py-4">
  <h1 class="h3 mb-3">Véhicules disponibles</h1>
  <form class="card card-body mb-4" method="get" action="/">
    <div class="row g-2 align-items-end">
      <div class="col-md-5">
        <label class="form-label" for="q">Recherche</label>
        <input class="form-control" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Modèle, marque, immatriculation">
      </div>
      <div class="col-md-3">
        <label class="form-label" for="brand">Marque</label>
        <select class="form-select" id="brand" name="brand">
          <option value="0">Toutes les marques</option>
          <?php foreach ($brands as $brand): ?>
            <option value="<?= e($brand['id_marque']) ?>" <?= (int)$filters['brand'] === (int)$brand['id_marque'] ? 'selected' : '' ?>>
              <?= e($brand['nom']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label" for="min_price">Prix min.</label>
        <input class="form-control" id="min_price" name="min_price" type="number" min="0" value="<?= e($filters['min_price']) ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label" for="max_price">Prix max.</label>
        <input class="form-control" id="max_price" name="max_price" type="number" min="0" value="<?= e($filters['max_price']) ?>">
      </div>
      <div class="col-12"><button class="btn btn-primary" type="submit">Rechercher</button></div>
    </div>
  </form>

  <?php if (!$vehicles): ?>
    <div class="alert alert-info">Aucun véhicule disponible ne correspond à ces critères.</div>
  <?php else: ?>
    <div class="row g-3">
      <?php foreach ($vehicles as $vehicle): ?>
        <div class="col-md-6 col-lg-4">
          <article class="card h-100">
            <img class="card-img-top p-3" src="/assets/images/product-placeholder.svg" alt="" style="height:180px;object-fit:contain">
            <div class="card-body">
              <h2 class="h5"><?= e($vehicle['marque'] . ' ' . $vehicle['modele']) ?></h2>
              <p class="text-muted"><?= e($vehicle['detail'] ?? '') ?></p>
              <p class="fw-bold"><?= e(number_format((float)$vehicle['prix'], 0, ',', ' ')) ?> Ar</p>
              <a class="btn btn-outline-primary" href="/vehicles/detail?id=<?= e($vehicle['id']) ?>">Détails</a>
            </div>
          </article>
        </div>
      <?php endforeach; ?>
    </div>
    <?php $pages = (int)ceil($total / $page_size); ?>
    <?php if ($pages > 1): ?>
      <nav class="mt-4" aria-label="Pagination">
        <ul class="pagination">
          <?php for ($number = 1; $number <= $pages; $number++): ?>
            <li class="page-item <?= $number === $page ? 'active' : '' ?>">
              <a class="page-link" href="?<?= e(http_build_query(array_merge($filters, ['page' => $number]))) ?>"><?= $number ?></a>
            </li>
          <?php endfor; ?>
        </ul>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</main>
</body>
</html>
