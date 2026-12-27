<?php defined('SP_ROOT') || exit;
// Points as this ladder shows them: a level ring for Elo, otherwise the CS Rating plate in the tier's colour.
$index = $ladder->tiers->indexOf($points);
$tier = $ladder->tiers->all[$index];
$size ??= '';
if ($ladder->isElo): $level = $index + 1 ?><span class="sp-level <?= ['1' => 'lv-1', '2' => 'lv-2', '4' => 'lv-4', '8' => 'lv-8', '10' => 'lv-10'][$level >= 10 ? 10 : ($level >= 8 ? 8 : ($level >= 4 ? 4 : ($level >= 2 ? 2 : 1)))] ?> <?= $size === 'sm' ? '' : $size ?>" data-lvl="<?= $level ?>" title="<?= $e($tier['name']) ?> · <?= $fmt->number($points) ?>"><span><?= $level ?></span></span><?php else: ?><span class="sp-rating <?= $ladder->tiers->isPremier ? "rb-$index" : '' ?> <?= $size ?>"<?= $ladder->tiers->isPremier ? '' : ' data-hue="' . $e($tier['hex']) . '"' ?> title="<?= $e($tier['name']) ?>"><?php if ($points >= 1000): ?><b><?= $fmt->number(intdiv($points, 1000)) ?></b><small>,<?= sprintf('%03d', $points % 1000) ?></small><?php else: ?><b><?= $points ?></b><?php endif ?></span><?php endif ?>
