<?php

defined('SP_ROOT') || exit;

$versions = new App\Core\View\Raw(
    '<span class="sp-pill lg tone-muted">' . $t('dashboard.version', ['version' => SP_VERSION]) . '</span>'
    . '<span class="sp-pill lg tone-muted">PHP ' . PHP_VERSION . '</span>',
);
$v->extend('layouts/admin', [
    'title' => $t('admin.dashboard'),
    'active' => 'admin',
    'actions' => $checks === [] ? null : $versions,
]);

$icon = ['ok' => 'check-circle-fill text-success2', 'warn' => 'exclamation-triangle-fill text-gold', 'fail' => 'x-octagon-fill text-danger2'];
?>
<?= $v->partial('partials/figures', ['figures' => $figures, 'class' => 'mb-4']) ?>
<?php if ($modules !== []): ?>
  <section class="mb-4">
    <h2 class="sp-section-title"><?= $t('admin.modules') ?> <small><?= $t('dashboard.modules.note') ?></small></h2>
    <div class="d-flex flex-column gap-2"><?= $v->partial('partials/modules', ['modules' => $modules]) ?></div>
  </section>
<?php endif ?>
<div class="row g-4">
  <?php foreach ($panels as [$panel, $span]): ?>
    <div class="col-12<?= $span < 12 ? " col-xl-$span" : '' ?>"><?= $chrome->render($panel) ?></div>
  <?php endforeach ?>
  <?php if ($checks !== []): ?>
    <div class="col-lg-6">
      <h2 class="sp-section-title"><?= $t('dashboard.checks') ?></h2>
      <div class="sp-panel">
        <?php foreach ($checks as $check): ?>
          <div class="sp-check">
            <i class="bi bi-<?= $icon[$check['level']] ?>"></i>
            <div>
              <div><?= $e($check['title']) ?></div>
              <?php if ($check['detail'] !== ''): ?>
                <div class="fs-8 text-faint"><?= $e($check['detail']) ?></div>
              <?php endif ?>
            </div>
          </div>
        <?php endforeach ?>
      </div>
    </div>
    <div class="col-lg-6">
      <h2 class="sp-section-title"><?= $t('dashboard.connections') ?> <small>config/config.php</small></h2>
      <div class="sp-rows">
        <?php foreach ($connections as $row): ?>
          <div class="sp-row">
            <span class="sp-dot tone-<?= $row['version'] === null ? 'danger' : 'success' ?>"></span>
            <span class="mono"><?= $e($row['name']) ?></span>
            <span class="fs-8 text-faint"><?= $row['version'] === null ? $t('dashboard.down') : $e($row['version']) ?></span>
            <?php if ($row['version'] !== null): ?><span class="ms-auto mono fs-8 text-success2"><?= $row['ms'] ?> ms</span><?php endif ?>
          </div>
        <?php endforeach ?>
      </div>
      <div class="fs-8 text-faint mt-2"><?= $t('dashboard.connections.note') ?></div>
    </div>
  <?php elseif ($panels === [] && $figures === [] && $latest === []): ?>
    <div class="col-12">
      <div class="sp-empty"><i class="bi bi-speedometer2"></i><?= $t('dashboard.empty') ?></div>
    </div>
  <?php endif ?>
</div>
<?php if ($latest !== []): ?>
  <section class="mt-4">
    <h2 class="sp-section-title">
      <?= $t('dashboard.recent') ?>
      <small><a href="<?= $e($url('admin.audit')) ?>"><?= $t('dashboard.all') ?></a></small>
    </h2>
    <?= $v->partial('partials/audit', ['rows' => $latest]) ?>
  </section>
<?php endif ?>
