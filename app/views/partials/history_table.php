<div class="card"><div class="table-responsive">
  <table class="table table-striped align-middle mb-0">
    <thead><tr><th>Date</th><th>Acteur</th><th>Action</th><th>Élément</th><th>Détails</th></tr></thead>
    <tbody>
    <?php foreach ($entries as $entry): ?>
      <tr>
        <td><?= e($entry['created_at']) ?></td>
        <td><?= e(trim(($entry['prenom'] ?? '') . ' ' . ($entry['nom'] ?? '')) ?: 'Système') ?></td>
        <td><?= e($entry['action']) ?></td>
        <td><?= e($entry['entite'] . ($entry['entite_id'] ? ' #' . $entry['entite_id'] : '')) ?></td>
        <td><?= e($entry['details'] ?? '') ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$entries): ?><tr><td colspan="5" class="text-center text-muted py-4">Aucune action enregistrée.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div></div>
