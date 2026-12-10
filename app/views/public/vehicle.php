<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($vehicle['marque'] . ' ' . $vehicle['modele']) ?> · Tsara Motors</title>
  <link rel="stylesheet" href="/css/madadrive.css">
</head>

<body class="ts-body">
  <?php include __DIR__ . '/../partials/header.php'; ?>
  <main class="ts-main">
    <div class="ts-detail">
      <a class="ts-back" href="/">← Retour au catalogue</a>
      <article class="ts-dcard">
        <?php
        $fichier = basename((string) ($vehicle['image'] ?? ''));
        $existe = $fichier !== ''
          && is_file(dirname(__DIR__, 3) . '/public/assets/images/' . $fichier);
        $src = '/assets/images/' . ($existe ? rawurlencode($fichier) : 'product-placeholder.svg');
        ?>
        
        <div class="ts-dmedia">
          <img class="<?= $existe ? '' : 'is-placeholder' ?>" src="<?= e($src) ?>"
            alt="<?= e($vehicle['marque'] . ' ' . $vehicle['modele']) ?>">
          <div class="ts-dmedia__badges"><span class="ts-chip ts-chip--green"><i></i>Disponible</span></div>
        </div>
        <div class="ts-dbody">
          <div class="ts-dtop">
            <div>
              <p class="ts-brand"><?= e($vehicle['marque']) ?></p>
              <h1 class="ts-dtitle"><?= e($vehicle['modele']) ?></h1>
            </div>
            <span class="ts-plate"><?= e($vehicle['matricule']) ?></span>
          </div>
          <?php if (!empty($vehicle['detail'])): ?>
            <p class="ts-dtext"><?= e($vehicle['detail']) ?></p><?php endif; ?>
          <div class="ts-specs">
            <div class="ts-spec"><small>Marque</small><b><?= e($vehicle['marque']) ?></b></div>
            <div class="ts-spec"><small>Modèle</small><b><?= e($vehicle['modele']) ?></b></div>
            <div class="ts-spec"><small>Immatriculation</small><b><?= e($vehicle['matricule']) ?></b></div>
            <div class="ts-spec"><small>Disponibilité</small><b>Vente</b></div>
          </div>
          <div class="ts-pricebox">
            <div><small>Prix de vente</small><strong><?= e(number_format((float) $vehicle['prix'], 0, ',', ' ')) ?>
                Ar</strong></div>
          </div>
          <div class="ts-dfoot">
            <p class="ts-phone">Pour une vente ou une location, contactez notre équipe.</p>
            <a class="ts-btn" href="/login">Contacter un employé</a>
          </div>
        </div>
      </article>
    </div>
  </main>
  <?php include __DIR__ . '/../partials/public_footer.php'; ?>
</body>

</html>