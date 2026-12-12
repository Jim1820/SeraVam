<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Tarifs et offres</title><link rel="stylesheet" href="/css/bootstrap.min.css"><link rel="stylesheet" href="/css/madadrive.css"></head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/role_nav.php'; ?>
<main class="container py-4">
  <h1 class="h3 mb-4">Tarifs et offres</h1>
  <?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
  <div class="row g-4">
    <section class="col-lg-6"><div class="card h-100">
      <div class="card-header">Créer un tarif</div><div class="card-body">
        <form class="row g-2" method="post" action="/manager/pricing/tariff">
          <?= Csrf::field() ?>
          <div class="col-12"><input class="form-control" name="libelle" placeholder="Libellé" required></div>
          <div class="col-6"><select class="form-select" name="service"><option value="location">Location</option><option value="vente">Vente</option></select></div>
          <div class="col-6"><input class="form-control" name="prix" type="number" min="0" step="1" placeholder="Prix" required></div>
          <div class="col-6"><label class="form-label">Valide à partir du</label><input class="form-control" name="date_debut" type="date" required></div>
          <div class="col-6"><label class="form-label">Valide jusqu’au (facultatif)</label><input class="form-control" name="date_fin" type="date"></div>
          <div class="col-12"><button class="btn btn-primary">Ajouter le tarif</button></div>
        </form>
      </div>
      <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Tarif</th><th>Prix</th><th>Période</th><th></th></tr></thead><tbody>
      <?php foreach ($data['tariffs'] as $tariff): ?>
        <tr><td colspan="4">
          <form class="row g-2 align-items-end" method="post" action="/manager/pricing/tariff">
            <?= Csrf::field() ?><input type="hidden" name="tariff_id" value="<?= e($tariff['id']) ?>">
            <div class="col-md-3"><label class="form-label">Libellé</label><input class="form-control form-control-sm" name="libelle" value="<?= e($tariff['libelle']) ?>" required></div>
            <div class="col-md-2"><label class="form-label">Service</label><select class="form-select form-select-sm" name="service"><option value="location" <?= $tariff['service'] === 'location' ? 'selected' : '' ?>>Location</option><option value="vente" <?= $tariff['service'] === 'vente' ? 'selected' : '' ?>>Vente</option></select></div>
            <div class="col-md-2"><label class="form-label">Prix</label><input class="form-control form-control-sm" name="prix" type="number" min="0" step="1" value="<?= e($tariff['prix']) ?>" required></div>
            <div class="col-md-2"><label class="form-label">Début</label><input class="form-control form-control-sm" name="date_debut" type="date" value="<?= e($tariff['date_debut']) ?>" required></div>
            <div class="col-md-2"><label class="form-label">Fin</label><input class="form-control form-control-sm" name="date_fin" type="date" value="<?= e($tariff['date_fin'] ?? '') ?>"></div>
            <div class="col-md-1"><button class="btn btn-sm btn-primary">Modifier</button></div>
          </form>
          <div class="mt-2 d-flex justify-content-between"><span><?= e(number_format((float)$tariff['prix'], 0, ',', ' ')) ?> Ar · <?= e($tariff['service']) ?> · <?= e($tariff['date_debut'] . ' → ' . ($tariff['date_fin'] ?? 'sans fin')) ?></span>
          <form method="post" action="/manager/pricing/status"><?= Csrf::field() ?><input type="hidden" name="type" value="tarif"><input type="hidden" name="id" value="<?= e($tariff['id']) ?>"><input type="hidden" name="active" value="<?= $tariff['is_active'] ? '0' : '1' ?>"><button class="btn btn-sm btn-outline-secondary"><?= $tariff['is_active'] ? 'Désactiver' : 'Activer' ?></button></form></div>
        </td></tr>
      <?php endforeach; ?>
      <?php if (!$data['tariffs']): ?><tr><td colspan="4" class="text-center text-muted">Aucun tarif.</td></tr><?php endif; ?>
      </tbody></table></div>
    </div></section>

    <section class="col-lg-6"><div class="card h-100">
      <div class="card-header">Créer une offre</div><div class="card-body">
        <form class="row g-2" method="post" action="/manager/pricing/offer">
          <?= Csrf::field() ?>
          <div class="col-12"><input class="form-control" name="libelle" placeholder="Libellé" required></div>
          <div class="col-12"><input class="form-control" name="description" placeholder="Description"></div>
          <div class="col-4"><select class="form-select" name="service"><option value="tous">Tous</option><option value="location">Location</option><option value="vente">Vente</option></select></div>
          <div class="col-4"><select class="form-select" name="type_remise"><option value="pourcentage">Pourcentage</option><option value="montant">Montant fixe</option></select></div>
          <div class="col-4"><input class="form-control" name="valeur_remise" type="number" min="0.01" step="0.01" placeholder="Valeur" required></div>
          <div class="col-6"><label class="form-label">Début</label><input class="form-control" name="date_debut" type="date" required></div>
          <div class="col-6"><label class="form-label">Fin</label><input class="form-control" name="date_fin" type="date" required></div>
          <div class="col-12"><button class="btn btn-primary">Ajouter l’offre</button></div>
        </form>
      </div>
      <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Offre</th><th>Remise</th><th>Période</th><th></th></tr></thead><tbody>
      <?php foreach ($data['offers'] as $offer): ?>
        <tr><td colspan="4">
          <form class="row g-2 align-items-end" method="post" action="/manager/pricing/offer">
            <?= Csrf::field() ?><input type="hidden" name="offer_id" value="<?= e($offer['id']) ?>">
            <div class="col-md-3"><label class="form-label">Libellé</label><input class="form-control form-control-sm" name="libelle" value="<?= e($offer['libelle']) ?>" required></div>
            <div class="col-md-3"><label class="form-label">Description</label><input class="form-control form-control-sm" name="description" value="<?= e($offer['description'] ?? '') ?>"></div>
            <div class="col-md-2"><label class="form-label">Service</label><select class="form-select form-select-sm" name="service"><option value="tous" <?= !$offer['service'] ? 'selected' : '' ?>>Tous</option><option value="location" <?= $offer['service'] === 'location' ? 'selected' : '' ?>>Location</option><option value="vente" <?= $offer['service'] === 'vente' ? 'selected' : '' ?>>Vente</option></select></div>
            <div class="col-md-2"><label class="form-label">Remise</label><div class="input-group input-group-sm"><input class="form-control" name="valeur_remise" type="number" min="0.01" step="0.01" value="<?= e($offer['valeur_remise']) ?>" required><select class="form-select" name="type_remise"><option value="pourcentage" <?= $offer['type_remise'] === 'pourcentage' ? 'selected' : '' ?>>%</option><option value="montant" <?= $offer['type_remise'] === 'montant' ? 'selected' : '' ?>>Ar</option></select></div></div>
            <div class="col-md-1"><label class="form-label">Début</label><input class="form-control form-control-sm" name="date_debut" type="date" value="<?= e($offer['date_debut']) ?>" required></div>
            <div class="col-md-1"><label class="form-label">Fin</label><input class="form-control form-control-sm" name="date_fin" type="date" value="<?= e($offer['date_fin']) ?>" required></div>
            <div class="col-12"><button class="btn btn-sm btn-primary">Modifier</button></div>
          </form>
          <div class="mt-2 d-flex justify-content-between"><span><?= e($offer['libelle']) ?> · <?= e($offer['valeur_remise']) ?> <?= $offer['type_remise'] === 'pourcentage' ? '%' : 'Ar' ?> · <?= e($offer['date_debut'] . ' → ' . $offer['date_fin']) ?></span>
          <form method="post" action="/manager/pricing/status"><?= Csrf::field() ?><input type="hidden" name="type" value="offre"><input type="hidden" name="id" value="<?= e($offer['id']) ?>"><input type="hidden" name="active" value="<?= $offer['is_active'] ? '0' : '1' ?>"><button class="btn btn-sm btn-outline-secondary"><?= $offer['is_active'] ? 'Désactiver' : 'Activer' ?></button></form></div>
        </td></tr>
      <?php endforeach; ?>
      <?php if (!$data['offers']): ?><tr><td colspan="4" class="text-center text-muted">Aucune offre.</td></tr><?php endif; ?>
      </tbody></table></div>
    </div></section>
  </div>
</main>
</body>
</html>
