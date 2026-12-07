<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mot de passe oublié</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
  <?php include __DIR__ . '/../partials/head-assets.php'; ?>
</head>
<body class="bg-light">
<div class="container" style="max-width: 480px; margin-top: 100px;">
  <div class="card">
    <div class="card-header"><h5 class="card-title mb-0">Mot de passe oublié</h5></div>
    <div class="card-body">
      <?php if (!empty($sent)): ?>
        <div class="alert alert-success">
          Si un compte existe pour cette adresse, un lien de réinitialisation (valable 30 minutes) vient d'être envoyé.
        </div>
      <?php else: ?>
        <?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="/forgot-password" novalidate>
          <?= Csrf::field() ?>
          <div class="mb-3">
            <label for="email" class="form-label">Adresse e-mail</label>
            <input id="email" type="email" name="email" class="form-control" value="<?= e($email ?? '') ?>" required>
          </div>
          <button class="btn btn-primary w-100" type="submit">Envoyer le lien</button>
        </form>
      <?php endif; ?>
      <p class="mt-3 mb-0 text-center"><a href="/login">Retour à la connexion</a></p>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../partials/scripts.php'; ?>
</body>
</html>
