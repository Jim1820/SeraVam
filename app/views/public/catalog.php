<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Catalogue de véhicules · Tsara Motors</title>
  <link rel="stylesheet" href="/css/madadrive.css">
</head>

<body class="ts-body">
  <?php include __DIR__ . '/../partials/header.php'; ?>
  <section class="ts-hero">
    <div class="ts-container ts-hero__in">
      <span class="ts-pill">Location &amp; vente · Madagascar</span>
      <h1>Le véhicule idéal, au bon prix, dès aujourd’hui.</h1>
      <p>Découvrez notre sélection de véhicules disponibles à la vente et trouvez celui qui répond à vos besoins.</p>
      <div class="ts-hero__cta">
        <a class="ts-btn" href="/register">Demander un accès</a>
        <a class="ts-btn ts-btn--ghost" href="/login">Espace équipe</a>
      </div>
    </div>
  </section>

  <main class="ts-main">
    <div class="ts-container ts-stack">
      <form class="ts-card ts-filters" method="get" action="/">
        <div class="ts-fgrid">
          <label class="ts-field ts-c5">
            <span class="ts-label">Recherche</span>
            <input class="ts-input" name="q" value="<?= e($filters['q']) ?>"
              placeholder="Marque, modèle ou immatriculation">
          </label>
          <label class="ts-field ts-c3">
            <span class="ts-label">Marque</span>
            <select class="ts-select" name="brand">
              <option value="0">Toutes les marques</option>
              <?php foreach ($brands as $brand): ?>
                <option value="<?= e($brand['id_marque']) ?>" <?= (int) $filters['brand'] === (int) $brand['id_marque'] ? 'selected' : '' ?>><?= e($brand['nom']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="ts-field ts-c2">
            <span class="ts-label">Prix minimum (Ar)</span>
            <input class="ts-input" name="min_price" type="number" min="0" value="<?= e($filters['min_price']) ?>">
          </label>
          <label class="ts-field ts-c2">
            <span class="ts-label">Prix maximum (Ar)</span>
            <input class="ts-input" name="max_price" type="number" min="0" value="<?= e($filters['max_price']) ?>">
          </label>
        </div>
        <div class="ts-filters__foot">
          <span class="ts-count"><b><?= e($total) ?></b> véhicule<?= (int) $total === 1 ? '' : 's' ?>
            disponible<?= (int) $total === 1 ? '' : 's' ?></span>
          <div class="ts-actions">
            <a class="ts-btn ts-btn--secondary ts-btn--sm" href="/">Effacer</a>
            <button class="ts-btn ts-btn--sm" type="submit">Rechercher</button>
          </div>
        </div>
      </form>

      <?php if (!$vehicles): ?>
        <div class="ts-empty">
          <span class="ts-empty__ico" aria-hidden="true">⌕</span>
          <h3>Aucun véhicule trouvé</h3>
          <p>Aucun véhicule disponible ne correspond à ces critères. Modifiez les filtres pour élargir votre recherche.
          </p>
          <a class="ts-btn ts-btn--secondary ts-btn--sm" href="/">Réinitialiser les filtres</a>
        </div>
      <?php else: ?>
        <section class="ts-grid" id="vehicules" aria-label="Véhicules disponibles">
          <?php foreach ($vehicles as $vehicle): ?>
            <?php
            $fichier = basename((string) ($vehicle['image'] ?? ''));
            $existe = $fichier !== ''
              && is_file(dirname(__DIR__, 3) . '/public/assets/images/' . $fichier);
            $src = '/assets/images/' . ($existe ? rawurlencode($fichier) : 'product-placeholder.svg');
            ?>
            <article class="ts-vcard">
              <div class="ts-vmedia">
                <img class="<?= $existe ? '' : 'is-placeholder' ?>" src="<?= e($src) ?>"
                  alt="<?= e($vehicle['marque'] . ' ' . $vehicle['modele']) ?>" loading="lazy">
                <div class="ts-vmedia__tl"><span class="ts-chip ts-chip--green"><i></i>Disponible</span></div>
                <span class="ts-vmedia__tr"><?= e($vehicle['matricule']) ?></span>
              </div>
              <div class="ts-vbody">
                <span class="ts-brand"><?= e($vehicle['marque']) ?></span>
                <h2 class="ts-vtitle"><?= e($vehicle['modele']) ?></h2>
                <?php if (!empty($vehicle['detail'])): ?>
                  <p class="ts-vdesc"><?= e($vehicle['detail']) ?></p><?php endif; ?>
                <div class="ts-pricepanel">
                  <div class="is-brand"><span>Prix de
                      vente</span><b><?= e(number_format((float) $vehicle['prix'], 0, ',', ' ')) ?> Ar</b></div>
                </div>
                <div class="ts-vactions">
                  <a class="ts-btn ts-btn--secondary ts-btn--sm"
                    href="/vehicles/detail?id=<?= e($vehicle['id']) ?>">Détails</a>
                  <a class="ts-btn ts-btn--sm" href="/login">Nous contacter</a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </section>

        <?php $pages = (int) ceil($total / $page_size); ?>
        <?php if ($pages > 1): ?>
          <nav class="ts-pagination" aria-label="Pagination">
            <span>Page <?= e($page) ?> sur <?= e($pages) ?></span>
            <ul class="ts-pager">
              <?php for ($number = 1; $number <= $pages; $number++): ?>
                <li class="<?= $number === $page ? 'is-active' : '' ?>">
                  <a href="?<?= e(http_build_query(array_merge($filters, ['page' => $number]))) ?>" <?= $number === $page ? ' aria-current="page"' : '' ?>><?= e($number) ?></a>
                </li>
              <?php endfor; ?>
            </ul>
          </nav>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </main>
  <?php include __DIR__ . '/../partials/public_footer.php'; ?>
</body>

</html>