<?php

defined('SP_ROOT') || exit;

$next = $prestige->next($points);
$level = $prestige->level($points);
?>
<div class="sp-panel featured tone-legend h-100">
  <span class="sp-stat-label"><?= $t('ranks.prestige') ?></span>
  <div class="d-flex align-items-baseline gap-2 my-2">
    <span class="sp-stat-value"><?= $level === 0 ? $t('ranks.prestige.none') : "P$level" ?></span>
    <span class="fs-8 text-faint mono"><?= $t('ranks.prestige.points', ['points' => $fmt->number($points)]) ?></span>
  </div>
  <?php if ($next === null): ?>
    <div class="fs-8 text-gold"><?= $t('ranks.prestige.highest') ?></div>
  <?php else: ?>
    <div class="fs-8 mono text-end mb-1"><?= $t('ranks.prestige.togo', ['points' => $fmt->number($next - $points)]) ?></div>
    <?= $v->partial('partials/meter', ['value' => max(0, $points) * 100 / max(1, $next), 'class' => 'tone-legend']) ?>
  <?php endif ?>
</div>
