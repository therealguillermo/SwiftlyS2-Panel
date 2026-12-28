<?php

defined('SP_ROOT') || exit;

$nav = $layout->get()['nav'];
if ($nav === 'top') { return; }
?>
<aside class="sp-sidenav">
  <?= $v->partial('partials/brand') ?> <?= $v->partial('partials/search') ?>
  <nav class="sp-sidenav-nav" aria-label="<?= $t('nav.main') ?>">
    <ul class="sp-sidenav-list">
      <?= $v->partial('partials/menu', ['active' => $active, 'cls' => 'sp-sidenav-link', 'separator' => true]) ?>
    </ul>
  </nav>
  <div class="sp-sidenav-foot"><?= $v->partial('partials/user', ['placement' => $nav]) ?></div>
</aside>
