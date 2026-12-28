<?php

defined('SP_ROOT') || exit;

$ladder = $board->ladder;
?>
<div class="sp-panel wash h-100">
  <div class="d-flex justify-content-between gap-2">
    <span class="sp-stat-label">
      <?= $isNamed ? $e($ladder->name) . ' · ' : '' ?><?= $v->partial('ranks::season', ['board' => $board, 'period' => $board->current()]) ?>
    </span>
    <?php if ($r !== null): ?>
      <span class="fs-8 text-faint">
        #<?= $fmt->number($r['position']) ?> <?= $t('ranks.of', ['total' => $fmt->number($r['total'])]) ?>
      </span>
    <?php endif ?>
  </div>
  <?php if ($r === null): ?>
    <div class="text-faint mt-2"><?= $t('ranks.unranked') ?></div>
  <?php else: $next = $ladder->tiers->after($r['points']) ?>
    <div class="d-flex align-items-center gap-3 my-2">
      <?= $v->partial('ranks::rating', ['ladder' => $ladder, 'points' => $r['points'], 'size' => 'lg']) ?>
      <?= $v->partial('ranks::tier', ['tier' => $ladder->tiers->of($r['points'])]) ?>
    </div>
    <?php if ($r['rating'] !== null): ?>
      <div class="fs-8 text-muted2 mb-2">
        <?= $t('ranks.elo', ['rating' => $fmt->number($r['rating']['rating'], 1), 'matches' => $r['rating']['matches'], 'abandons' => $r['rating']['abandons']]) ?>
      </div>
    <?php endif ?>
    <?php if ($next === null): ?>
      <div class="fs-8 text-gold"><?= $t('ranks.highest') ?></div>
    <?php else: ?>
      <div class="fs-8 mono text-end mb-1">
        <?= $t('ranks.togo', ['points' => $fmt->number($next['points'] - $r['points']), 'tier' => $next['name']]) ?>
      </div>
      <?= $v->partial('partials/meter', ['value' => $ladder->tiers->progress($r['points']), 'class' => 'lg tone-accent']) ?>
    <?php endif ?>
  <?php endif ?>
</div>
