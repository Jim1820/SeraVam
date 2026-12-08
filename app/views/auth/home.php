<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Accueil</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
  <?php include __DIR__ . '/../partials/head-assets.php'; ?>
</head>
<body class="bg-light">
<div class="container" style="max-width: 640px; margin-top: 100px;">
  <div class="card">
    <div class="card-body">
      <h5>Bonjour <?= e($user['prenom']) ?> 👋</h5>
      <p class="text-muted"><?= e($user['email']) ?></p>
      <p>Rôle : <?= e($user['role'] ?? 'vendeur') ?></p>
      <?php if (($user['role'] ?? '') === 'admin'): ?>
        <a class="btn btn-primary mb-3" href="/admin">Ouvrir l’administration</a>
      <?php endif; ?>
      <form method="post" action="/logout">
        <?= Csrf::field() ?>
        <button class="btn btn-outline-danger" type="submit">Se déconnecter</button>
      </form>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../partials/scripts.php'; ?>
</body>
</html>
