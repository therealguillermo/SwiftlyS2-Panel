<?php defined('SP_ROOT') || exit ?>
<section class="sp-shell h-100">
  <div class="sp-shell-head">
    <div>
      <span class="sp-eyebrow"><?= $v->partial('ranks::season', ['board' => $board, 'period' => $board->current()]) ?></span>
      <h2 class="sp-title"><?= $t('ranks.top') ?></h2>
    </div>
    <a class="btn btn-sp btn-sm" href="<?= $e($url('ranks.index')) ?>">
      <?= $t('ranks.leaderboard') ?> <i class="bi bi-chevron-right"></i>
    </a>
  </div>
  <div class="sp-rule"></div>
  <div class="sp-shell-body">
    <?php if ($rows === []): ?>
      <div class="sp-empty"><i class="bi bi-trophy"></i><?= $t('ranks.none') ?></div>
    <?php else: ?>
      <?= $v->partial('ranks::podium', ['rows' => $rows, 'ladder' => $board->ladder, 'by' => 'points']) ?>
      <div class="sp-table-wrap fit">
        <table class="sp-table compact">
          <tbody>
            <?php foreach (array_slice($rows, 3, null, true) as $i => $r): ?>
              <tr<?= $r['steam_id'] === $user->steamId ? ' class="chosen"' : '' ?>>
                <td class="pos"><?= $i + 1 ?></td>
                <td><?= $v->partial('partials/player', ['steamId' => $r['steam_id'], 'name' => $r['name']]) ?></td>
                <td class="r">
                  <?= $v->partial('ranks::rating', ['ladder' => $board->ladder, 'points' => $r['points'], 'size' => 'sm']) ?>
                </td>
                <td class="r opt-1 text-muted2"><?= $fmt->percent($r['headshots'], $r['kills']) ?> <?= $t('ranks.hs') ?></td>
              </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      </div>
    <?php endif ?>
  </div>
</section>
