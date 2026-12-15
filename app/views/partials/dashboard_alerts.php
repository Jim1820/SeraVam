<?php if (!empty($alerts)): ?>
  <section class="mb-4" aria-labelledby="dashboard-alerts-title">
    <h2 id="dashboard-alerts-title" class="h5 mb-3">Alertes de gestion</h2>
    <div class="row g-3">
      <?php foreach ($alerts as $alert): ?>
        <div class="col-md-6">
          <article class="card h-100 border-<?= e($alert['level'] === 'danger' ? 'danger' : 'warning') ?>">
            <div class="card-body">
              <h3 class="h6"><?= e($alert['title']) ?></h3>
              <p class="text-muted mb-3"><?= e($alert['message']) ?></p>
              <a class="btn btn-sm btn-outline-<?= e($alert['level'] === 'danger' ? 'danger' : 'warning') ?>" href="<?= e($alert['link']) ?>">
                <?= e($alert['link_label']) ?>
              </a>
            </div>
          </article>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>
