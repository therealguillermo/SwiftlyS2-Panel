<?php

defined('SP_ROOT') || exit;

$v->extend('weaponskins::locker', $locker);
$now = $isWorn ? $skin?->paint : null;
$isDefault = $section === 'weapons' ? $skin === null : !$isWorn;
?>
<div class="d-flex flex-wrap gap-2 align-items-center mb-3">
  <a class="btn btn-sp btn-sm"
    href="<?= $e($url('weaponskins.section', ['section' => $section], ['team' => $team] + ($section === 'weapons' ? ['category' => $item['category']] : []))) ?>">
    <i class="bi bi-chevron-left"></i> <?= $t("weaponskins.section.$section") ?>
  </a>
  <h2 class="sp-display fs-5 m-0"><?= $e($item['name']) ?></h2>
  <div class="sp-search ms-auto">
    <i class="bi bi-search"></i>
    <input class="form-control form-control-sm" data-ws-filter placeholder="<?= $t('weaponskins.filter') ?>"
      aria-label="<?= $t('weaponskins.filter') ?>">
  </div>
</div>
<div class="sp-grid">
  <form method="post" class="ws-tile-form" action="<?= $e($url('weaponskins.remove', ['def' => $item['id']])) ?>">
    <?= $csrf() ?>
    <input type="hidden" name="team" value="<?= $e($team) ?>">
    <button class="sp-tile rarity<?= $isDefault ? ' chosen' : '' ?>"<?= $isDefault ? ' disabled' : '' ?>>
      <?= $v->partial('weaponskins::tile', [
        'chosen' => $isDefault,
        'image' => $section === 'gloves' ? '' : $item['image'],
        'icon' => 'slash-circle',
        'type' => $t('weaponskins.default'),
        'name' => $t('weaponskins.default.item'),
      ]) ?>
    </button>
  </form>
  <?php foreach ($finishes as $paint => $f): $name = $f['name'] . ($f['phase'] === '' ? '' : " · $f[phase]") ?>
    <a class="sp-tile rarity r-<?= $f['rarity'] ?><?= $now === $paint ? ' chosen' : '' ?>"
      data-name="<?= $e(mb_strtolower($name)) ?>"
      href="<?= $e($url('weaponskins.inspect', ['def' => $item['id'], 'paint' => $paint], ['team' => $team])) ?>">
      <?= $v->partial('weaponskins::tile', [
        'chosen' => $now === $paint,
        'image' => $f['image'],
        'name' => $name,
        'value' => $paint === 0 ? '' : "#$paint",
      ]) ?>
    </a>
  <?php endforeach ?>
</div>
