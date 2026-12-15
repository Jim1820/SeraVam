<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Vente #<?= e($sale['id']) ?></title><link rel="stylesheet" href="/css/bootstrap.min.css"><link rel="stylesheet" href="/css/madadrive.css"></head>
<body class="bg-light ts-app-body">
<?php include __DIR__ . '/../partials/role_nav.php'; ?>
<main class="container py-4 ts-app-main">
  <a class="md-back-link" href="/manager/sales">← Retour aux ventes</a>
  <header class="ts-pagehead">
    <div><small>Traitement d’une vente · Commercial</small><h1>Dossier vente #<?= e($sale['id']) ?></h1><p>Vérifiez les informations et confirmez ou annulez la transaction.</p></div>
    <?php $saleStatus = ['en_attente' => ['En attente', 'ts-chip--orange'], 'confirmee' => ['Confirmée', 'ts-chip--green'], 'annulee' => ['Annulée', '']][$sale['statut']] ?? [$sale['statut'], '']; ?>
    <div class="ts-actions"><span class="ts-chip <?= e($saleStatus[1]) ?>"><i></i><?= e($saleStatus[0]) ?></span></div>
  </header>
  <?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div><?php endif; ?>

  <div class="row g-4">
    <section class="col-lg-7">
      <div class="card">
        <div class="card-header">Résumé de la transaction</div>
        <div class="card-body">
          <?php $saleTotal = max(0, (float)$sale['prix_vente'] - (float)$sale['montant_remise']); ?>
          <?php $remaining = max(0, $saleTotal - (float)$sale['montant_paye']); ?>
          <dl class="md-detail-grid mb-0">
            <div><dt>Véhicule</dt><dd><?= e($sale['modele']) ?></dd></div>
            <div><dt>Immatriculation</dt><dd><?= e($sale['matricule']) ?></dd></div>
            <div><dt>Créée le</dt><dd><?= e($sale['date_vente']) ?></dd></div>
            <div><dt>Vendeur</dt><dd><?= e($sale['employe'] ?? '—') ?></dd></div>
            <div><dt>Remise appliquée</dt><dd><?= e(number_format((float)$sale['montant_remise'], 0, ',', ' ')) ?> Ar</dd></div>
            <div class="md-detail-total"><dt>Montant net</dt><dd><?= e(number_format($saleTotal, 0, ',', ' ')) ?> Ar</dd></div>
            <div><dt>Déjà payé</dt><dd><?= e(number_format((float)$sale['montant_paye'], 0, ',', ' ')) ?> Ar</dd></div>
            <div><dt>Reste à payer</dt><dd><?= e(number_format($remaining, 0, ',', ' ')) ?> Ar</dd></div>
          </dl>
        </div>
      </div>
      <div class="md-info-panel mt-4">
        <span class="md-info-kicker">Traitement</span>
        <p class="mb-0 mt-2 text-muted">La vente ne peut être confirmée qu’après le règlement intégral. Une vente avec paiement reçu doit être remboursée avant annulation.</p>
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
        <div class="card-header">Modifier les données</div>
        <div class="card-body">
          <?php if ($sale['statut'] !== 'annulee'): ?>
            <form method="post" action="/manager/sales/update" class="d-grid gap-3">
              <?= Csrf::field() ?>
              <input type="hidden" name="sale_id" value="<?= e($sale['id']) ?>">
              <div><label class="form-label" for="client-id">Client</label>
                <select class="form-select" id="client-id" name="client_id" required>
                  <?php foreach ($clients as $client): ?>
                    <option value="<?= e($client['id']) ?>" <?= (int)$client['id'] === (int)$sale['id_client'] ? 'selected' : '' ?>><?= e(trim($client['prenom'] . ' ' . $client['nom'])) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div><label class="form-label" for="sale-price">Prix de vente (Ar)</label><input class="form-control" id="sale-price" name="prix_vente" type="number" min="0" step="1" value="<?= e($sale['prix_vente']) ?>" required></div>
              <button class="ts-btn ts-btn--secondary" type="submit">Enregistrer les modifications</button>
            </form>
          <?php else: ?>
            <p class="mb-0 text-muted">Une vente annulée ne peut plus être modifiée.</p>
          <?php endif; ?>
        </div>
      </div>

      <div class="mt-4 d-grid gap-4">
        <?php if ($sale['statut'] === 'en_attente' && $remaining > 0): ?>
          <div class="card">
            <div class="card-header">Paiement avant confirmation</div>
            <div class="card-body">
              <p class="text-muted">Enregistrez le règlement reçu. Le montant restant à régler est de <strong><?= e(number_format($remaining, 0, ',', ' ')) ?> Ar</strong>.</p>
              <form method="post" action="/manager/sales/payment" class="d-grid gap-3">
                <?= Csrf::field() ?>
                <input type="hidden" name="sale_id" value="<?= e($sale['id']) ?>">
                <div>
                  <label class="form-label" for="sale-payment-amount">Montant reçu (Ar)</label>
                  <input class="form-control" id="sale-payment-amount" name="montant" type="number" min="1" max="<?= e($remaining) ?>" step="1" value="<?= e($remaining) ?>" required>
                </div>
                <div>
                  <label class="form-label" for="sale-payment-method">Moyen de paiement</label>
                  <select class="form-select" id="sale-payment-method" name="moyen" required>
                    <option value="especes">Espèces</option>
                    <option value="virement">Virement</option>
                    <option value="mobile_money">Mobile money</option>
                    <option value="carte">Carte (saisie manuelle uniquement)</option>
                    <option value="autre">Autre</option>
                  </select>
                </div>
                <div>
                  <label class="form-label" for="sale-payment-reference">Référence <span class="text-muted fw-normal">(facultatif)</span></label>
                  <input class="form-control" id="sale-payment-reference" name="reference">
                </div>
                <div>
                  <label class="form-label" for="sale-payment-note">Note <span class="text-muted fw-normal">(facultatif)</span></label>
                  <input class="form-control" id="sale-payment-note" name="note">
                </div>
                <button class="ts-btn ts-btn--success ts-btn--block" type="submit">Enregistrer le paiement reçu</button>
              </form>
            </div>
          </div>
        <?php endif; ?>

        <div class="card">
          <div class="card-header">Historique des paiements</div>
          <div class="table-responsive">
            <table class="table table-sm table-striped align-middle mb-0">
              <thead><tr><th>Date</th><th>Montant</th><th>Moyen</th><th>État</th><th>Référence</th></tr></thead>
              <tbody>
              <?php foreach ($payments as $payment): ?>
                <tr>
                  <td><?= e($payment['date_paiement']) ?></td>
                  <td><?= e(number_format((float)$payment['montant'], 0, ',', ' ')) ?> Ar</td>
                  <td><?= e($payment['moyen']) ?></td>
                  <td><?= e($payment['statut']) ?></td>
                  <td><?= e($payment['reference'] ?? '—') ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$payments): ?><tr><td colspan="5" class="text-center text-muted py-3">Aucun paiement enregistré.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="card">
        <div class="card-header">Décision du gestionnaire</div>
        <div class="card-body d-grid gap-2">
          <?php if ($sale['statut'] === 'en_attente'): ?>
            <?php if ($remaining <= 0): ?>
              <form method="post" action="/manager/sales/action">
                <?= Csrf::field() ?><input type="hidden" name="sale_id" value="<?= e($sale['id']) ?>"><input type="hidden" name="action" value="confirmer">
                <button class="ts-btn ts-btn--success ts-btn--block" type="submit">Confirmer la vente</button>
              </form>
            <?php else: ?>
              <p class="mb-0 text-muted">La confirmation sera disponible après le paiement intégral.</p>
            <?php endif; ?>
          <?php endif; ?>
          <?php if ($sale['statut'] !== 'annulee'): ?>
            <form method="post" action="/manager/sales/action" onsubmit="return confirm('Annuler cette vente ?')">
              <?= Csrf::field() ?><input type="hidden" name="sale_id" value="<?= e($sale['id']) ?>"><input type="hidden" name="action" value="annuler">
              <label class="form-label" for="sale-reason">Motif d’annulation <span class="fw-normal text-muted">(facultatif)</span></label>
              <input class="form-control mb-2" id="sale-reason" name="motif" placeholder="Indiquer le motif">
              <button class="ts-btn ts-btn--danger ts-btn--block" type="submit">Annuler la vente</button>
            </form>
          <?php else: ?>
            <p class="mb-0 text-muted">Ce dossier est clôturé.</p>
          <?php endif; ?>
        </div>
      </div>
      </div>
    </section>
  </div>
</main>
</body>
</html>
