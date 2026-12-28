<?php

defined('SP_ROOT') || exit;

$pill = [
    'ok' => ['success', 'check2-circle', 'modules.healthy'],
    'warn' => ['caution', 'exclamation-triangle-fill', 'modules.check'],
    'fail' => ['danger', 'x-octagon-fill', 'modules.problem'],
];
?>
<?php foreach ($modules as ['manifest' => $m, 'enabled' => $on, 'health' => $health, 'settings' => $settings]):
  [$tone, $ico, $label] = $pill[$health->status()];
  ?>
  <div class="sp-panel sp-module tone-accent<?= $on ? '' : ' off' ?>">
    <span class="ico"><i class="bi bi-<?= $e($m->icon) ?>"></i></span>
    <div class="min-w-0">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <h2 class="fs-5 m-0"><?= $t($m->name) ?></h2>
        <span class="sp-badge">v<?= $e($m->version) ?></span>
        <span class="sp-pill tone-<?= $tone ?>"><i class="bi bi-<?= $ico ?>"></i><?= $t($label) ?></span>
      </div>
      <div class="fs-8 text-muted2 mt-1"><?= $t($m->description) ?></div>
      <?php if ($m->plugin !== null): ?>
        <div class="fs-8 text-faint mt-1">
          <?= $t('modules.connection') ?>
          <span class="mono text-muted2"><?= $e(implode(', ', array_map($settings->connectionName(...), array_keys($m->connections)))) ?></span>
          · <?= $t('modules.tables') ?>
          <span class="mono"><?= $e(implode(', ', array_map($settings->table(...), array_keys($m->plugin['tables'])))) ?></span>
        </div>
      <?php endif ?>
      <?php foreach ($health->problems() as $problem): ?>
        <div class="fs-8 text-gold mt-1"><?= $t($problem) ?></div>
      <?php endforeach ?>
    </div>
    <div class="d-flex align-items-center gap-2">
      <?php if ($m->settings !== [] || $m->connections !== []): ?>
        <a class="btn btn-sp btn-sm" href="<?= $e($url('admin.modules.settings', ['id' => $m->id])) ?>">
          <i class="bi bi-sliders me-1"></i><?= $t('admin.settings') ?>
        </a>
      <?php endif ?>
      <form method="post" action="<?= $e($url('admin.modules.toggle', ['id' => $m->id])) ?>">
        <?= $csrf() ?><input type="hidden" name="enabled" value="<?= $on ? '0' : '1' ?>">
        <button class="btn btn-<?= $on ? 'sp' : 'primary' ?> btn-sm"><?= $t($on ? 'modules.disable' : 'modules.enable') ?></button>
      </form>
    </div>
  </div>
<?php endforeach ?>
