<?php

defined('SP_ROOT') || exit;

$v->extend('install/base', ['title' => $t('install.done')]);
$icon = ['ok' => 'check-circle-fill text-success2', 'warn' => 'exclamation-triangle-fill text-gold', 'fail' => 'x-octagon-fill text-danger2'];
?>
<p><?= $t('install.done.note') ?></p>
<?php if ($modules !== []): ?>
  <h2 class="sp-section-title"><?= $t('install.modules') ?></h2>
  <p class="fs-7 text-muted2"><?= $t('install.modules.note') ?></p>
  <div class="sp-panel mb-4">
    <?php foreach ($modules as $m): ?>
      <div class="d-flex gap-2 py-1 fs-7">
        <i class="bi bi-<?= $icon[$m['status']] ?>"></i>
        <div class="min-w-0">
          <?= $e($m['name']) ?>
          <?php foreach ($m['problems'] as $problem): ?>
            <div class="fs-8 text-muted2"><?= $e($problem) ?></div>
          <?php endforeach ?>
        </div>
      </div>
    <?php endforeach ?>
  </div>
<?php endif ?>
<a class="btn btn-solid" href="<?= $e("$base/") ?>"><?= $t('install.open') ?></a>
