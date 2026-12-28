<?php

defined('SP_ROOT') || exit;

// Points as this ladder shows them: a level ring for Elo, otherwise the CS Rating plate in the tier's colour.
$index = $ladder->tiers->indexOf($points);
$tier = $ladder->tiers->all[$index];
$size ??= '';
$level = $index + 1;
$ring = match (true) {
    $level >= 10 => 'lv-10',
    $level >= 8 => 'lv-8',
    $level >= 4 => 'lv-4',
    $level >= 2 => 'lv-2',
    default => 'lv-1',
};
$isPremier = $ladder->tiers->isPremier;
?>
<?php if ($ladder->isElo): ?>
<span class="sp-level <?= $ring ?> <?= $size === 'sm' ? '' : $size ?>" data-lvl="<?= $level ?>"
  title="<?= $e($tier['name']) ?> · <?= $fmt->number($points) ?>"><span><?= $level ?></span></span>
<?php else: ?>
<span class="sp-rating <?= $isPremier ? "rb-$index" : '' ?> <?= $size ?>"<?= $isPremier ? '' : ' data-hue="' . $e($tier['hex']) . '"' ?>
  title="<?= $e($tier['name']) ?>">
  <?php if ($points >= 1000): ?>
    <b><?= $fmt->number(intdiv($points, 1000)) ?></b><small>,<?= sprintf('%03d', $points % 1000) ?></small>
  <?php else: ?>
    <b><?= $points ?></b>
  <?php endif ?>
</span>
<?php endif ?>
