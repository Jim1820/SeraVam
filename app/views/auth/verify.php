<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Vérification de l’e-mail · Tsara Motors</title>
  <?php include __DIR__ . '/../partials/head-assets.php'; ?>
</head>
<body class="ts-body">
<div class="ts-auth">
  <?php include __DIR__ . '/../partials/auth-brand.php'; ?>
  <main class="ts-auth__main">
    <section class="ts-authcard">
      <?php
        $messages = [
          'ok' => ['✓', 'Adresse e-mail vérifiée', 'Votre adresse e-mail a été vérifiée. Vous pouvez maintenant vous connecter.'],
          'invalid' => ['!', 'Lien invalide', 'Ce lien de vérification est invalide.'],
          'expired' => ['!', 'Lien expiré', 'Ce lien a expiré. Demandez un nouveau lien de vérification.'],
          'used' => ['!', 'Lien déjà utilisé', 'Ce lien de vérification a déjà été utilisé.'],
        ];
        $current = $messages[$status] ?? $messages['invalid'];
      ?>
      <span class="ts-authicon" aria-hidden="true"><?= e($current[0]) ?></span>
      <h1><?= e($current[1]) ?></h1>
      <div class="ts-alert <?= $status === 'ok' ? 'ts-alert--success' : 'ts-alert--error' ?>" role="status">
        <?= e($current[2]) ?>
      </div>
      <a class="ts-btn ts-btn--block" href="/login">Aller à la connexion</a>
    </section>
  </main>
</div>
<?php include __DIR__ . '/../partials/scripts.php'; ?>
</body>
</html>
