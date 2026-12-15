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
          <span class="ts-password-field <?= !empty($errors['password']) ? 'is-invalid' : '' ?>">
            <span class="ts-password-control">
            <input id="loginPassword" type="password" name="password" autocomplete="current-password" class="ts-input <?= cls_invalid($errors, 'password') ?>">
            <button class="ts-password-toggle" type="button" aria-label="Afficher le mot de passe"
              aria-controls="loginPassword" aria-pressed="false" data-password-toggle
              data-show-label="Afficher le mot de passe" data-hide-label="Masquer le mot de passe">
              <svg class="ts-password-toggle__show" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z" />
                <circle cx="12" cy="12" r="3" />
              </svg>
              <svg class="ts-password-toggle__hide" viewBox="0 0 24 24" aria-hidden="true">
                <path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8" />
                <path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.8 15.8 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.7 10.7 0 0 0 4.1-.8" />
              </svg>
            </button>
            </span>
            <span class="ts-feedback"><?= e($errors['password'] ?? '') ?></span>
          </span>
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
<script src="/js/password-toggle.js" defer></script>
<?php include __DIR__ . '/../partials/scripts.php'; ?>
</body>
</html>
