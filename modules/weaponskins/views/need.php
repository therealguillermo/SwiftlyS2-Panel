<?php defined('SP_ROOT') || exit ?>
<?php if (!$may): ?>
<span class="sp-pill tone-gold ms-1">
  <i class="bi bi-lock-fill"></i>
  <?= $need === null ? $t('weaponskins.locked.off') : $e($need) ?>
</span>
<?php endif ?>
