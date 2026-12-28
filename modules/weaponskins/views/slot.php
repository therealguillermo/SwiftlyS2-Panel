<?php

defined('SP_ROOT') || exit;

// one sticker, charm or patch; weaponskins.js opens the picker and fills in the field
$x = $id === 0 ? null : $list[$id] ?? ['name' => (string) $t('weaponskins.unknown', ['id' => $id]), 'image' => '', 'rarity' => 1];
?>
<div class="ws-slot">
  <input type="hidden" name="<?= $e($field) ?>" value="<?= $id ?>">
  <button type="button" class="sp-slot<?= $x === null ? '' : ' filled r-' . $x['rarity'] ?>" data-ws-pick="<?= $kind ?>"
    data-find="<?= $e($url('weaponskins.find', ['kind' => $kind])) ?>" data-title="<?= $t("weaponskins.find.$kind") ?>"
    data-label="<?= $e($label) ?>" data-empty="<?= $t('weaponskins.empty') ?>"
    aria-label="<?= $e($label) ?>: <?= $x === null ? $t('weaponskins.empty') : $e($x['name']) ?>"
    title="<?= $x === null ? $t('weaponskins.empty') : $e($x['name']) ?>"<?= $enabled ? '' : ' disabled' ?>>
    <?php if (($number ?? 0) > 0): ?><span class="n"><?= $number ?></span><?php endif ?>
    <?php if ($x !== null && $x['image'] !== ''): ?>
      <img src="<?= $e($x['image']) ?>" alt="">
    <?php else: ?>
      <i class="bi bi-<?= $x === null ? 'plus-lg' : 'question-lg' ?>"></i>
    <?php endif ?>
  </button>
</div>
