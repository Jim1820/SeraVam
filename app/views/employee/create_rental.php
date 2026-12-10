<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Créer une location</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
  <link rel="stylesheet" href="/css/madadrive.css">
</head>
<body class="bg-light ts-app-body">
<?php include __DIR__ . '/../partials/role_nav.php'; ?>
<main class="container py-4 ts-app-main">
  <a class="md-back-link" href="/employee">← Retour à l’espace vendeur</a>
  <header class="ts-pagehead">
    <div><small>Nouveau contrat · Exploitation</small>
      <h1>Créer une location</h1>
      <p>Choisissez la période et le tarif. Le total est calculé par le système.</p></div>
  </header>
  <?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div><?php endif; ?>

  <div class="row g-4">
    <section class="col-lg-8">
      <div class="card">
        <div class="card-header">Informations de la location</div>
        <div class="card-body">
          <form method="post" action="/employee/rentals" class="row g-3">
            <?= Csrf::field() ?>
            <div class="col-12">
              <label class="form-label" for="rental-vehicle">Véhicule disponible *</label>
              <select class="form-select" id="rental-vehicle" name="vehicle_id" required>
                <option value="" selected disabled>Choisir un véhicule</option>
                <?php foreach ($options['vehicles'] as $vehicle): ?>
                  <option value="<?= e($vehicle['id']) ?>"><?= e($vehicle['marque'] . ' ' . $vehicle['modele'] . ' · ' . $vehicle['matricule']) ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (!$options['vehicles']): ?><small class="form-text text-muted">Aucun véhicule disponible pour une location.</small><?php endif; ?>
            </div>
            <div class="col-12">
              <label class="form-label" for="rental-client">Client *</label>
              <select class="form-select" id="rental-client" name="client_id" required>
                <option value="" selected disabled>Choisir un client</option>
                <?php foreach ($options['clients'] as $client): ?>
                  <option value="<?= e($client['id']) ?>"><?= e(trim($client['prenom'] . ' ' . $client['nom'])) ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (!$options['clients']): ?><small class="form-text text-muted">Ajoutez d’abord le client depuis votre espace vendeur.</small><?php endif; ?>
            </div>
            <div class="col-12">
              <label class="form-label" for="rental-tariff">Tarif journalier *</label>
              <select class="form-select" id="rental-tariff" name="tariff_id" required>
                <option value="" selected disabled>Choisir un tarif actif</option>
                <?php foreach ($options['tariffs'] as $tariff): ?>
                  <option value="<?= e($tariff['id']) ?>"><?= e($tariff['libelle'] . ' — ' . number_format((float)$tariff['prix'], 0, ',', ' ') . ' Ar/jour') ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (!$options['tariffs']): ?><small class="form-text text-muted">Aucun tarif de location actif n’est configuré.</small><?php endif; ?>
            </div>
            <div class="col-md-6"><label class="form-label" for="date-debut">Date de début *</label><input class="form-control" id="date-debut" name="date_debut" type="date" min="<?= e(date('Y-m-d')) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="date-fin">Date de fin *</label><input class="form-control" id="date-fin" name="date_fin" type="date" min="<?= e(date('Y-m-d')) ?>" required></div>
            <div class="col-12">
              <label class="form-label" for="rental-offer">Offre commerciale <span class="fw-normal text-muted">(facultatif)</span></label>
              <select class="form-select" id="rental-offer" name="offer_id">
                <option value="">Aucune offre</option>
                <?php foreach ($options['offers'] as $offer): ?>
                  <?php if ($offer['service'] === null || $offer['service'] === 'location'): ?>
                    <option value="<?= e($offer['id']) ?>"><?= e($offer['libelle']) ?></option>
                  <?php endif; ?>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12 d-flex flex-wrap justify-content-end gap-2 border-top pt-3">
              <a class="ts-btn ts-btn--secondary" href="/employee">Annuler</a>
              <button class="ts-btn" type="submit" <?= !$options['vehicles'] || !$options['clients'] || !$options['tariffs'] ? 'disabled' : '' ?>>Créer la location</button>
            </div>
          </form>
        </div>
      </div>
    </section>
    <aside class="col-lg-4">
      <div class="md-info-panel">
        <span class="md-info-kicker">Étape suivante</span>
        <h2 class="h5 mt-2">Confirmation du contrat</h2>
        <p class="mb-0 text-muted">Le tarif et la durée déterminent le montant total. La demande est transmise au gestionnaire pour confirmation avant le départ.</p>
      </div>
    </aside>
  </div>
</main>
</body>
</html>
