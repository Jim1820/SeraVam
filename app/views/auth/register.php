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
              <path d="M9 25.5c2.4-7.4 5.4-11 9-11s6.6 3.6 9 11" stroke="white" stroke-width="2.4"
                stroke-linecap="round" />
              <circle cx="13.5" cy="26" r="2.6" fill="white" />
              <circle cx="26.5" cy="26" r="2.6" fill="white" />
            </svg>
          </span>
          <span><b>Tsara Motors</b><small>Location &amp; vente de véhicules</small></span>
        </a>
      </div>
      <section class="ts-authcard ts-authcard--wide">
        <span class="ts-authicon" aria-hidden="true">＋</span>
        <h1>Demande d’accès professionnel</h1>
        <p class="sub">Vous allez recevoir un lien pour confirmer votre adresse e-mail. Ensuite, un administrateur
          attribuera un rôle et activera votre compte.</p>
        <div class="ts-note">La consultation et la recherche de véhicules sont accessibles sans compte.</div>

        <?php if (!empty($success)): ?>
          <div class="ts-alert ts-alert--success" role="status">
            <?php if (!empty($mail_sent)): ?>
              <b>Vérifiez votre boîte mail.</b> Nous venons d'envoyer un lien de confirmation (valable 24 h) à l'adresse
              indiquée. Pensez à regarder dans les courriers indésirables.
            <?php else: ?>
              Demande enregistrée, mais l'e-mail n'a pas pu être envoyé. Réessayez via « Renvoyer le lien » ci-dessous.
            <?php endif; ?>
          </div>
          <form method="post" action="/resend-verification" class="ts-formgrid">
            <?= Csrf::field() ?>
            <input type="email" name="email" required class="ts-input" placeholder="Votre e-mail">
            <button class="ts-btn" type="submit">Renvoyer le lien</button>
          </form>
        <?php endif; ?>



        <form id="registerForm" method="post" action="/register" class="ts-formgrid">
          <?= Csrf::field() ?>
          <label class="ts-field">
            <span class="ts-label">Nom</span>
            <input name="nom" required minlength="2" class="ts-input <?= cls_invalid($errors, 'nom') ?>"
              value="<?= e($values['nom'] ?? '') ?>">
            <span class="ts-feedback" id="nomError"><?= e($errors['nom'] ?? '') ?></span>
          </label>
          <label class="ts-field">
            <span class="ts-label">Prénom</span>
            <input name="prenom" required minlength="2" class="ts-input <?= cls_invalid($errors, 'prenom') ?>"
              value="<?= e($values['prenom'] ?? '') ?>">
            <span class="ts-feedback" id="prenomError"><?= e($errors['prenom'] ?? '') ?></span>
          </label>
          <label class="ts-field ts-span2">
            <span class="ts-label">Adresse e-mail</span>
            <input type="email" name="email" autocomplete="username" required
              class="ts-input <?= cls_invalid($errors, 'email') ?>" value="<?= e($values['email'] ?? '') ?>">
            <span class="ts-feedback" id="emailError"><?= e($errors['email'] ?? '') ?></span>
          </label>
          <label class="ts-field">
            <span class="ts-label">Mot de passe</span>
            <span class="ts-password-field <?= !empty($errors['password']) ? 'is-invalid' : '' ?>">
              <span class="ts-password-control">
              <input id="registerPassword" type="password" name="password" autocomplete="new-password" required minlength="10"
                class="ts-input <?= cls_invalid($errors, 'password') ?>">
              <button class="ts-password-toggle" type="button" aria-label="Afficher le mot de passe"
                aria-controls="registerPassword" aria-pressed="false" data-password-toggle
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
              <span class="ts-help">10 caractères min., avec majuscule, minuscule et chiffre.</span>
              <span class="ts-feedback" id="passwordError"><?= e($errors['password'] ?? '') ?></span>
            </span>
          </label>
          <label class="ts-field">
            <span class="ts-label">Confirmation</span>
            <span class="ts-password-field <?= !empty($errors['confirm_password']) ? 'is-invalid' : '' ?>">
              <span class="ts-password-control">
              <input id="registerPasswordConfirmation" type="password" name="confirm_password" autocomplete="new-password" required
                class="ts-input <?= cls_invalid($errors, 'confirm_password') ?>">
              <button class="ts-password-toggle" type="button" aria-label="Afficher la confirmation"
                aria-controls="registerPasswordConfirmation" aria-pressed="false" data-password-toggle
                data-show-label="Afficher la confirmation" data-hide-label="Masquer la confirmation">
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
              <span class="ts-feedback" id="confirmPasswordError"><?= e($errors['confirm_password'] ?? '') ?></span>
            </span>
          </label>
          <label class="ts-field">
            <span class="ts-label">Téléphone <span class="fw-normal">(facultatif)</span></span>
            <input name="telephone" class="ts-input <?= cls_invalid($errors, 'telephone') ?>"
              value="<?= e($values['telephone'] ?? '') ?>">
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
  <script src="/js/password-toggle.js" defer></script>
  <?php include __DIR__ . '/../partials/scripts.php'; ?>
</body>

</html>