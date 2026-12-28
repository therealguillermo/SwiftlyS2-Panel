<?php

defined('SP_ROOT') || exit;

$total = array_sum($groups);
$share = static fn (int $g): float => $total === 0 ? 0 : round(($groups[$g] ?? 0) * 100 / $total, 1);
// Hit group => x, y, width, height and corner radius of its part of the figure; the head is a circle.
$body = [
    8 => [53, 36, 14, 8, 2],
    2 => [36, 45, 48, 38, 6],
    3 => [39, 85, 42, 28, 5],
    5 => [16, 47, 17, 62, 7],
    4 => [87, 47, 17, 62, 7],
    7 => [40, 115, 19, 74, 7],
    6 => [61, 115, 19, 74, 7],
];
?>
<div class="row g-4">
  <div class="col-xl-8">
    <h2 class="sp-section-title"><?= $t('ranks.weapons') ?> <small><?= $t('ranks.alltime') ?></small></h2>
    <div class="sp-table-wrap fit">
      <table class="sp-table">
        <thead>
          <tr>
            <th><?= $t('ranks.weapon') ?></th>
            <th class="r"><?= $t('ranks.kills') ?></th>
            <th class="r"><?= $t('ranks.hs') ?></th>
            <th class="r opt-2"><?= $t('ranks.accuracy') ?></th>
            <th class="r opt-1"><?= $t('ranks.damage') ?></th>
            <th class="r opt-1"><?= $t('ranks.shots') ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($weapons as $w): ?>
            <tr>
              <td class="sp-display fs-6"><?= $t(Modules\Ranks\Weapons::name($w['weapon'])) ?></td>
              <td class="r sp-display fs-6"><?= $fmt->number($w['kills']) ?></td>
              <td class="r"><?= $fmt->percent($w['headshots'], $w['kills']) ?></td>
              <td class="r opt-2">
                <?= $w['hits'] + $w['misses'] === 0 ? '<span class="text-faint">—</span>' : $fmt->percent($w['hits'], $w['hits'] + $w['misses']) ?>
              </td>
              <td class="r opt-1 text-muted2"><?= $fmt->number($w['damage']) ?></td>
              <td class="r opt-1 text-muted2"><?= $fmt->number($w['shots']) ?></td>
            </tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>
    <?php if ($weapons === []): ?>
      <div class="sp-empty"><i class="bi bi-crosshair"></i><?= $t('ranks.noweapons') ?></div>
    <?php endif ?>
  </div>
  <div class="col-xl-4">
    <h2 class="sp-section-title">
      <?= $t('ranks.hits') ?>
      <small><?= $t('ranks.hits.count', ['count' => $fmt->number($total)]) ?></small>
    </h2>
    <div class="sp-panel">
      <div class="row g-3 align-items-center">
        <div class="col-5 sp-hitbox">
          <svg viewBox="0 0 120 192" role="img" aria-label="<?= $t('ranks.hits') ?>">
            <circle cx="60" cy="20" r="15" class="zone" data-share="<?= $share(1) ?>"><title><?= $t('ranks.hit.1') ?>: <?= $share(1) ?>%</title></circle>
            <?php foreach ($body as $g => [$x, $y, $width, $height, $radius]): ?>
              <rect x="<?= $x ?>" y="<?= $y ?>" width="<?= $width ?>" height="<?= $height ?>" rx="<?= $radius ?>" class="zone" data-share="<?= $share($g) ?>">
                <title><?= $t("ranks.hit.$g") ?>: <?= $share($g) ?>%</title>
              </rect>
            <?php endforeach ?>
          </svg>
        </div>
        <div class="col-7 d-flex flex-column gap-1">
          <?php foreach (array_keys($groups) as $g): ?>
            <div>
              <div class="d-flex justify-content-between fs-8">
                <span><?= $t($g >= 1 && $g <= 8 ? "ranks.hit.$g" : 'ranks.hit.other') ?></span>
                <span class="mono"><?= $share($g) ?>%</span>
              </div>
              <?= $v->partial('partials/meter', ['value' => $share($g)]) ?>
            </div>
          <?php endforeach ?>
        </div>
      </div>
    </div>
  </div>
</div>
