<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Location #<?= e($rental['id']) ?></title><link rel="stylesheet" href="/css/bootstrap.min.css"><link rel="stylesheet" href="/css/madadrive.css"></head>
<body class="bg-light ts-app-body">
<?php include __DIR__ . '/../partials/role_nav.php'; ?>
<main class="container py-4 ts-app-main">
  <a class="md-back-link" href="/manager/rentals">← Retour aux locations</a>
  <header class="ts-pagehead">
    <div><small>Traitement d’une location · Exploitation</small><h1>Dossier location #<?= e($rental['id']) ?></h1><p>Gérez le contrat, la période et son cycle de vie.</p></div>
    <?php $rentalStatus = ['en_attente' => ['En attente', 'ts-chip--orange'], 'confirmee' => ['Confirmée', 'ts-chip--blue'], 'en_cours' => ['En cours', 'ts-chip--green'], 'terminee' => ['Terminée', ''], 'annulee' => ['Annulée', '']][$rental['statut']] ?? [$rental['statut'], '']; ?>
    <div class="ts-actions"><span class="ts-chip <?= e($rentalStatus[1]) ?>"><i></i><?= e($rentalStatus[0]) ?></span></div>
  </header>
  <?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div><?php endif; ?>

  <div class="row g-4">
    <section class="col-lg-7">
      <div class="card">
        <div class="card-header">Résumé du contrat</div>
        <div class="card-body">
          <dl class="md-detail-grid mb-0">
            <div><dt>Véhicule</dt><dd><?= e($rental['modele']) ?></dd></div>
            <div><dt>Immatriculation</dt><dd><?= e($rental['matricule']) ?></dd></div>
            <div><dt>Client</dt><dd><?= e(trim($rental['client_prenom'] . ' ' . $rental['client_nom'])) ?></dd></div>
            <div><dt>Vendeur</dt><dd><?= e($rental['employe'] ?? '—') ?></dd></div>
            <div><dt>Période</dt><dd><?= e($rental['date_debut']) ?> → <?= e($rental['date_fin']) ?></dd></div>
            <div><dt>Tarif journalier</dt><dd><?= e(number_format((float)$rental['prix_jour'], 0, ',', ' ')) ?> Ar</dd></div>
            <?php if ((float)$rental['montant_remise'] > 0): ?><div><dt>Remise</dt><dd><?= e(number_format((float)$rental['montant_remise'], 0, ',', ' ')) ?> Ar</dd></div><?php endif; ?>
            <div class="md-detail-total"><dt>Montant total</dt><dd><?= e(number_format((float)$rental['montant_total'], 0, ',', ' ')) ?> Ar</dd></div>
          </dl>
        </div>
      </div>
      <div class="md-info-panel mt-4">
        <span class="md-info-kicker">Cycle du contrat</span>
        <p class="mb-0 mt-2 text-muted">Validez la réservation, démarrez-la à la date prévue, prolongez-la ou clôturez-la une fois le véhicule retourné.</p>
      </div>
      <div class="card mt-4">
        <div class="card-header">Historique des statuts</div>
        <div class="card-body">
          <?php if ($statusHistory): ?>
            <ol class="mb-0 ps-3">
              <?php foreach ($statusHistory as $change): ?>
                <li class="mb-3">
                  <strong><?= e($change['old_status'] ?: 'Création') ?> → <?= e($change['new_status']) ?></strong>
                  <small class="d-block text-muted">
                    <?= e($change['created_at']) ?> ·
                    <?= e(trim(($change['prenom'] ?? '') . ' ' . ($change['nom'] ?? '')) ?: 'Système') ?>
                  </small>
                </li>
              <?php endforeach; ?>
            </ol>
          <?php else: ?>
            <p class="mb-0 text-muted">Aucun changement de statut enregistré.</p>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <section class="col-lg-5">
      <div class="card">
        <div class="card-header">Modifier le contrat</div>
        <div class="card-body">
          <?php if (!in_array($rental['statut'], ['annulee', 'terminee'], true)): ?>
            <form method="post" action="/manager/rentals/update" class="d-grid gap-3">
              <?= Csrf::field() ?><input type="hidden" name="rental_id" value="<?= e($rental['id']) ?>">
              <div><label class="form-label" for="rental-client">Client</label>
                <select class="form-select" id="rental-client" name="client_id" required>
                  <?php foreach ($clients as $client): ?>
                    <option value="<?= e($client['id']) ?>" <?= (int)$client['id'] === (int)$rental['id_client'] ? 'selected' : '' ?>><?= e(trim($client['prenom'] . ' ' . $client['nom'])) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label class="form-label" for="rental-start">Date de début</label>
                <?php if ($rental['statut'] === 'en_attente'): ?>
                  <input class="form-control" id="rental-start" name="date_debut" type="date" min="<?= e(date('Y-m-d')) ?>" value="<?= e($rental['date_debut']) ?>" required>
                <?php else: ?>
                  <input class="form-control" id="rental-start" type="date" value="<?= e($rental['date_debut']) ?>" disabled>
                  <input type="hidden" name="date_debut" value="<?= e($rental['date_debut']) ?>">
                <?php endif; ?>
              </div>
              <div><label class="form-label" for="rental-end">Date de fin</label><input class="form-control" id="rental-end" name="date_fin" type="date" min="<?= e(date('Y-m-d')) ?>" value="<?= e($rental['date_fin']) ?>" required></div>
              <div><label class="form-label" for="rental-price">Tarif journalier (Ar)</label><input class="form-control" id="rental-price" name="prix_jour" type="number" min="0" step="1" value="<?= e($rental['prix_jour']) ?>" required></div>
              <button class="ts-btn ts-btn--secondary" type="submit">Enregistrer les modifications</button>
            </form>
          <?php else: ?>
            <p class="mb-0 text-muted">Un contrat terminé ou annulé ne peut plus être modifié.</p>
          <?php endif; ?>
        </div>
      </div>

      <div class="card mt-4">
        <div class="card-header">Actions sur la location</div>
        <div class="card-body d-grid gap-2">
          <?php if ($rental['statut'] === 'en_attente' && $rental['date_fin'] >= date('Y-m-d')): ?>
            <form method="post" action="/manager/rentals/action">
              <?= Csrf::field() ?><input type="hidden" name="rental_id" value="<?= e($rental['id']) ?>"><input type="hidden" name="action" value="confirmer">
              <button class="ts-btn ts-btn--success ts-btn--block" type="submit">Confirmer la location</button>
            </form>
          <?php endif; ?>
          <?php if ($rental['statut'] === 'en_attente' && $rental['date_fin'] < date('Y-m-d')): ?>
            <p class="mb-0 small text-danger">La période est déjà terminée : cette location ne peut plus être confirmée.</p>
          <?php endif; ?>
          <?php if ($rental['statut'] === 'confirmee' && $rental['date_debut'] <= date('Y-m-d') && $rental['date_fin'] >= date('Y-m-d')): ?>
            <form method="post" action="/manager/rentals/action">
              <?= Csrf::field() ?><input type="hidden" name="rental_id" value="<?= e($rental['id']) ?>"><input type="hidden" name="action" value="demarrer">
              <button class="ts-btn ts-btn--success ts-btn--block" type="submit">Démarrer la location</button>
            </form>
          <?php endif; ?>
          <?php if (in_array($rental['statut'], ['confirmee', 'en_cours'], true)): ?>
            <form method="post" action="/manager/rentals/action" class="md-inline-action">
              <?= Csrf::field() ?><input type="hidden" name="rental_id" value="<?= e($rental['id']) ?>"><input type="hidden" name="action" value="prolonger">
              <label class="form-label" for="rental-extend">Prolonger jusqu’au</label>
              <input class="form-control mb-2" id="rental-extend" type="date" name="date_fin" min="<?= e($rental['date_fin']) ?>" required>
              <button class="ts-btn ts-btn--secondary ts-btn--block" type="submit">Prolonger le contrat</button>
            </form>
            <?php if ($rental['date_debut'] <= date('Y-m-d')): ?>
              <form method="post" action="/manager/rentals/action">
                <?= Csrf::field() ?><input type="hidden" name="rental_id" value="<?= e($rental['id']) ?>"><input type="hidden" name="action" value="terminer">
                <button class="ts-btn ts-btn--success ts-btn--block" type="submit">Terminer la location</button>
              </form>
            <?php endif; ?>
          <?php endif; ?>
          <?php if (!in_array($rental['statut'], ['annulee', 'terminee'], true)): ?>
            <form method="post" action="/manager/rentals/action" onsubmit="return confirm('Annuler cette location ?')" class="md-inline-action">
              <?= Csrf::field() ?><input type="hidden" name="rental_id" value="<?= e($rental['id']) ?>"><input type="hidden" name="action" value="annuler">
              <label class="form-label" for="rental-reason">Motif d’annulation <span class="fw-normal text-muted">(facultatif)</span></label>
              <input class="form-control mb-2" id="rental-reason" name="motif" placeholder="Indiquer le motif">
              <button class="ts-btn ts-btn--danger ts-btn--block" type="submit">Annuler la location</button>
            </form>
          <?php else: ?>
            <p class="mb-0 text-muted">Ce contrat est clôturé.</p>
          <?php endif; ?>
        </div>
      </div>
    </section>
  </div>
</main>
</body>
</html>
