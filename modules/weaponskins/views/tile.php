<?php

defined('SP_ROOT') || exit;

// What is inside a tile: image, name, and whether it is worn.
$chosen ??= false;
$type ??= '';
$value ??= '';
?>
<?php if ($chosen): ?>
  <span class="sp-corner"><span class="sp-pill solid tone-accent"><?= $t('weaponskins.equipped') ?></span></span>
<?php endif ?>
<span class="sp-tile-thumb">
  <?php if ($image !== ''): ?>
    <img src="<?= $e($image) ?>" alt="" loading="lazy">
  <?php else: ?>
    <i class="bi bi-<?= $icon ?? 'image' ?> fs-1 text-faint"></i>
  <?php endif ?>
</span>
<?php if ($type !== ''): ?><span class="sp-tile-type"><?= $e($type) ?></span><?php endif ?>
<span class="sp-tile-name" title="<?= $e($name) ?>"><?= $e($name) ?></span>
<?php if ($value !== ''): ?><span class="sp-tile-value"><?= $e($value) ?></span><?php endif ?>
