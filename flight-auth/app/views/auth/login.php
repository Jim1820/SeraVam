<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
  <?php include __DIR__ . '/../partials/head-assets.php'; ?>
</head>
<body class="bg-light">
<div class="container" style="max-width: 480px; margin-top: 100px;">
  <div class="card">
    <div class="card-header"><h5 class="card-title mb-0">Connexion</h5></div>
    <div class="card-body">

      <?php if (!empty($info)): ?>
        <div class="alert alert-success"><?= e($info) ?></div>
      <?php endif; ?>

      <?php if (!empty($errors['log'])): ?>
        <div class="alert alert-danger" role="alert"><?= e($errors['log']) ?></div>
      <?php endif; ?>

      <form method="post" action="/login" novalidate>
        <?= Csrf::field() ?>
        <div class="mb-3">
          <label for="email" class="form-label">Adresse e-mail</label>
          <input id="email" type="email" name="email" autocomplete="username"
                 class="form-control <?= cls_invalid($errors, 'email') ?>" value="<?= e($values['email'] ?? '') ?>">
          <div class="invalid-feedback"><?= e($errors['email'] ?? '') ?></div>
        </div>
        <div class="mb-3">
          <label for="password" class="form-label">Mot de passe</label>
          <input id="password" type="password" name="password" autocomplete="current-password"
                 class="form-control <?= cls_invalid($errors, 'password') ?>">
          <div class="invalid-feedback"><?= e($errors['password'] ?? '') ?></div>
        </div>
        <button class="btn btn-primary w-100" type="submit">Se connecter</button>
      </form>

      <?php if (!empty($unverified)): ?>
        <form method="post" action="/verify-email/resend" class="mt-3">
          <?= Csrf::field() ?>
          <input type="hidden" name="email" value="<?= e($values['email'] ?? '') ?>">
          <button class="btn btn-link p-0" type="submit">Renvoyer l'e-mail de vérification</button>
        </form>
      <?php endif; ?>

      <div class="d-flex justify-content-between mt-3">
        <a href="/forgot-password">Mot de passe oublié ?</a>
        <a href="/register">Créer un compte</a>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../partials/scripts.php'; ?>
</body>
</html>
