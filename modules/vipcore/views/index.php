<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/public', ['title' => $t('vipcore.vip'), 'active' => 'vipcore.index']);
?>
<section class="sp-shell">
  <div class="sp-shell-head"><h1 class="sp-title"><?= $t('vipcore.tiers') ?></h1></div>
  <div class="sp-rule"></div>
  <div class="sp-shell-body">
    <?= $v->partial('vipcore::tiers', ['tiers' => $tiers]) ?>
    <?php if ($tiers === []): ?>
      <div class="sp-empty"><i class="bi bi-gem"></i><?= $t('vipcore.nothing') ?></div>
    <?php endif ?>
  </div>
</section>
