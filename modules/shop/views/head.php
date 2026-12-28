<?php

defined('SP_ROOT') || exit;

$tabs = [
    'items' => ['shop.index', 'cart-fill', 'shop.buy'],
    'inventory' => ['shop.inventory', 'bag-check-fill', 'shop.inventory'],
    'credits' => ['shop.credits', 'clock-history', 'shop.historytab'],
];
?>
<div class="sp-shell-head">
  <div><span class="sp-eyebrow">ShopCore</span><h1 class="sp-title"><?= $e($title) ?></h1></div>
  <?php if ($steamId !== null): ?>
    <div class="d-flex flex-wrap gap-3 align-items-center">
      <div class="sp-kpi tone-gold py-1">
        <i class="bi bi-coin"></i>
        <div class="sp-stat">
          <span class="sp-stat-value fs-4"><?= $balance ?></span>
          <span class="sp-stat-label"><?= $t('shop.credits') ?></span>
        </div>
      </div>
      <?php if ($allowsGifts): ?>
        <a class="btn btn-sp btn-sm" href="<?= $e($url('shop.credits')) ?>#gift">
          <i class="bi bi-gift-fill me-1"></i><?= $t('shop.gift') ?>
        </a>
      <?php endif ?>
      <div class="sp-tabs">
        <?php foreach ($tabs as $id => [$to, $icon, $label]): ?>
          <a class="sp-tab<?= $tab === $id ? ' active' : '' ?>"<?= $tab === $id ? ' aria-current="page"' : '' ?> href="<?= $e($url($to)) ?>">
            <i class="bi bi-<?= $icon ?> me-1"></i>
            <?= $t($label) ?>
            <?php if ($id === 'inventory' && $owned !== []): ?> <span class="count"><?= count($owned) ?></span><?php endif ?>
          </a>
        <?php endforeach ?>
      </div>
    </div>
  <?php endif ?>
</div>
<div class="sp-rule"></div>
