<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($vehicle['marque'] . ' ' . $vehicle['modele']) ?></title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/role_nav.php'; ?>
<main class="container py-4">
  <a href="/" class="btn btn-link px-0">&larr; Retour au catalogue</a>
  <div class="card">
    <div class="row g-0">
      <div class="col-md-5 p-4"><img class="img-fluid" src="/assets/images/product-placeholder.svg" alt=""></div>
      <div class="col-md-7"><div class="card-body p-4">
        <h1 class="h3"><?= e($vehicle['marque'] . ' ' . $vehicle['modele']) ?></h1>
        <p><?= e($vehicle['detail'] ?? '') ?></p>
        <p>Immatriculation : <?= e($vehicle['matricule']) ?></p>
        <p class="h4"><?= e(number_format((float)$vehicle['prix'], 0, ',', ' ')) ?> Ar</p>
        <p class="text-muted">Pour une vente ou une location, contactez un employé.</p>
      </div></div>
    </div>
  </div>
</main>
</body>
</html>
