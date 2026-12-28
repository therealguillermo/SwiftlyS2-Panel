<?php defined('SP_ROOT') || exit ?>
<span class="sp-pill tone-accent<?= $has->isEquipped ? ' solid' : '' ?>">
  <?= $t($has->isEquipped ? 'shop.equipped' : 'shop.unequipped') ?>
</span>
<?php if ($has->expires > 0): ?>
<span class="sp-pill tone-caution">
  <i class="bi bi-clock"></i>
  <?= $t('shop.left', ['span' => $fmt->span(max(0, $has->expires - time()) * 1000)]) ?>
</span>
<?php elseif ($item !== null && $item->duration > 0): ?>
<span class="sp-pill tone-info"><i class="bi bi-hourglass-split"></i><?= $t('shop.starts') ?></span>
<?php elseif ($item !== null): ?>
<span class="sp-pill tone-gold"><i class="bi bi-infinity"></i><?= $t('shop.forever') ?></span>
<?php endif ?>
