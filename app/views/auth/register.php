<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Demande de compte professionnel · Tsara Motors</title>
  <?php include __DIR__ . '/../partials/head-assets.php'; ?>
</head>
<body class="ts-body">
<main class="ts-regwrap">
  <div class="ts-reg">
    <div class="ts-reg__top">
      <a href="/">← Retour au catalogue</a>
      <a class="ts-logo" href="/" aria-label="Tsara Motors">
        <span class="ts-logo__mark" aria-hidden="true">
          <svg viewBox="0 0 40 40" width="34" height="34" fill="none">
            <path d="M9 25.5c2.4-7.4 5.4-11 9-11s6.6 3.6 9 11" stroke="white" stroke-width="2.4" stroke-linecap="round"/>
            <circle cx="13.5" cy="26" r="2.6" fill="white"/><circle cx="26.5" cy="26" r="2.6" fill="white"/>
          </svg>
        </span>
        <span><b>Tsara Motors</b><small>Location &amp; vente de véhicules</small></span>
      </a>
    </div>
    <section class="ts-authcard ts-authcard--wide">
      <span class="ts-authicon" aria-hidden="true">＋</span>
      <h1>Demande d’accès professionnel</h1>
      <p class="sub">Après examen, un administrateur attribuera un rôle et activera votre compte.</p>
      <div class="ts-note">La consultation et la recherche de véhicules sont accessibles sans compte. Aucune vérification par e-mail n’est nécessaire.</div>

      <?php if (!empty($success)): ?>
        <div class="ts-alert ts-alert--success" role="status">Demande reçue. Votre compte est en attente d’activation par un administrateur. Vous pourrez vous connecter dès son activation.</div>
      <?php endif; ?>

      <form id="registerForm" method="post" action="/register" class="ts-formgrid">
        <?= Csrf::field() ?>
        <label class="ts-field">
          <span class="ts-label">Nom</span>
          <input name="nom" required minlength="2" class="ts-input <?= cls_invalid($errors, 'nom') ?>" value="<?= e($values['nom'] ?? '') ?>">
          <span class="ts-feedback" id="nomError"><?= e($errors['nom'] ?? '') ?></span>
        </label>
        <label class="ts-field">
          <span class="ts-label">Prénom</span>
          <input name="prenom" required minlength="2" class="ts-input <?= cls_invalid($errors, 'prenom') ?>" value="<?= e($values['prenom'] ?? '') ?>">
          <span class="ts-feedback" id="prenomError"><?= e($errors['prenom'] ?? '') ?></span>
        </label>
        <label class="ts-field ts-span2">
          <span class="ts-label">Adresse e-mail</span>
          <input type="email" name="email" autocomplete="username" required class="ts-input <?= cls_invalid($errors, 'email') ?>" value="<?= e($values['email'] ?? '') ?>">
          <span class="ts-feedback" id="emailError"><?= e($errors['email'] ?? '') ?></span>
        </label>
        <label class="ts-field">
          <span class="ts-label">Mot de passe</span>
          <input type="password" name="password" autocomplete="new-password" required minlength="10" class="ts-input <?= cls_invalid($errors, 'password') ?>">
          <span class="ts-help">10 caractères min., avec majuscule, minuscule et chiffre.</span>
          <span class="ts-feedback" id="passwordError"><?= e($errors['password'] ?? '') ?></span>
        </label>
        <label class="ts-field">
          <span class="ts-label">Confirmation</span>
          <input type="password" name="confirm_password" autocomplete="new-password" required class="ts-input <?= cls_invalid($errors, 'confirm_password') ?>">
          <span class="ts-feedback" id="confirmPasswordError"><?= e($errors['confirm_password'] ?? '') ?></span>
        </label>
        <label class="ts-field">
          <span class="ts-label">Téléphone <span class="fw-normal">(facultatif)</span></span>
          <input name="telephone" class="ts-input <?= cls_invalid($errors, 'telephone') ?>" value="<?= e($values['telephone'] ?? '') ?>">
          <span class="ts-feedback" id="telephoneError"><?= e($errors['telephone'] ?? '') ?></span>
        </label>
        <div class="ts-span2">
          <button class="ts-btn ts-btn--block" type="submit">Envoyer la demande</button>
        </div>
      </form>

      <p class="ts-authfoot">Déjà inscrit ? <a href="/login">Se connecter</a></p>
    </section>
  </div>
</main>
<?php include __DIR__ . '/../partials/scripts.php'; ?>
</body>
</html>
