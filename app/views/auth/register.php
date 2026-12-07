<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Inscription</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
  <?php include __DIR__ . '/../partials/head-assets.php'; ?>
</head>
<body class="bg-light">
<div class="container" style="max-width: 720px; margin-top: 80px;">
  <div class="card">
    <div class="card-header"><h5 class="card-title mb-0">Inscription utilisateur</h5></div>
    <div class="card-body">

      <?php if (!empty($success)): ?>
        <div class="alert alert-success">
          Inscription réussie ✅ Un e-mail de confirmation vient de vous être envoyé :
          cliquez sur le lien (valable 24 h) pour activer votre compte.
        </div>
      <?php endif; ?>

      <form id="registerForm" method="post" action="/register" novalidate>
        <?= Csrf::field() ?>
        <div class="row g-3">
          <div class="col-md-6">
            <label for="nom" class="form-label">Nom</label>
            <input id="nom" name="nom" class="form-control <?= cls_invalid($errors, 'nom') ?>" value="<?= e($values['nom'] ?? '') ?>">
            <div class="invalid-feedback" id="nomError"><?= e($errors['nom'] ?? '') ?></div>
          </div>
          <div class="col-md-6">
            <label for="prenom" class="form-label">Prénom</label>
            <input id="prenom" name="prenom" class="form-control <?= cls_invalid($errors, 'prenom') ?>" value="<?= e($values['prenom'] ?? '') ?>">
            <div class="invalid-feedback" id="prenomError"><?= e($errors['prenom'] ?? '') ?></div>
          </div>
          <div class="col-12">
            <label for="email" class="form-label">Adresse e-mail</label>
            <input id="email" type="email" name="email" autocomplete="username" class="form-control <?= cls_invalid($errors, 'email') ?>" value="<?= e($values['email'] ?? '') ?>">
            <div class="invalid-feedback" id="emailError"><?= e($errors['email'] ?? '') ?></div>
          </div>
          <div class="col-md-6">
            <label for="password" class="form-label">Mot de passe</label>
            <input id="password" type="password" name="password" autocomplete="new-password" class="form-control <?= cls_invalid($errors, 'password') ?>">
            <div class="form-text">10 caractères min., avec majuscule, minuscule et chiffre.</div>
            <div class="invalid-feedback" id="passwordError"><?= e($errors['password'] ?? '') ?></div>
          </div>
          <div class="col-md-6">
            <label for="confirm_password" class="form-label">Confirmation</label>
            <input id="confirm_password" type="password" name="confirm_password" autocomplete="new-password" class="form-control <?= cls_invalid($errors, 'confirm_password') ?>">
            <div class="invalid-feedback" id="confirmPasswordError"><?= e($errors['confirm_password'] ?? '') ?></div>
          </div>
          <div class="col-md-6">
            <label for="telephone" class="form-label">Téléphone (facultatif)</label>
            <input id="telephone" name="telephone" class="form-control <?= cls_invalid($errors, 'telephone') ?>" value="<?= e($values['telephone'] ?? '') ?>">
            <div class="invalid-feedback" id="telephoneError"><?= e($errors['telephone'] ?? '') ?></div>
          </div>
        </div>
        <button class="btn btn-primary w-100 mt-3" type="submit">S'inscrire</button>
      </form>

      <p class="mt-3 mb-0 text-center">Déjà inscrit ? <a href="/login">Se connecter</a></p>
      <!-- Adaptez validation-ajax.js pour appeler POST /register/validate (ajoutez le champ _csrf si besoin) -->
      <script src="/js/validation-ajax.js" defer></script>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../partials/scripts.php'; ?>
</body>
</html>
