<?php

defined('SP_ROOT') || exit;

$v->extend('weaponskins::locker', $locker);
?>
<div class="sp-empty">
  <i class="bi bi-lock-fill"></i>
  <div class="sp-display fs-5 text-body mb-2">
    <?= $need === null ? $t('weaponskins.locked.title.off') : $t('weaponskins.locked.title', ['permission' => $need]) ?>
  </div>
  <?php if ($need !== null): ?><p class="mb-0"><?= $t('weaponskins.locked.note') ?></p><?php endif ?>
</div>
