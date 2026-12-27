<?php defined('SP_ROOT') || exit; $v->extend('layouts/public', ['title' => $t('shop.shop'), 'active' => 'shop.index']); $section = null ?>
<section class="sp-shell"><?= $v->partial('shop::head', ['title' => $t('shop.shop'), 'tab' => 'items', 'steamId' => $steamId, 'balance' => $balance, 'owned' => $owned, 'allowsGifts' => $allowsGifts]) ?>
<div class="sp-shell-body"><div class="sp-locker"><aside class="sp-side">
  <a class="sp-side-item<?= $category === '' ? ' active' : '' ?>" href="<?= $e($url('shop.index')) ?>"><i class="bi bi-grid-3x3-gap-fill"></i><?= $t('shop.all') ?><span class="count"><?= array_sum($categories) ?></span></a>
  <?php foreach ($categories as $name => $count): ?><a class="sp-side-item<?= $category === (string) $name ? ' active' : '' ?>" href="<?= $e($url('shop.index', [], ['category' => $name])) ?>"><i class="bi bi-<?= $e($look->category((string) $name)['icon']) ?>"></i><?= $e($name) ?><span class="count"><?= $count ?></span></a><?php endforeach ?>
  <div class="mt-2"><?= $v->partial('shop::wait', ['steamId' => $steamId, 'wait' => $wait]) ?></div>
  <?php if ($rewards !== []): ?><div class="sp-panel fs-8 mt-2"><span class="sp-stat-label d-block mb-1"><?= $t('shop.earn') ?></span><div class="d-flex flex-wrap gap-1"><?php foreach ($rewards as $for => $amount): ?><span class="sp-chip"><?= $t("shop.earn.$for") ?> <b class="text-gold">+<?= $amount ?></b></span><?php endforeach ?></div></div><?php endif ?></aside>
<div class="min-w-0"><?php foreach ($items as $item): $here = [$item->category, $item->subcategory];
  if ($here !== $section): ?><?= $section === null ? '' : '</div>' ?><h2 class="sp-section-title<?= $section === null ? '' : ' mt-4' ?>"><?= $e($item->category) ?><?php if ($item->subcategory !== ''): ?> <small><?= $e($item->subcategory) ?></small><?php endif ?></h2><div class="sp-grid shop-grid"><?php $section = $here; endif ?>
  <?= $v->partial('shop::tile', ['item' => $item, 'look' => $look, 'has' => $owned[$item->id] ?? null]) ?>
<?php endforeach ?><?= $section === null ? '' : '</div>' ?><?php if ($items === []): ?><div class="sp-empty"><i class="bi bi-cart"></i><?= $t('shop.empty') ?></div><?php endif ?></div></div></div></section>
