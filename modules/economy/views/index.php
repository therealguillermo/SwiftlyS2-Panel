<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/public', ['title' => $t('economy.title'), 'active' => 'economy.index']);
?>
<section class="sp-shell">
  <div class="sp-shell-head">
    <div><span class="sp-eyebrow"><?= $e($wallet) ?></span><h1 class="sp-title"><?= $t('economy.title') ?></h1></div>
    <?php if (count($kinds) > 1): ?>
      <div class="sp-tabs">
        <?php foreach ($kinds as $kind): ?>
          <a class="sp-tab<?= $kind === $wallet ? ' active' : '' ?>" href="<?= $e($url('economy.wallet', ['wallet' => $kind])) ?>">
            <?= $e($kind) ?>
          </a>
        <?php endforeach ?>
      </div>
    <?php endif ?>
  </div>
  <div class="sp-rule"></div>
  <div class="sp-shell-body">
    <?php if ($own !== null): ?>
      <div class="sp-panel mb-3 d-flex align-items-baseline gap-3">
        <span class="sp-stat-label"><?= $t('economy.own') ?></span>
        <span class="sp-stat-value fs-4"><i class="bi bi-coin text-gold fs-5"></i> <?= App\Core\Support\Money::format($own) ?></span>
      </div>
    <?php endif ?>
    <?= $v->partial('economy::table', [
      'rows' => $rows,
      'names' => $names,
      'page' => $page,
      'total' => $total,
      'route' => 'economy.wallet',
      'params' => ['wallet' => $wallet],
      'query' => [],
    ]) ?>
  </div>
</section>
