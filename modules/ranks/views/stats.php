<?php defined('SP_ROOT') || exit ?>
<h2 class="sp-section-title"><?= $t('ranks.stats') ?> <small><?= $t('ranks.alltime') ?></small></h2>
<?php if ($s === null): ?>
  <div class="sp-panel empty"><?= $t('ranks.nostats') ?></div>
<?php else: ?>
  <div class="sp-stat-grid">
    <?php foreach ([
    ['ranks.kills', $fmt->number($s['kills']), ''],
    ['ranks.deaths', $fmt->number($s['deaths']), ''],
    ['ranks.kd', $fmt->kd($s['kills'], $s['deaths']), ''],
    ['ranks.assists', $fmt->number($s['assists']), ''],
    ['ranks.headshots', $fmt->number($s['headshots']), $t('ranks.ofkills', ['share' => $fmt->percent($s['headshots'], $s['kills'])])],
    ['ranks.accuracy', $fmt->percent($s['hits'], $s['hits'] + $s['misses']), $t('ranks.hitmiss', ['hits' => $fmt->number($s['hits']), 'misses' => $fmt->number($s['misses'])])],
    ['ranks.rounds', $fmt->number($s['round_wins']), $t('ranks.wonlost', ['lost' => $fmt->number($s['round_losses'])])],
    ['ranks.matches', $fmt->number($s['match_wins']), $t('ranks.wonlost', ['lost' => $fmt->number($s['match_losses'])])],
    ['ranks.bombs', $fmt->number($s['bombs_planted']), $t('ranks.defused', ['defused' => $fmt->number($s['bombs_defused'])])],
    ['ranks.playtime', $fmt->playtime($s['playtime']), ''],
] as [$label, $value, $sub]): ?>
      <div class="sp-panel">
        <div class="sp-stat">
          <span class="sp-stat-label"><?= $t($label) ?></span>
          <span class="sp-stat-value fs-4"><?= $value ?></span>
          <?php if ((string) $sub !== ''): ?><span class="sp-stat-sub"><?= $sub ?></span><?php endif ?>
        </div>
      </div>
    <?php endforeach ?>
  </div>
<?php endif ?>
