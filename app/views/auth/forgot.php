<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mot de passe oublié · Tsara Motors</title>
  <?php include __DIR__ . '/../partials/head-assets.php'; ?>
</head>
<body class="ts-body">
<div class="ts-auth">
  <?php include __DIR__ . '/../partials/auth-brand.php'; ?>
  <main class="ts-auth__main">
    <section class="ts-authcard">
      <span class="ts-authicon" aria-hidden="true">⌑</span>
      <h1>Mot de passe oublié</h1>
      <p class="sub">Saisissez l’adresse e-mail associée à votre compte pour recevoir un lien de réinitialisation.</p>
      <?php if (!empty($sent)): ?>
        <div class="ts-alert ts-alert--success" role="status">Si un compte existe pour cette adresse, un lien de réinitialisation (valable 30 minutes) vient d’être envoyé.</div>
      <?php else: ?>
        <?php if (!empty($error)): ?><div class="ts-alert ts-alert--error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="/forgot-password" novalidate>
          <?= Csrf::field() ?>
          <label class="ts-field">
            <span class="ts-label">Adresse e-mail</span>
            <input type="email" name="email" class="ts-input" value="<?= e($email ?? '') ?>" required>
          </label>
          <button class="ts-btn ts-btn--block" type="submit">Envoyer le lien</button>
        </form>
      <?php endif; ?>
      <p class="ts-authfoot"><a href="/login">Retour à la connexion</a></p>
    </section>
  </main>
</div>
<?php include __DIR__ . '/../partials/scripts.php'; ?>
</body>
</html>
