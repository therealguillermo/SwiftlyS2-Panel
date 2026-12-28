<?php defined('SP_ROOT') || exit ?>
<header class="sp-topbar">
  <div class="sp-container sp-topbar-inner">
    <?= $v->partial('partials/brand') ?>
    <nav aria-label="<?= $t('nav.main') ?>">
      <ul class="sp-nav"><?= $v->partial('partials/menu', ['active' => $active, 'cls' => 'sp-navlink', 'separator' => false]) ?></ul>
    </nav>
    <div class="ms-auto d-flex align-items-center gap-2">
      <?= $v->partial('partials/search') ?> <?= $v->partial('partials/user', ['placement' => 'top']) ?>
    </div>
  </div>
</header>
