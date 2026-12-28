<?php

defined('SP_ROOT') || exit;

$has ??= null;
$tone = $look->category($item->category)['tone'];
?>
<a class="sp-tile rarity tone-<?= $tone ?>" href="<?= $e($url('shop.item', [], ['id' => $item->id])) ?>">
  <?php if ($has !== null): ?>
    <span class="sp-corner">
      <span class="sp-pill tone-accent<?= $has->isEquipped ? ' solid' : '' ?>"><?= $t($has->isEquipped ? 'shop.equipped' : 'shop.owned') ?></span>
    </span>
  <?php endif ?>
  <?php if ($item->team !== 'Any'): ?>
    <span class="sp-corner-l">
      <span class="sp-badge tone-<?= strtolower($item->team) ?>"><?= $t('shop.team', ['team' => $item->team]) ?></span>
    </span>
  <?php elseif (!$item->isForWeb()): ?>
    <span class="sp-corner-l"><span class="sp-badge tone-muted"><?= $t('shop.ingame') ?></span></span>
  <?php endif ?>
  <div class="sp-tile-thumb"><?= $v->partial('shop::art', ['item' => $item, 'look' => $look]) ?></div>
  <div class="sp-tile-type"><?= $t("shop.type.$item->type") ?></div>
  <div class="sp-tile-name"><?= $e($item->name) ?></div>
  <div class="sp-tile-value"><i class="bi bi-coin"></i> <?= $fmt->number($item->price) ?></div>
</a>
