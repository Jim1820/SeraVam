<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion · Tsara Motors</title>
  <?php include __DIR__ . '/../partials/head-assets.php'; ?>
</head>
<body class="ts-body">
<div class="ts-auth">
  <?php include __DIR__ . '/../partials/auth-brand.php'; ?>
  <main class="ts-auth__main">
    <section class="ts-authcard">
      <span class="ts-authicon" aria-hidden="true">↗</span>
      <h1>Connexion équipe</h1>
      <p class="sub">Identifiez-vous avec un compte professionnel activé.</p>

      <?php if (!empty($info)): ?><div class="ts-alert ts-alert--success" role="status"><?= e($info) ?></div><?php endif; ?>
      <?php if (!empty($errors['log'])): ?><div class="ts-alert ts-alert--error" role="alert"><?= e($errors['log']) ?></div><?php endif; ?>

      <form method="post" action="/login" novalidate>
        <?= Csrf::field() ?>
        <label class="ts-field">
          <span class="ts-label">Adresse e-mail</span>
          <input type="email" name="email" autocomplete="username" class="ts-input <?= cls_invalid($errors, 'email') ?>" value="<?= e($values['email'] ?? '') ?>">
          <span class="ts-feedback"><?= e($errors['email'] ?? '') ?></span>
        </label>
        <label class="ts-field">
          <span class="ts-label">Mot de passe</span>
          <input type="password" name="password" autocomplete="current-password" class="ts-input <?= cls_invalid($errors, 'password') ?>">
          <span class="ts-feedback"><?= e($errors['password'] ?? '') ?></span>
        </label>
        <button class="ts-btn ts-btn--block ts-btn--lg" type="submit">Se connecter</button>
      </form>

      <div class="ts-authfoot">
        <p><a href="/forgot-password">Mot de passe oublié ?</a></p>
        <p class="mt-2">Pas encore de compte ? <a href="/register">Faire une demande d’accès</a></p>
      </div>
    </section>
  </main>
</div>
<?php include __DIR__ . '/../partials/scripts.php'; ?>
</body>
</html>
