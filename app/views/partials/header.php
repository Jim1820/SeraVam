<?php
$user = current_user();
?>
<header class="ts-header">
  <div class="ts-container ts-header__in">
    <a class="ts-logo" href="/" aria-label="Tsara Motors, accueil">
      <span class="ts-logo__mark" aria-hidden="true">
        <svg viewBox="0 0 40 40" width="34" height="34" fill="none">
          <path d="M9 25.5c2.4-7.4 5.4-11 9-11s6.6 3.6 9 11" stroke="white" stroke-width="2.4" stroke-linecap="round"/>
          <circle cx="13.5" cy="26" r="2.6" fill="white"/><circle cx="26.5" cy="26" r="2.6" fill="white"/>
        </svg>
      </span>
      <span><b>Tsara Motors</b><small>Location &amp; vente · Antananarivo</small></span>
    </a>
    <nav class="ts-nav" aria-label="Navigation principale">
      <a href="/" class="is-active">Catalogue</a>
      <a href="/#vehicules">Nos offres</a>
      <?php if (!$user): ?><a href="/register">Demander un compte</a><?php endif; ?>
      <?php if ($user): ?>
        <?php $dashboard = ['admin' => '/admin', 'gestionnaire' => '/manager', 'vendeur' => '/employee'][$user['role'] ?? ''] ?? '/'; ?>
        <a href="<?= e($dashboard) ?>">Mon espace</a>
        <a href="/profile">Mon profil</a>
      <?php endif; ?>
    </nav>
    <details class="ts-mobile-nav">
      <summary aria-label="Ouvrir la navigation">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
      </summary>
      <nav aria-label="Navigation mobile">
        <a href="/">Catalogue</a>
        <a href="/#vehicules">Nos offres</a>
        <?php if ($user): ?>
          <a href="<?= e($dashboard) ?>">Mon espace</a>
          <a href="/profile">Mon profil</a>
        <?php else: ?>
          <a href="/register">Demander un compte</a>
          <a href="/login">Se connecter</a>
        <?php endif; ?>
      </nav>
    </details>
    <div class="ts-header__actions">
      <?php if ($user): ?>
        <span class="ts-header__greeting">Bonjour <?= e($user['prenom'] ?? '') ?></span>
        <form method="post" action="/logout">
          <?= Csrf::field() ?>
          <button class="ts-btn ts-btn--secondary ts-btn--sm" type="submit">Se déconnecter</button>
        </form>
      <?php else: ?>
        <a class="ts-btn ts-btn--secondary ts-btn--sm" href="/login">Se connecter</a>
        <a class="ts-btn ts-btn--sm" href="/register">Créer un compte</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<script src="/js/resilience.js" defer></script>
