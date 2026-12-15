<?php
$roleLabels = ['admin' => 'Administrateur', 'gestionnaire' => 'Gestionnaire', 'vendeur' => 'Vendeur'];
$roleLabel  = $roleLabels[$profile['role_nom']] ?? ucfirst($profile['role_nom']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(t('profile.title')) ?> · Tsara Motors</title>
  <link rel="stylesheet" href="/css/madadrive.css">
</head>
<body class="ts-body">
  <?php include __DIR__ . '/../partials/header.php'; ?>
  <main class="ts-main">
    <div class="ts-detail">
      <a class="ts-back" href="/">← Retour</a>

      <?php if (!empty($success)): ?>
        <div class="ts-alert ts-alert--success" role="status"><?= e($success) ?></div>
      <?php endif; ?>

      <article class="ts-dcard">
        <div class="ts-dbody">
          <div class="ts-dtop">
            <div>
              <p class="ts-brand"><?= e($roleLabel) ?></p>
              <h1 class="ts-dtitle"><?= e($profile['prenom'] . ' ' . $profile['nom']) ?></h1>
            </div>
            <span class="ts-chip <?= $profile['email_verified_at'] ? 'ts-chip--green' : '' ?>">
              <i></i><?= $profile['email_verified_at'] ? 'E-mail vérifié' : 'E-mail non vérifié' ?>
            </span>
          </div>

          <div class="ts-specs">
            <div class="ts-spec"><small>Rôle</small><b><?= e($roleLabel) ?></b></div>
            <div class="ts-spec"><small>E-mail</small><b><?= e($profile['email']) ?></b></div>
            <div class="ts-spec"><small>Téléphone</small><b><?= e($profile['telephone'] ?: '—') ?></b></div>
            <div class="ts-spec"><small>Membre depuis</small><b><?= e(substr((string)$profile['created_at'], 0, 10)) ?></b></div>
          </div>

          <h2 class="ts-label" style="margin-top:1.5rem"><?= e(t('profile.edit')) ?></h2>
          <form method="post" action="/profile" class="ts-formgrid">
            <?= Csrf::field() ?>
            <label class="ts-field">
              <span class="ts-label">Nom</span>
              <input name="nom" required class="ts-input <?= cls_invalid($errors, 'nom') ?>" value="<?= e($values['nom'] ?? '') ?>">
              <span class="ts-feedback"><?= e($errors['nom'] ?? '') ?></span>
            </label>
            <label class="ts-field">
              <span class="ts-label">Prénom</span>
              <input name="prenom" required class="ts-input <?= cls_invalid($errors, 'prenom') ?>" value="<?= e($values['prenom'] ?? '') ?>">
              <span class="ts-feedback"><?= e($errors['prenom'] ?? '') ?></span>
            </label>
            <label class="ts-field ts-span2">
              <span class="ts-label">Téléphone <span class="fw-normal">(facultatif)</span></span>
              <input name="telephone" class="ts-input <?= cls_invalid($errors, 'telephone') ?>" value="<?= e($values['telephone'] ?? '') ?>">
              <span class="ts-feedback"><?= e($errors['telephone'] ?? '') ?></span>
            </label>
            <div class="ts-span2"><button class="ts-btn" type="submit">Enregistrer</button></div>
          </form>

          <h2 class="ts-label" style="margin-top:1.5rem"><?= e(t('profile.password')) ?></h2>
          <form method="post" action="/profile/password" class="ts-formgrid">
            <?= Csrf::field() ?>
            <label class="ts-field ts-span2">
              <span class="ts-label">Mot de passe actuel</span>
              <span class="ts-password-field <?= !empty($pwErrors['current_password']) ? 'is-invalid' : '' ?>">
                <span class="ts-password-control">
                  <input id="currentPassword" type="password" name="current_password" autocomplete="current-password" required
                         class="ts-input <?= cls_invalid($pwErrors, 'current_password') ?>">
                  <button class="ts-password-toggle" type="button" aria-label="Afficher le mot de passe actuel"
                    aria-controls="currentPassword" aria-pressed="false" data-password-toggle
                    data-show-label="Afficher le mot de passe actuel" data-hide-label="Masquer le mot de passe actuel">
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
                <span class="ts-feedback"><?= e($pwErrors['current_password'] ?? '') ?></span>
              </span>
            </label>
            <label class="ts-field">
              <span class="ts-label">Nouveau mot de passe</span>
              <span class="ts-password-field <?= !empty($pwErrors['new_password']) ? 'is-invalid' : '' ?>">
                <span class="ts-password-control">
                  <input id="newPassword" type="password" name="new_password" autocomplete="new-password" required minlength="10"
                         class="ts-input <?= cls_invalid($pwErrors, 'new_password') ?>">
                  <button class="ts-password-toggle" type="button" aria-label="Afficher le nouveau mot de passe"
                    aria-controls="newPassword" aria-pressed="false" data-password-toggle
                    data-show-label="Afficher le nouveau mot de passe" data-hide-label="Masquer le nouveau mot de passe">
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
                <span class="ts-feedback"><?= e($pwErrors['new_password'] ?? '') ?></span>
              </span>
            </label>
            <label class="ts-field">
              <span class="ts-label">Confirmation</span>
              <span class="ts-password-field <?= !empty($pwErrors['confirm_password']) ? 'is-invalid' : '' ?>">
                <span class="ts-password-control">
                  <input id="confirmPassword" type="password" name="confirm_password" autocomplete="new-password" required
                         class="ts-input <?= cls_invalid($pwErrors, 'confirm_password') ?>">
                  <button class="ts-password-toggle" type="button" aria-label="Afficher la confirmation du mot de passe"
                    aria-controls="confirmPassword" aria-pressed="false" data-password-toggle
                    data-show-label="Afficher la confirmation du mot de passe" data-hide-label="Masquer la confirmation du mot de passe">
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
                <span class="ts-feedback"><?= e($pwErrors['confirm_password'] ?? '') ?></span>
              </span>
            </label>
            <div class="ts-span2"><button class="ts-btn" type="submit">Modifier le mot de passe</button></div>
          </form>

          <h2 class="ts-label" style="margin-top:1.5rem"><?= e(t('profile.language')) ?> / <?= e(t('profile.notifications')) ?></h2>
          <form method="post" action="/profile" class="ts-formgrid">
            <?= Csrf::field() ?>
            <input type="hidden" name="nom" value="<?= e($profile['nom']) ?>">
            <input type="hidden" name="prenom" value="<?= e($profile['prenom']) ?>">
            <input type="hidden" name="telephone" value="<?= e($profile['telephone'] ?? '') ?>">
            <label class="ts-field">
              <span class="ts-label"><?= e(t('profile.language')) ?></span>
              <select class="ts-select" name="language">
                <option value="fr" <?= $preferences['language'] === 'fr' ? 'selected' : '' ?>>Français</option>
                <option value="mg" <?= $preferences['language'] === 'mg' ? 'selected' : '' ?>>Malagasy</option>
              </select>
            </label>
            <label class="ts-field">
              <span class="ts-label"><?= e(t('profile.notifications')) ?></span>
              <select class="ts-select" name="notifications_enabled">
                <option value="1" <?= (int)$preferences['notifications_enabled'] === 1 ? 'selected' : '' ?>>Activées</option>
                <option value="0" <?= (int)$preferences['notifications_enabled'] === 0 ? 'selected' : '' ?>>Désactivées</option>
              </select>
              <span class="ts-help"><?= e(t('profile.notifications_help')) ?></span>
            </label>
            <div class="ts-span2"><button class="ts-btn" type="submit"><?= e(t('profile.save')) ?></button></div>
          </form>
        </div>
      </article>
    </div>
  </main>
  <?php include __DIR__ . '/../partials/public_footer.php'; ?>
  <script src="/js/password-toggle.js" defer></script>
</body>
</html>