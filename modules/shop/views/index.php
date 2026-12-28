<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/public', ['title' => $t('shop.shop'), 'active' => 'shop.index']);

$sections = [];
foreach ($items as $item) {
    $sections["$item->category\n$item->subcategory"][] = $item;
}
?>
<section class="sp-shell">
  <?= $v->partial('shop::head', [
    'title' => $t('shop.shop'),
    'tab' => 'items',
    'steamId' => $steamId,
    'balance' => $balance,
    'owned' => $owned,
    'allowsGifts' => $allowsGifts,
  ]) ?>
  <div class="sp-shell-body">
    <div class="sp-locker">
      <aside class="shop-aside">
        <nav class="sp-side" aria-label="<?= $t('shop.category') ?>">
          <a class="sp-side-item<?= $category === '' ? ' active' : '' ?>" href="<?= $e($url('shop.index')) ?>">
            <i class="bi bi-grid-3x3-gap-fill"></i>
            <?= $t('shop.all') ?>
            <span class="count"><?= array_sum($categories) ?></span>
          </a>
          <?php foreach ($categories as $name => $count): ?>
            <a class="sp-side-item<?= $category === (string) $name ? ' active' : '' ?>"
              href="<?= $e($url('shop.index', [], ['category' => $name])) ?>">
              <i class="bi bi-<?= $e($look->category((string) $name)['icon']) ?>"></i>
              <?= $e($name) ?>
              <span class="count"><?= $count ?></span>
            </a>
          <?php endforeach ?>
        </nav>
        <div class="mt-2"><?= $v->partial('shop::wait', ['steamId' => $steamId, 'wait' => $wait]) ?></div>
        <?php if ($rewards !== []): ?>
          <div class="sp-panel fs-8 mt-2">
            <span class="sp-stat-label d-block mb-1"><?= $t('shop.earn') ?></span>
            <div class="d-flex flex-wrap gap-1">
              <?php foreach ($rewards as $for => $amount): ?>
                <span class="sp-chip"><?= $t("shop.earn.$for") ?> <b class="text-gold">+<?= $amount ?></b></span>
              <?php endforeach ?>
            </div>
          </div>
        <?php endif ?>
      </aside>
      <div class="min-w-0">
        <?php foreach (array_values($sections) as $i => $section): ?>
          <h2 class="sp-section-title<?= $i === 0 ? '' : ' mt-4' ?>">
            <?= $e($section[0]->category) ?>
            <?php if ($section[0]->subcategory !== ''): ?><small><?= $e($section[0]->subcategory) ?></small><?php endif ?>
          </h2>
          <div class="sp-grid shop-grid">
            <?php foreach ($section as $item): ?>
              <?= $v->partial('shop::tile', ['item' => $item, 'look' => $look, 'has' => $owned[$item->id] ?? null]) ?>
            <?php endforeach ?>
          </div>
        <?php endforeach ?>
        <?php if ($items === []): ?>
          <div class="sp-empty"><i class="bi bi-cart"></i><?= $t('shop.empty') ?></div>
        <?php endif ?>
      </div>
    </div>
  </div>
</section>
