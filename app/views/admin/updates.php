<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/admin', ['title' => $t('admin.updates'), 'active' => 'admin.updates']);
?>
<div class="sp-panel mb-3 d-flex flex-wrap gap-3 align-items-center">
  <div class="flex-grow-1">
    <div><?= $t('update.installed', ['version' => SP_VERSION]) ?></div>
    <div class="fs-8 text-faint">
      <?php if ($repository === null): ?>
        <?= $t('update.norepository') ?>
      <?php else: ?>
        <?= $t('update.from', ['repository' => $repository]) ?> ·
        <?= $checkedAt === null ? $t('update.unchecked') : $t('update.checked', ['ago' => $fmt->since($checkedAt * 1000)]) ?>
      <?php endif ?>
    </div>
  </div>
  <?php if ($repository !== null): ?>
    <form method="post" action="<?= $e($url('admin.updates.check')) ?>">
      <?= $csrf() ?><button class="btn btn-sp"><i class="bi bi-arrow-repeat me-1"></i><?= $t('update.check') ?></button>
    </form>
  <?php endif ?>
</div>
<?php if ($newer !== null): ?>
  <div class="sp-callout tone-gold mb-3">
    <i class="bi bi-cloud-arrow-down-fill"></i>
    <div>
      <strong><?= $t('update.available', ['version' => $newer->version]) ?></strong>
      <a href="<?= $e($newer->page) ?>" target="_blank" rel="noopener"><?= $t('update.notes') ?></a>
    </div>
  </div>
  <div class="sp-panel">
    <p><?= $t('update.what') ?></p>
    <p class="text-gold"><?= $t('update.backup') ?></p>
    <?php if ($obstacle === null): ?>
      <form method="post" class="text-end" action="<?= $e($url('admin.updates.apply')) ?>"
        data-confirm="<?= $t('update.confirm', ['version' => $newer->version]) ?>">
        <?= $csrf() ?><input type="hidden" name="version" value="<?= $e($newer->version) ?>"><button class="btn btn-solid">
          <?= $t('update.install', ['version' => $newer->version]) ?>
        </button>
      </form>
    <?php else: ?>
      <div class="sp-callout">
        <i class="bi bi-info-circle-fill"></i>
        <div><?= $t($obstacle) ?> <?= $t('update.sftp') ?></div>
      </div>
    <?php endif ?>
  </div>
<?php elseif ($repository !== null && $checkedAt !== null): ?>
  <div class="sp-empty"><i class="bi bi-check-circle"></i><?= $t('update.current') ?></div>
<?php endif ?>
