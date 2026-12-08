<?php
$user = $user ?? current_user();
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="/">Parc automobile</a>
    <div class="navbar-nav me-auto">
      <a class="nav-link" href="/">Véhicules</a>
      <?php if (($user['role'] ?? '') === 'admin'): ?>
        <a class="nav-link" href="/admin">Administration</a>
        <a class="nav-link" href="/admin/users">Comptes</a>
        <a class="nav-link" href="/admin/history">Historique</a>
      <?php elseif (($user['role'] ?? '') === 'gestionnaire'): ?>
        <a class="nav-link" href="/manager">Tableau de bord</a>
        <a class="nav-link" href="/manager/vehicles">Parc</a>
        <a class="nav-link" href="/manager/sales">Ventes</a>
        <a class="nav-link" href="/manager/rentals">Locations</a>
        <a class="nav-link" href="/manager/payments">Paiements</a>
        <a class="nav-link" href="/manager/pricing">Tarifs et offres</a>
        <a class="nav-link" href="/manager/reports">Rapports</a>
        <a class="nav-link" href="/manager/history">Historique</a>
      <?php elseif (($user['role'] ?? '') === 'vendeur'): ?>
        <a class="nav-link" href="/employee">Espace employé</a>
      <?php endif; ?>
    </div>
    <?php if ($user): ?>
      <span class="navbar-text me-3"><?= e($user['prenom']) ?> (<?= e($user['role']) ?>)</span>
      <form method="post" action="/logout">
        <?= Csrf::field() ?>
        <button class="btn btn-outline-light btn-sm" type="submit">Déconnexion</button>
      </form>
    <?php else: ?>
      <a class="btn btn-outline-light btn-sm" href="/login">Connexion</a>
      <a class="btn btn-light btn-sm ms-2" href="/register">Créer un compte</a>
    <?php endif; ?>
  </div>
</nav>
