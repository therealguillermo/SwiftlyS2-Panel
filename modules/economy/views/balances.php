<?php defined('SP_ROOT') || exit ?>
<h2 class="sp-section-title"><?= $t('economy.balances') ?></h2>
<div class="sp-stat-grid">
  <?php foreach ($balances as $wallet => $held): ?>
    <div class="sp-panel">
      <div class="sp-stat">
        <span class="sp-stat-label"><?= $e($wallet) ?></span>
        <span class="sp-stat-value fs-4"><i class="bi bi-coin text-gold fs-5"></i> <?= App\Core\Support\Money::format($held) ?></span>
      </div>
    </div>
  <?php endforeach ?>
</div>
