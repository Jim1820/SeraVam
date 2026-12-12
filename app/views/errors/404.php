<?php
$base = $base ?? '';
$url  = $url ?? '';
$e = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Page introuvable — Tsara Motors</title>
    <link rel="stylesheet" href="<?= $e($base) ?>/css/madadrive.css">
    <link rel="stylesheet" href="<?= $e($base) ?>/css/404.css">
</head>
<body class="ts-body">

<header class="ts-header">
    <div class="ts-container ts-header__in">
        <a class="ts-logo" href="<?= $e($base) ?>/">
            <span class="ts-logo__mark">
                <svg class="ts-ico ts-ico--lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 17H3v-5l2-5h14l2 5v5h-2M3 12h18M9 17h6"/>
                    <circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/>
                </svg>
            </span>
            <span><b>Tsara Motors</b><small>Vente &amp; location</small></span>
        </a>
    </div>
</header>

<main class="ts-404">
    <div class="ts-container ts-404__in">
        <span class="ts-pill">Erreur 404</span>
        <p class="ts-404__code" aria-hidden="true">4<span>0</span>4</p>
        <h1>Vous avez pris la mauvaise route</h1>
        <p class="ts-404__text">La page demandée n'existe pas, a été déplacée ou n'est plus disponible.</p>

        <?php if ($url !== ''): ?>
            <code class="ts-404__url"><?= $e($url) ?></code>
        <?php endif; ?>

        <div class="ts-404__cta">
            <a class="ts-btn ts-btn--lg" href="<?= $e($base) ?>/">Retour à l'accueil</a>
            <button class="ts-btn ts-btn--ghost ts-btn--lg" type="button" onclick="history.back()">Page précédente</button>
        </div>
    </div>
</main>

</body>
</html>