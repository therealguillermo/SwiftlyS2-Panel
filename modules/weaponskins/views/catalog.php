<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/admin', [
    'title' => (string) $t('weaponskins.catalog.title'),
    'active' => 'weaponskins.catalog',
    'scripts' => ['modules/weaponskins/public/catalog.js'],
    'actions' => '<button type="button" class="btn btn-solid btn-sm" data-ws-all hidden>'
        . '<i class="bi bi-cloud-arrow-down-fill me-1"></i>' . $t('weaponskins.catalog.all') . '</button>',
]);
?>
<p class="text-muted2"><?= $t('weaponskins.catalog.note') ?></p>
<div class="sp-table-wrap">
  <table class="sp-table compact">
    <thead>
      <tr>
        <th><?= $t('weaponskins.catalog.list') ?></th>
        <th class="r"><?= $t('weaponskins.catalog.items') ?></th>
        <th><?= $t('weaponskins.catalog.updated') ?></th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($kinds as $kind => $k): ?>
        <tr>
          <td><?= $t("weaponskins.kind.$kind") ?> <span class="mono fs-8 text-faint"><?= $e($k['file']) ?></span></td>
          <td class="r mono" data-count><?= $fmt->number($k['count']) ?></td>
          <td class="fs-7 text-muted2" data-state>
            <?= $k['at'] === null ? $t('weaponskins.catalog.never') : $t('weaponskins.catalog.ago', ['ago' => $fmt->since($k['at'] * 1000)]) ?>
          </td>
          <td class="r">
            <form method="post" data-ws-list data-busy="<?= $t('weaponskins.catalog.busy') ?>"
              data-done="<?= $t('weaponskins.catalog.updated') ?>" data-failed="<?= $t('weaponskins.catalog.failed') ?>"
              action="<?= $e($url('weaponskins.catalog.update')) ?>">
              <?= $csrf() ?><input type="hidden" name="kind" value="<?= $kind ?>"><button class="btn btn-sp btn-sm">
                <?= $t('weaponskins.catalog.update') ?>
              </button>
            </form>
          </td>
        </tr>
      <?php endforeach ?>
    </tbody>
  </table>
</div>
<div class="fs-8 text-faint mt-2"><?= $t('weaponskins.catalog.source') ?> <span class="mono"><?= $e($source) ?></span></div>
<h2 class="sp-section-title mt-4"><?= $t('weaponskins.items') ?> <small><?= $t('weaponskins.items.note') ?></small></h2>
<?php foreach ($permissions->problems as $problem): ?>
  <div class="sp-callout tone-caution mb-2">
    <i class="bi bi-exclamation-triangle-fill"></i>
    <div><?= $t($problem) ?></div>
  </div>
<?php endforeach ?>
<div class="sp-table-wrap">
  <table class="sp-table compact">
    <tbody>
      <?php foreach ($permissions->needs as $key => $need): ?>
        <tr>
          <td class="mono"><?= $key ?></td>
          <td>
            <?php if ($need === null): ?>
              <span class="sp-pill tone-danger"><?= $t('weaponskins.items.nobody') ?></span>
            <?php elseif ($need === ''): ?>
              <span class="sp-pill tone-success"><?= $t('weaponskins.items.everyone') ?></span>
            <?php else: ?>
              <span class="sp-pill tone-gold"><i class="bi bi-lock-fill"></i><?= $e($need) ?></span>
            <?php endif ?>
          </td>
        </tr>
      <?php endforeach ?>
    </tbody>
  </table>
</div>
