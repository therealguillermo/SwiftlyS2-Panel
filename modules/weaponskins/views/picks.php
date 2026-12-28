<?php

defined('SP_ROOT') || exit;

$v->extend('weaponskins::locker', $locker);
$tints = [];
foreach ($list as $x) {
    $tints += $x['tints'] ?? [];
}
ksort($tints);
$tint = isset($tints[$tint]) ? $tint : (int) array_key_first($tints);
?>
<?php if ($list === []): ?>
  <div class="sp-empty"><i class="bi bi-inbox"></i><?= $t('weaponskins.none.list') ?></div>
<?php else: ?>
  <?php if ($section === 'agents' && $patchCatalog !== []): ?>
    <form method="post" class="sp-panel mb-3" action="<?= $e($url('weaponskins.patches')) ?>">
      <?= $csrf() ?><input type="hidden" name="team" value="<?= $e($team) ?>">
      <div class="d-flex flex-wrap align-items-center gap-3">
        <span class="form-label mb-0">
          <?= $t('weaponskins.patches') ?><?= $v->partial('weaponskins::need', ['may' => $mayPatch, 'need' => $patchNeed]) ?>
        </span>
        <div class="ws-slots">
          <?php for ($i = 0; $i < 5; $i++): ?>
            <?= $v->partial('weaponskins::slot', [
              'kind' => 'patches',
              'field' => 'patch[]',
              'id' => $patches[$i] ?? 0,
              'list' => $patchCatalog,
              'label' => $t('weaponskins.patch.slot', ['slot' => $i + 1]),
              'number' => $i + 1,
              'enabled' => $mayPatch,
            ]) ?>
          <?php endfor ?>
        </div>
        <?php if ($mayPatch): ?>
          <button class="btn btn-primary btn-sm ms-auto"><?= $t('weaponskins.patches.save') ?></button>
        <?php endif ?>
      </div>
    </form>
  <?php endif ?>
  <?php if ($section === 'graffiti'): ?>
    <div class="sp-callout mb-3">
      <i class="bi bi-brush-fill"></i>
      <div><?= $t('weaponskins.graffiti.note') ?></div>
    </div>
  <?php endif ?>
  <form method="post" action="<?= $e($url('weaponskins.pick', ['section' => $section])) ?>">
    <?= $csrf() ?><?php if ($section === 'agents'): ?><input type="hidden" name="team" value="<?= $e($team) ?>"><?php endif ?>
    <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
      <?php if ($tints !== []): ?>
        <fieldset class="ws-tints">
          <legend class="fs-8 text-faint"><?= $t('weaponskins.tint') ?></legend>
          <?php foreach ($tints as $id => $x): ?>
            <label title="<?= $e($x['name']) ?>">
              <input type="radio" name="tint" value="<?= $id ?>" aria-label="<?= $e($x['name']) ?>"<?= $id === $tint ? ' checked' : '' ?>><span data-hue="<?= $e($x['hex']) ?>"></span>
            </label>
          <?php endforeach ?>
        </fieldset>
      <?php endif ?>
      <div class="sp-search ms-auto">
        <i class="bi bi-search"></i>
        <input class="form-control form-control-sm" data-ws-filter placeholder="<?= $t('weaponskins.filter') ?>"
          aria-label="<?= $t('weaponskins.filter') ?>">
      </div>
    </div>
    <div class="sp-grid">
      <button class="sp-tile rarity<?= $chosen === null ? ' chosen' : '' ?>" name="id" value="0"<?= $chosen === null ? ' disabled' : '' ?>>
        <?= $v->partial('weaponskins::tile', [
          'chosen' => $chosen === null,
          'image' => '',
          'icon' => 'slash-circle',
          'type' => $t('weaponskins.default'),
          'name' => $t('weaponskins.default.item'),
        ]) ?>
      </button>
      <?php foreach ($list as $id => $x): ?>
        <button class="sp-tile rarity r-<?= $x['rarity'] ?><?= $id === $chosen ? ' chosen' : '' ?>" name="id"
          value="<?= $id ?>" data-name="<?= $e(mb_strtolower($x['name'])) ?>">
          <?= $v->partial('weaponskins::tile', [
            'chosen' => $id === $chosen,
            'image' => $x['tints'][$tint]['image'] ?? $x['image'],
            'name' => $x['name'],
          ]) ?>
        </button>
      <?php endforeach ?>
    </div>
  </form>
<?php endif ?>
<?php if ($section === 'agents') { echo $v->partial('weaponskins::picker'); } ?>
