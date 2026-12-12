<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Nouveau mot de passe · Tsara Motors</title>
  <?php include __DIR__ . '/../partials/head-assets.php'; ?>
</head>
<body class="ts-body">
<div class="ts-auth">
  <?php include __DIR__ . '/../partials/auth-brand.php'; ?>
  <main class="ts-auth__main">
    <section class="ts-authcard">
      <span class="ts-authicon" aria-hidden="true">⌑</span>
      <h1>Nouveau mot de passe</h1>
      <p class="sub">Choisissez un nouveau mot de passe pour votre compte professionnel.</p>
      <form method="post" action="/reset-password" novalidate>
        <?= Csrf::field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <label class="ts-field">
          <span class="ts-label">Nouveau mot de passe</span>
          <input type="password" name="password" autocomplete="new-password" class="ts-input <?= cls_invalid($errors, 'password') ?>">
          <span class="ts-feedback"><?= e($errors['password'] ?? '') ?></span>
        </label>
        <label class="ts-field">
          <span class="ts-label">Confirmation</span>
          <input type="password" name="confirm_password" autocomplete="new-password" class="ts-input <?= cls_invalid($errors, 'confirm_password') ?>">
          <span class="ts-feedback"><?= e($errors['confirm_password'] ?? '') ?></span>
        </label>
        <button class="ts-btn ts-btn--block" type="submit">Modifier le mot de passe</button>
      </form>
    </section>
  </main>
</div>
<?php include __DIR__ . '/../partials/scripts.php'; ?>
</body>
</html>
