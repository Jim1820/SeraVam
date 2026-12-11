<div class="card"><div class="table-responsive">
  <?php
    $canViewHistoryDetails = in_array($user['role'] ?? '', ['admin', 'gestionnaire'], true);
    $historyDetailsPath = ($user['role'] ?? '') === 'admin' ? '/admin/history/' : '/manager/history/';
  ?>
  <table class="table table-striped align-middle mb-0">
    <thead><tr><th>Date</th><th>Acteur</th><th>Action</th><th>Élément</th><th>Détails</th></tr></thead>
    <tbody>
    <?php foreach ($entries as $entry): ?>
      <tr>
        <td><?= e($entry['created_at']) ?></td>
        <td><?= e(trim(($entry['prenom'] ?? '') . ' ' . ($entry['nom'] ?? '')) ?: 'Système') ?></td>
        <td><?= e($entry['action']) ?></td>
        <td><?= e($entry['entite'] . ($entry['entite_id'] ? ' #' . $entry['entite_id'] : '')) ?></td>
        <td>
          <?php if ($canViewHistoryDetails): ?>
            <button type="button" class="ts-btn ts-btn--secondary ts-btn--sm"
                    data-history-detail data-detail-url="<?= e($historyDetailsPath . $entry['id']) ?>">
              Voir
            </button>
          <?php else: ?>
            <?= e($entry['details'] ?? '') ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$entries): ?><tr><td colspan="5" class="text-center text-muted py-4">Aucune action enregistrée.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div></div>

<?php if ($canViewHistoryDetails): ?>
<dialog id="history-details-modal" class="ts-modal ts-modal--wide" aria-labelledby="history-details-title">
  <div class="ts-modal__head d-flex align-items-center justify-content-between">
    <h3 id="history-details-title" class="mb-0">Détails de l’historique</h3>
    <button type="button" class="ts-btn ts-btn--ghost ts-btn--sm" data-history-close aria-label="Fermer">×</button>
  </div>
  <div class="ts-modal__body" id="history-details-content" aria-live="polite">
    <p class="mb-0">Sélectionnez une entrée pour afficher ses détails.</p>
  </div>
  <div class="ts-modal__foot">
    <button type="button" class="ts-btn ts-btn--secondary" data-history-close>Fermer</button>
  </div>
</dialog>
<script>
(() => {
  const modal = document.getElementById('history-details-modal');
  const content = document.getElementById('history-details-content');
  const labels = {
    created_at: 'Date de l’événement',
    actor: 'Acteur',
    action: 'Action',
    entite: 'Élément',
    entite_id: 'Identifiant',
    id: 'Référence',
    date: 'Date de vente',
    status: 'Statut',
    client: 'Client',
    seller: 'Vendeur',
    price: 'Prix',
    discount: 'Remise',
    brand: 'Marque',
    model: 'Modèle',
    registration: 'Immatriculation',
    details: 'Informations',
    archived: 'Archivé'
  };

  function displayValue(key, value) {
    if (value === null || value === '') return '—';
    if (typeof value === 'boolean') return value ? 'Oui' : 'Non';
    if (typeof value === 'object') return JSON.stringify(value);
    if ((key === 'price' || key === 'discount') && typeof value === 'number') {
      return new Intl.NumberFormat('fr-FR').format(value) + ' Ar';
    }
    return String(value);
  }

  function addSection(title, values, fieldLabels = {}) {
    if (!values || typeof values !== 'object' || Object.keys(values).length === 0) return;
    const section = document.createElement('section');
    section.className = 'border rounded-3 p-3 mb-3';
    const heading = document.createElement('h4');
    heading.className = 'h6 text-dark fw-bold mb-3';
    heading.textContent = title;
    const list = document.createElement('dl');
    list.className = 'row mb-0';

    Object.entries(values).forEach(([key, value]) => {
      const term = document.createElement('dt');
      term.className = 'col-sm-4';
      term.textContent = fieldLabels[key] || labels[key] || key.replace(/_/g, ' ');
      const description = document.createElement('dd');
      description.className = 'col-sm-8';
      description.textContent = displayValue(key, value);
      list.append(term, description);
    });

    section.append(heading, list);
    content.append(section);
  }

  function showMessage(message, isError) {
    content.replaceChildren();
    const paragraph = document.createElement('p');
    paragraph.className = isError ? 'mb-0 text-danger' : 'mb-0';
    if (isError) paragraph.setAttribute('role', 'alert');
    paragraph.textContent = message;
    content.append(paragraph);
  }

  document.addEventListener('click', async (event) => {
    const target = event.target;
    const closeButton = target instanceof Element ? target.closest('[data-history-close]') : null;
    if (closeButton) {
      modal.close();
      return;
    }

    const button = target instanceof Element ? target.closest('[data-history-detail]') : null;
    if (!button) return;

    modal.showModal();
    showMessage('Chargement des détails…', false);
    try {
      const response = await fetch(button.dataset.detailUrl, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin'
      });
      if (!response.ok) throw new Error('HTTP ' + response.status);
      const data = await response.json();
      content.replaceChildren();
      addSection('Événement', data.entry);
      addSection('Détails enregistrés', data.details);
      addSection('Vente', data.sale, { price: 'Prix de vente' });
      addSection('Véhicule', data.vehicle, { price: 'Prix affiché' });
      if (!content.childElementCount) showMessage('Aucun détail complémentaire disponible.', false);
    } catch (error) {
      showMessage('Impossible de charger les détails. ' + error.message, true);
    }
  });
})();
</script>
<?php endif; ?>
