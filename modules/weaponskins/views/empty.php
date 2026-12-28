<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/public', ['title' => (string) $t('weaponskins.changer'), 'active' => 'weaponskins.index']);
?>
<section class="sp-shell">
  <div class="sp-shell-body">
    <div class="sp-empty">
      <i class="bi bi-crosshair"></i>
      <p class="mb-3"><?= $t('weaponskins.none') ?></p>
      <?php if ($user->can('weaponskins.catalog')): ?>
        <a class="btn btn-primary" href="<?= $e($url('weaponskins.catalog')) ?>"><?= $t('weaponskins.none.catalog') ?></a>
      <?php endif ?>
    </div>
  </div>
</section>
