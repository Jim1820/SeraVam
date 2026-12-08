<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Espace employé</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/role_nav.php'; ?>
<main class="container py-4">
  <h1 class="h3 mb-4">Espace employé</h1>
  <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
  <?php endif; ?>

  <div class="row g-4">
    <section class="col-lg-4">
      <div class="card h-100">
        <div class="card-header">Saisir un nouveau client</div>
        <div class="card-body">
          <form method="post" action="/employee/clients">
            <?= Csrf::field() ?>
            <label class="form-label" for="client-nom">Nom</label>
            <input class="form-control mb-2" id="client-nom" name="nom" required minlength="2">
            <label class="form-label" for="client-prenom">Prénom</label>
            <input class="form-control mb-2" id="client-prenom" name="prenom">
            <label class="form-label" for="client-phone">Téléphone</label>
            <input class="form-control mb-2" id="client-phone" name="telephone">
            <label class="form-label" for="client-email">E-mail</label>
            <input class="form-control mb-2" id="client-email" name="email" type="email">
            <label class="form-label" for="client-address">Adresse</label>
            <textarea class="form-control mb-3" id="client-address" name="adresse" rows="2"></textarea>
            <button class="btn btn-primary" type="submit">Enregistrer le client</button>
          </form>
        </div>
      </div>
    </section>

    <section class="col-lg-4">
      <div class="card h-100">
        <div class="card-header">Initialiser une vente</div>
        <div class="card-body">
          <form method="post" action="/employee/sales">
            <?= Csrf::field() ?>
            <label class="form-label" for="sale-vehicle">Véhicule disponible</label>
            <select class="form-select mb-2" id="sale-vehicle" name="vehicle_id" required>
              <option value="" selected disabled>Choisir un véhicule</option>
              <?php foreach ($options['vehicles'] as $vehicle): ?>
                <option value="<?= e($vehicle['id']) ?>"><?= e($vehicle['marque'] . ' ' . $vehicle['modele'] . ' — ' . number_format((float)$vehicle['prix'], 0, ',', ' ') . ' Ar') ?></option>
              <?php endforeach; ?>
            </select>
            <label class="form-label" for="sale-client">Client</label>
            <select class="form-select mb-2" id="sale-client" name="client_id" required>
              <option value="" selected disabled>Choisir un client</option>
              <?php foreach ($options['clients'] as $client): ?>
                <option value="<?= e($client['id']) ?>"><?= e($client['nom'] . ' ' . $client['prenom']) ?></option>
              <?php endforeach; ?>
            </select>
            <?php if (!$options['vehicles']): ?><p class="small text-muted">Aucun véhicule disponible pour une vente.</p><?php endif; ?>
            <?php if (!$options['clients']): ?><p class="small text-muted">Saisissez d’abord un client dans le formulaire à gauche.</p><?php endif; ?>
            <label class="form-label" for="sale-offer">Offre (facultatif)</label>
            <select class="form-select mb-3" id="sale-offer" name="offer_id">
              <option value="">Aucune offre</option>
              <?php foreach ($options['offers'] as $offer): ?>
                <?php if ($offer['service'] === null || $offer['service'] === 'vente'): ?>
                  <option value="<?= e($offer['id']) ?>"><?= e($offer['libelle']) ?></option>
                <?php endif; ?>
              <?php endforeach; ?>
            </select>
            <button class="btn btn-primary" type="submit" <?= !$options['vehicles'] || !$options['clients'] ? 'disabled' : '' ?>>Créer en attente de validation</button>
          </form>
        </div>
      </div>
    </section>

    <section class="col-lg-4">
      <div class="card h-100">
        <div class="card-header">Initialiser une location</div>
        <div class="card-body">
          <form method="post" action="/employee/rentals">
            <?= Csrf::field() ?>
            <label class="form-label" for="rental-vehicle">Véhicule disponible</label>
            <select class="form-select mb-2" id="rental-vehicle" name="vehicle_id" required>
              <option value="" selected disabled>Choisir un véhicule</option>
              <?php foreach ($options['vehicles'] as $vehicle): ?>
                <option value="<?= e($vehicle['id']) ?>"><?= e($vehicle['marque'] . ' ' . $vehicle['modele']) ?></option>
              <?php endforeach; ?>
            </select>
            <label class="form-label" for="rental-client">Client</label>
            <select class="form-select mb-2" id="rental-client" name="client_id" required>
              <option value="" selected disabled>Choisir un client</option>
              <?php foreach ($options['clients'] as $client): ?>
                <option value="<?= e($client['id']) ?>"><?= e($client['nom'] . ' ' . $client['prenom']) ?></option>
              <?php endforeach; ?>
            </select>
            <label class="form-label" for="rental-tariff">Tarif journalier</label>
            <select class="form-select mb-2" id="rental-tariff" name="tariff_id" required>
              <option value="" selected disabled>Choisir un tarif</option>
              <?php foreach ($options['tariffs'] as $tariff): ?>
                <option value="<?= e($tariff['id']) ?>"><?= e($tariff['libelle'] . ' — ' . number_format((float)$tariff['prix'], 0, ',', ' ') . ' Ar/jour') ?></option>
              <?php endforeach; ?>
            </select>
            <?php if (!$options['vehicles']): ?><p class="small text-muted">Aucun véhicule disponible pour une location.</p><?php endif; ?>
            <?php if (!$options['clients']): ?><p class="small text-muted">Saisissez d’abord un client dans le formulaire à gauche.</p><?php endif; ?>
            <?php if (!$options['tariffs']): ?><p class="small text-muted">Aucun tarif de location actif n’est configuré.</p><?php endif; ?>
            <div class="row">
              <div class="col"><label class="form-label" for="date-debut">Début</label><input class="form-control mb-2" id="date-debut" name="date_debut" type="date" min="<?= e(date('Y-m-d')) ?>" required></div>
              <div class="col"><label class="form-label" for="date-fin">Fin</label><input class="form-control mb-2" id="date-fin" name="date_fin" type="date" min="<?= e(date('Y-m-d')) ?>" required></div>
            </div>
            <label class="form-label" for="rental-offer">Offre (facultatif)</label>
            <select class="form-select mb-3" id="rental-offer" name="offer_id">
              <option value="">Aucune offre</option>
              <?php foreach ($options['offers'] as $offer): ?>
                <?php if ($offer['service'] === null || $offer['service'] === 'location'): ?>
                  <option value="<?= e($offer['id']) ?>"><?= e($offer['libelle']) ?></option>
                <?php endif; ?>
              <?php endforeach; ?>
            </select>
            <button class="btn btn-primary" type="submit" <?= !$options['vehicles'] || !$options['clients'] || !$options['tariffs'] ? 'disabled' : '' ?>>Créer en attente de validation</button>
          </form>
        </div>
      </div>
    </section>
  </div>

  <section class="card mt-4">
    <div class="card-header">Clients saisis</div>
    <div class="table-responsive">
      <table class="table table-striped mb-0"><thead><tr><th>Nom</th><th>Téléphone</th><th>E-mail</th></tr></thead><tbody>
      <?php foreach ($clients as $client): ?>
        <tr><td><?= e($client['nom'] . ' ' . $client['prenom']) ?></td><td><?= e($client['telephone'] ?? '') ?></td><td><?= e($client['email'] ?? '') ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$clients): ?><tr><td colspan="3" class="text-center text-muted">Aucun client saisi.</td></tr><?php endif; ?>
      </tbody></table>
    </div>
  </section>
</main>
</body>
</html>
