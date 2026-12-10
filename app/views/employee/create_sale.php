<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Créer une vente</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
  <link rel="stylesheet" href="/css/madadrive.css">
</head>
<body class="bg-light ts-app-body">
<?php include __DIR__ . '/../partials/role_nav.php'; ?>
<main class="container py-4 ts-app-main">
  <a class="md-back-link" href="/employee">← Retour à l’espace vendeur</a>
  <header class="ts-pagehead">
    <div><small>Nouvelle transaction · Commercial</small>
      <h1>Créer une vente</h1>
      <p>La vente sera envoyée au gestionnaire pour validation.</p></div>
  </header>
  <?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div><?php endif; ?>

  <div class="row g-4">
    <section class="col-lg-8">
      <div class="card">
        <div class="card-header">Informations de la vente</div>
        <div class="card-body">
          <form method="post" action="/employee/sales" class="row g-3">
            <?= Csrf::field() ?>
            <div class="col-12">
              <label class="form-label" for="sale-vehicle">Véhicule disponible *</label>
              <select class="form-select" id="sale-vehicle" name="vehicle_id" required>
                <option value="" selected disabled>Choisir un véhicule à vendre</option>
                <?php foreach ($options['vehicles'] as $vehicle): ?>
                  <option value="<?= e($vehicle['id']) ?>"><?= e($vehicle['marque'] . ' ' . $vehicle['modele'] . ' · ' . $vehicle['matricule'] . ' — ' . number_format((float)$vehicle['prix'], 0, ',', ' ') . ' Ar') ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (!$options['vehicles']): ?><small class="form-text text-muted">Aucun véhicule disponible pour une vente.</small><?php endif; ?>
            </div>
            <div class="col-12">
              <label class="form-label" for="sale-client">Client *</label>
              <select class="form-select" id="sale-client" name="client_id" required>
                <option value="" selected disabled>Choisir un client</option>
                <?php foreach ($options['clients'] as $client): ?>
                  <option value="<?= e($client['id']) ?>"><?= e(trim($client['prenom'] . ' ' . $client['nom'])) ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (!$options['clients']): ?><small class="form-text text-muted">Ajoutez d’abord le client depuis votre espace vendeur.</small><?php endif; ?>
            </div>
            <div class="col-12">
              <label class="form-label" for="sale-offer">Offre commerciale <span class="fw-normal text-muted">(facultatif)</span></label>
              <select class="form-select" id="sale-offer" name="offer_id">
                <option value="">Aucune offre</option>
                <?php foreach ($options['offers'] as $offer): ?>
                  <?php if ($offer['service'] === null || $offer['service'] === 'vente'): ?>
                    <option value="<?= e($offer['id']) ?>"><?= e($offer['libelle']) ?></option>
                  <?php endif; ?>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12 d-flex flex-wrap justify-content-end gap-2 border-top pt-3">
              <a class="ts-btn ts-btn--secondary" href="/employee">Annuler</a>
              <button class="ts-btn" type="submit" <?= !$options['vehicles'] || !$options['clients'] ? 'disabled' : '' ?>>Créer la vente</button>
            </div>
          </form>
        </div>
      </div>
    </section>
    <aside class="col-lg-4">
      <div class="md-info-panel">
        <span class="md-info-kicker">Étape suivante</span>
        <h2 class="h5 mt-2">Validation gestionnaire</h2>
        <p class="mb-0 text-muted">Après création, la vente apparaît dans la file de traitement. Le gestionnaire peut la vérifier, modifier son montant ou la confirmer.</p>
      </div>
    </aside>
  </div>
</main>
</body>
</html>
