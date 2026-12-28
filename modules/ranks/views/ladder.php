<?php

defined('SP_ROOT') || exit;

$mine = $own === null ? null : $ladder->tiers->indexOf($own['rank_points']);
?>
<h2 class="sp-section-title"><?= $t('ranks.road') ?></h2>
<div class="sp-road mb-4">
  <?php foreach ($ladder->tiers->all as $i => $tier): ?>
    <div class="sp-road-step<?= $mine === null ? '' : ($i === $mine ? ' current' : ($i < $mine ? ' reached' : '')) ?>"
      data-hue="<?= $e($tier['hex']) ?>">
      <?php if ($i === $mine): ?><span class="you"><?= $t('player.you') ?></span><?php endif ?>
      <?= $v->partial('ranks::rating', ['ladder' => $ladder, 'points' => $tier['points'], 'size' => 'sm']) ?>
      <span><?= $e($tier['name']) ?></span>
    </div>
  <?php endforeach ?>
</div>
<h2 class="sp-section-title"><?= $t('ranks.distribution') ?></h2>
<div class="d-flex flex-column gap-2">
  <?php foreach ($ladder->tiers->all as $i => $tier): ?>
    <div class="ranks-dist">
      <?= $v->partial('ranks::tier', ['tier' => $tier]) ?>
      <?= $v->partial('partials/meter', [
        'value' => ($counts[$i] ?? 0) * 100 / max(1, $total),
        'class' => 'lg',
        'colour' => $tier['hex'],
      ]) ?>
      <span class="mono fs-8 text-end"><?= $fmt->number($counts[$i] ?? 0) ?></span>
    </div>
  <?php endforeach ?>
</div>
