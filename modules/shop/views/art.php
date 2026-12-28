<?php

defined('SP_ROOT') || exit;

$picture = $look->picture($item->id);
$special = ['rainbow' => 'multi', 'random' => 'multi', 'team' => 'team'][$item->color] ?? '';
$colour = $special === '' ? $e($item->color) : '';
?>
<?php if ($picture !== ''): ?>
<span class="shop-picture"><img src="<?= $e($asset($picture)) ?>" alt="" loading="lazy"></span>
<?php else: ?>
<span class="sp-art <?= $special ?>">
  <?php if ($colour !== ''): ?>
    <svg class="shop-ring" viewBox="0 0 40 40" aria-hidden="true">
      <circle cx="20" cy="20" r="18" fill="<?= $colour ?>" fill-opacity=".28" stroke="<?= $colour ?>" stroke-width="2.5"/>
    </svg>
  <?php endif ?>
  <i class="bi bi-<?= $e($look->icon($item)) ?>"></i>
</span>
<?php endif ?>
