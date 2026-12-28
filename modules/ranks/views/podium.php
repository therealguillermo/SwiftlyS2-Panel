<?php defined('SP_ROOT') || exit ?>
<div class="sp-podium mb-3">
  <?php foreach ([1, 0, 2] as $i):
    if (!isset($rows[$i])) { continue; };
    $r = $rows[$i];
    ?>
    <a class="sp-podium-card <?= ['first', '', 'third'][$i] ?>" href="<?= $e($url('player', ['steamid' => $r['steam_id']])) ?>">
      <span class="sp-podium-place"><?= $i + 1 ?></span>
      <?php if ($i === 0): ?><i class="bi bi-trophy-fill fs-4"></i><?php endif ?>
      <?= $v->partial('partials/avatar', ['name' => $r['name'], 'steamId' => $r['steam_id'], 'size' => $i === 0 ? 'lg' : '']) ?>
      <span class="sp-player-name mw-100"><?= $e($r['name']) ?></span>
      <?php if ($by === 'kills'): ?>
        <span class="sp-stat-value fs-5"><?= $fmt->number($r['kills']) ?></span>
      <?php elseif ($by === 'playtime'): ?>
        <span class="sp-stat-value fs-5"><?= $fmt->playtime($r['playtime']) ?></span>
      <?php else: ?>
        <?= $v->partial('ranks::rating', ['ladder' => $ladder, 'points' => $r['points'], 'size' => $i === 0 ? '' : 'sm']) ?>
        <span class="fs-8 text-faint mono"><?= $t('ranks.kd') ?> <?= $fmt->kd($r['kills'], $r['deaths']) ?></span>
      <?php endif ?>
    </a>
  <?php endforeach ?>
</div>
