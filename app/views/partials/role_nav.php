<?php
$user = $user ?? current_user();
if (in_array(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), ['/', '/vehicles/detail'], true) || !$user) {
  include __DIR__ . '/header.php';
  return;
}

$role = $user['role'] ?? '';
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$dashboard = ['admin' => '/admin', 'gestionnaire' => '/manager', 'vendeur' => '/employee'][$role] ?? '/';
$roleLabel = ['admin' => 'Administrateur', 'gestionnaire' => 'Gestionnaire', 'vendeur' => 'Vendeur'][$role] ?? 'Utilisateur';
$groups = [];

if ($role === 'admin') {
  $groups = [
    'Pilotage' => [['/admin', 'Tableau de bord', 'grid'], ['/admin/users', 'Comptes', 'users']],
    'Référence' => [['/admin/journal', 'Journal des actions', 'clock'], ['/admin/trash', 'Corbeille', 'trash'], ['/admin/history', 'Historique', 'clock'], ['/', 'Catalogue public', 'globe']],
  ];
} elseif ($role === 'gestionnaire') {
  $groups = [
    'Pilotage' => [['/manager', 'Tableau de bord', 'grid'], ['/manager/reports', 'Rapports', 'chart']],
    'Exploitation' => [['/manager/vehicles', 'Parc véhicules', 'car'], ['/manager/rentals', 'Locations', 'calendar']],
    'Commercial' => [['/manager/sales', 'Ventes', 'bag'], ['/manager/pricing', 'Tarifs & offres', 'percent']],
    'Référence' => [['/manager/history', 'Historique', 'clock'], ['/', 'Catalogue public', 'globe']],
  ];
} elseif ($role === 'vendeur') {
  $groups = [
    'Pilotage' => [['/employee', 'Espace vendeur', 'store']],
    'Commercial' => [['/employee/sales/new', 'Créer une vente', 'bag'], ['/employee/rentals/new', 'Créer une location', 'calendar']],
    'Référence' => [['/', 'Catalogue public', 'globe']],
  ];
}

$icons = [
  'grid' => 'M4 4h7v7H4zM13 4h7v5h-7zM13 11h7v9h-7zM4 13h7v7H4z',
  'users' => 'M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m12-13a4 4 0 1 1-8 0 4 4 0 0 1 8 0Zm2 5a4 4 0 0 1 4 4v2',
  'clock' => 'M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
  'trash' => 'M4 7h16M9 7V4h6v3m-8 0 1 13h8l1-13M10 11v5m4-5v5',
  'globe' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18',
  'car' => 'M5 16h14l-1.5-6h-11L5 16Zm1 0v3m12-3v3M4 12l1-4h14l1 4M7 16h.01M17 16h.01',
  'calendar' => 'M5 4v3m14-3v3M4 9h16M5 6h14a1 1 0 0 1 1 1v12H4V7a1 1 0 0 1 1-1Z',
  'bag' => 'M5 8h14l-1 13H6L5 8Zm4 0V6a3 3 0 0 1 6 0v2',
  'card' => 'M3 6h18v12H3zM3 10h18m-14 4h4',
  'percent' => 'm6 18 12-12M8 8h.01M16 16h.01M10 7a2 2 0 1 1-4 0 2 2 0 0 1 4 0Zm10 10a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z',
  'store' => 'M4 10v10h16V10M3 10l2-6h14l2 6a3 3 0 0 1-5 2 3 3 0 0 1-4 0 3 3 0 0 1-4 0 3 3 0 0 1-5-2Z',
];
$initials = strtoupper(substr($user['prenom'] ?? '', 0, 1) . substr($user['nom'] ?? '', 0, 1));
?>
<input class="ts-shell-toggle" type="checkbox" id="ts-sidebar-toggle" aria-label="Replier ou ouvrir le menu">
<aside class="ts-shell-sidebar" aria-label="Navigation principale">
  <div class="ts-shell-brand">
    <a href="/" class="ts-shell-brand__link" aria-label="Tsara Motors, accueil">
      <span class="ts-shell-logo" aria-hidden="true">
        <svg viewBox="0 0 40 40" width="36" height="36" fill="none">
          <rect x="1.5" y="1.5" width="37" height="37" rx="11" fill="url(#ts-logo-gradient)" />
          <path d="M9 25.5c2.4-7.4 5.4-11 9-11s6.6 3.6 9 11" stroke="white" stroke-width="2.4" stroke-linecap="round" />
          <circle cx="13.5" cy="26" r="2.6" fill="white" />
          <circle cx="26.5" cy="26" r="2.6" fill="white" />
          <defs>
            <linearGradient id="ts-logo-gradient" x1="0" y1="0" x2="40" y2="40">
              <stop stop-color="#e57f3d" />
              <stop offset="1" stop-color="#8a3a19" />
            </linearGradient>
          </defs>
        </svg>
      </span>
      <span class="ts-shell-brand__text"><strong>Tsara Motors</strong><small>Location &amp; vente ·
          Antananarivo</small></span>
    </a>
    <label class="ts-shell-close" for="ts-sidebar-toggle" aria-label="Fermer le menu">×</label>
  </div>
  <nav class="ts-shell-nav">
    <?php foreach ($groups as $group => $links): ?>
      <section class="ts-shell-group">
        <h2><?= e($group) ?></h2>
        <ul>
          <?php foreach ($links as [$href, $label, $icon]):
            $active = $currentPath === $href || ($href !== '/' && strpos($currentPath, $href . '/') === 0);
            ?>
            <li>
              <a class="ts-shell-link<?= $active ? ' is-active' : '' ?>" href="<?= e($href) ?>" title="<?= e($label) ?>"
                <?= $active ? ' aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true">
                  <path d="<?= e($icons[$icon]) ?>" />
                </svg>
                <span><?= e($label) ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endforeach; ?>
  </nav>
  <div class="ts-shell-account">
    <a class="ts-shell-account__user" href="/profile" title="Mon profil" <?= $currentPath === '/profile' ? 'aria-current="page"' : '' ?> style="text-decoration:none;color:inherit">
      <span class="ts-shell-avatar"><?= e($initials) ?></span>
      <span
        class="ts-shell-account__identity"><strong><?= e(trim(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? ''))) ?></strong><small><?= e($roleLabel) ?></small></span>
    </a>
    <form method="post" action="/logout">
      <?= Csrf::field() ?>
      <button class="ts-shell-logout" type="submit">
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="M10 17l5-5-5-5m5 5H3m9-9h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" />
        </svg>
        <span>Se déconnecter</span>
      </button>
    </form>
  </div>
</aside>
<label class="ts-shell-backdrop" for="ts-sidebar-toggle" aria-label="Fermer le menu"></label>
<header class="ts-shell-topbar">
  <label class="ts-shell-menu" for="ts-sidebar-toggle" aria-label="Afficher ou replier le menu">
    <svg viewBox="0 0 24 24" aria-hidden="true">
      <path d="M4 7h16M4 12h16M4 17h16" />
    </svg>
  </label>
  <div class="ts-shell-search">
    <svg viewBox="0 0 24 24" aria-hidden="true">
      <circle cx="11" cy="11" r="7" />
      <path d="m16 16 4 4" />
    </svg>
    <input type="search" aria-label="Rechercher" placeholder="Rechercher un véhicule, un client, un compte…">
  </div>
  <div class="ts-shell-topbar__right">
    <span class="ts-shell-online"><i></i> En ligne</span>
    <details class="ts-shell-user-menu">
      <summary class="ts-shell-topuser">
        <span class="ts-shell-avatar"><?= e($initials) ?></span>
        <span><strong><?= e($user['prenom'] ?? '') ?></strong><small><?= e($roleLabel) ?></small></span>
        <svg class="ts-shell-chevron" viewBox="0 0 24 24" aria-hidden="true">
          <path d="m7 10 5 5 5-5" />
        </svg>
      </summary>
      <div class="ts-shell-dropdown">
        <div class="ts-shell-dropdown__identity">
          <strong><?= e(trim(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? ''))) ?></strong>
          <small><?= e($user['email'] ?? '') ?></small>
          <span><?= e($roleLabel) ?></span>
        </div>
        <a href="/profile" <?= $currentPath === '/profile' ? ' aria-current="page"' : '' ?>>Mon profil</a>
        <a href="/">Voir le catalogue public</a>
        <a href="/profile">Mon profil</a>
        <form method="post" action="/logout">
          <?= Csrf::field() ?>
          <button type="submit">Se déconnecter</button>
        </form>
      </div>
    </details>
  </div>
</header>
<script src="/js/resilience.js" defer></script>