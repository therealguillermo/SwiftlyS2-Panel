<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/public', ['title' => $t('ranks.leaderboard'), 'active' => 'ranks.index']);

$ladder = $board->ladder;
[$route, $params] = $ladder->id === 'main' ? ['ranks.index', []] : ['ranks.ladder', ['ladder' => $ladder->id]];
$current = $board->current();
$here = ['season' => $period === $current ? '' : (string) $period, 'by' => $by === 'points' ? '' : $by];
$link = static fn (array $change): string => $e($url($route, $params, array_filter($change + $here, static fn ($x): bool => (string) $x !== '')));
$previous = array_values(array_diff($board->periods(), [$current]));
$season = static fn ($p): string => (string) $v->partial('ranks::season', ['board' => $board, 'period' => $p]);
?>
<section class="sp-shell">
  <div class="sp-shell-head">
    <div>
      <span class="sp-eyebrow"><?= count($ladders) > 1 ? $e($ladder->name) : $t('ranks.ranks') ?></span>
      <h1 class="sp-title"><?= $t('ranks.leaderboard') ?></h1>
    </div>
    <div class="sp-tabs">
      <a class="sp-tab<?= $period === $current ? ' active' : '' ?>" href="<?= $link(['season' => '']) ?>"><?= $season($current) ?></a>
      <a class="sp-tab<?= $period === 'all' ? ' active' : '' ?>" href="<?= $link(['season' => 'all']) ?>"><?= $t('ranks.alltime') ?></a>
      <?php if ($previous !== []): $isOld = in_array($period, $previous, true) ?>
        <div class="dropdown">
          <button type="button" class="sp-tab<?= $isOld ? ' active' : '' ?>" data-bs-toggle="dropdown" aria-expanded="false">
            <?= $isOld ? $season($period) : $t('ranks.previous') ?>
            <i class="bi bi-chevron-down"></i>
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <?php foreach ($previous as $p): ?>
              <li>
                <a class="dropdown-item<?= $p === $period ? ' active' : '' ?>" href="<?= $link(['season' => $p]) ?>"><?= $season($p) ?></a>
              </li>
            <?php endforeach ?>
          </ul>
        </div>
      <?php endif ?>
    </div>
  </div>
  <div class="sp-rule"></div>
  <div class="sp-shell-body">
    <div class="sp-locker">
      <aside class="sp-side">
        <?php foreach (['points' => 'trophy-fill', 'kills' => 'crosshair', 'playtime' => 'clock-history', 'ranks' => 'bar-chart-fill'] as $id => $icon): ?>
          <a class="sp-side-item<?= $id === $by ? ' active' : '' ?>"<?= $id === $by ? ' aria-current="page"' : '' ?>
            href="<?= $link(['by' => $id === 'points' ? '' : $id]) ?>">
            <i class="bi bi-<?= $icon ?>"></i>
            <?= $t($id === 'points' && $ladder->isElo ? 'ranks.by.rating' : "ranks.by.$id") ?>
          </a>
        <?php endforeach ?>
        <?php if (count($ladders) > 1): ?>
          <div class="sp-side-label"><?= $t('ranks.ladders') ?></div>
          <?php foreach ($ladders as $l): ?>
            <a class="sp-side-item<?= $l === $ladder ? ' active' : '' ?>"
              href="<?= $e($l->id === 'main' ? $url('ranks.index') : $url('ranks.ladder', ['ladder' => $l->id])) ?>">
              <i class="bi bi-activity"></i>
              <?= $e($l->name) ?>
            </a>
          <?php endforeach ?>
        <?php endif ?>
      </aside>
      <div class="min-w-0">
        <?php if ($own !== null): ?>
          <div class="sp-panel ranks-own mb-3">
            <span class="sp-stat-label"><?= $t('ranks.position') ?></span>
            <span class="sp-stat-value fs-4">
              #<?= $fmt->number($position) ?> <small><?= $t('ranks.of', ['total' => $fmt->number($total)]) ?></small>
            </span>
            <span class="ms-auto">
              <?= $v->partial('ranks::rating', ['ladder' => $ladder, 'points' => $own['points'], 'size' => 'sm']) ?>
            </span>
          </div>
        <?php endif ?>
        <?php if ($total === 0): ?>
          <div class="sp-empty"><i class="bi bi-calendar-x"></i><?= $t('ranks.none') ?></div>
        <?php elseif ($by === 'ranks'): ?>
          <?= $v->partial('ranks::ladder', ['ladder' => $ladder, 'counts' => $counts, 'total' => $total, 'own' => $own]) ?>
        <?php else: ?>
          <?php if ($page === 1): ?><?= $v->partial('ranks::podium', ['rows' => $rows, 'ladder' => $ladder, 'by' => $by]) ?><?php endif ?>
          <div class="sp-table-wrap fit">
            <table class="sp-table hover">
              <thead>
                <tr>
                  <th>#</th>
                  <th><?= $t('ranks.player') ?></th>
                  <th class="opt-2"><?= $t('ranks.rank') ?></th>
                  <th<?= $by === 'points' ? ' class="sorted"' : '' ?>><?= $t($ladder->isElo ? 'ranks.by.rating' : 'ranks.xp') ?></th>
                  <?php if ($ratings !== []): ?>
                    <th class="r"><?= $t('ranks.matches') ?></th>
                    <th class="r opt-3"><?= $t('ranks.abandons') ?></th>
                  <?php endif ?>
                  <th class="r<?= $by === 'kills' ? ' sorted' : ' opt-3' ?>"><?= $t('ranks.kills') ?></th>
                  <th class="r opt-3"><?= $t('ranks.kd') ?></th>
                  <th class="r opt-2"><?= $t('ranks.hs') ?></th>
                  <th class="r opt-1"><?= $t('ranks.accuracy') ?></th>
                  <th class="r opt-1"><?= $t('ranks.rounds') ?></th>
                  <th class="r<?= $by === 'playtime' ? ' sorted' : ' opt-2' ?>"><?= $t('ranks.playtime') ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($rows as $i => $r):
                  $mine = $r['steam_id'] === $user->steamId;
                  $elo = $ratings[$r['steam_id']] ?? null;
                  ?>
                  <tr<?= $mine ? ' class="chosen"' : '' ?>>
                    <td class="pos"><?= ($page - 1) * Modules\Ranks\Leaderboard::PER_PAGE + $i + 1 ?></td>
                    <td>
                      <?= $v->partial('partials/player', [
                        'steamId' => $r['steam_id'],
                        'name' => $r['name'],
                        'sub' => $mine ? (string) $t('player.you') : '',
                      ]) ?>
                    </td>
                    <td class="opt-2"><?= $v->partial('ranks::tier', ['tier' => $ladder->tiers->of($r['rank_points'])]) ?></td>
                    <td>
                      <?= $v->partial('ranks::rating', [
                        'ladder' => $ladder,
                        'points' => $r['points'],
                        'size' => 'sm',
                      ]) ?><?php if ($ladder->isElo): ?> <span class="sp-display"><?= $elo === null ? $fmt->number($r['points']) : $fmt->number($elo['rating'], 1) ?></span><?php endif ?>
                    </td>
                    <?php if ($ratings !== []): ?>
                      <td class="r"><?= $fmt->number($elo['matches'] ?? 0) ?></td>
                      <td class="r opt-3"><?= $fmt->number($elo['abandons'] ?? 0) ?></td>
                    <?php endif ?>
                    <td class="r<?= $by === 'kills' ? '' : ' opt-3' ?>"><?= $fmt->number($r['kills']) ?></td>
                    <td class="r opt-3 <?= $r['kills'] >= $r['deaths'] ? 'text-success2' : 'text-muted2' ?>">
                      <?= $fmt->kd($r['kills'], $r['deaths']) ?>
                    </td>
                    <td class="r opt-2"><?= $fmt->percent($r['headshots'], $r['kills']) ?></td>
                    <td class="r opt-1"><?= $fmt->percent($r['hits'], $r['hits'] + $r['misses']) ?></td>
                    <td class="r opt-1 text-muted2 text-nowrap">
                      <?= $fmt->percent($r['round_wins'], $r['round_wins'] + $r['round_losses']) ?>
                      <span class="text-faint fs-8"><?= $t('ranks.of', ['total' => $fmt->number($r['round_wins'] + $r['round_losses'])]) ?></span>
                    </td>
                    <td class="r mono fs-7 text-nowrap<?= $by === 'playtime' ? '' : ' opt-2' ?>"><?= $fmt->playtime($r['playtime']) ?></td>
                  </tr>
                <?php endforeach ?>
              </tbody>
            </table>
          </div>
          <?= $v->partial('partials/pager', [
            'route' => $route,
            'params' => $params,
            'query' => array_filter($here, static fn ($x): bool => $x !== ''),
            'page' => $page,
            'pages' => (int) ceil($total / Modules\Ranks\Leaderboard::PER_PAGE),
          ]) ?>
        <?php endif ?>
      </div>
    </div>
  </div>
  <div class="sp-shell-foot">
    <div class="fs-8 text-faint"><?= $t('ranks.players', ['total' => $fmt->number($total)]) ?> · <?= $season($period) ?></div>
    <div class="fs-8 text-faint"><?= $t('ranks.ingame') ?> <span class="sp-key">!top</span> <span class="sp-key">!rank</span></div>
  </div>
</section>
