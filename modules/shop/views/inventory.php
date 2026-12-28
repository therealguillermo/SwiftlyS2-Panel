<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/public', ['title' => $t('shop.inventory'), 'active' => 'shop.index']);
?>
<section class="sp-shell">
  <?= $v->partial('shop::head', [
    'title' => $t('shop.inventory'),
    'tab' => 'inventory',
    'steamId' => $steamId,
    'balance' => $balance,
    'owned' => $owned,
    'allowsGifts' => $allowsGifts,
  ]) ?>
  <div class="sp-shell-body">
    <div class="mb-3"><?= $v->partial('shop::wait', ['steamId' => $steamId, 'wait' => $wait]) ?></div>
    <?= $v->partial('shop::owned', ['owned' => $owned, 'items' => $items, 'look' => $look, 'none' => 'shop.nothing']) ?>
  </div>
</section>
