<?php defined('SP_ROOT') || exit ?>
<?php if ($rows !== []): ?>
  <h2 class="sp-section-title"><?= $t('ranks.seasons') ?></h2>
  <div class="sp-table-wrap fit">
    <table class="sp-table compact">
      <thead>
        <tr>
          <th><?= $t('ranks.season') ?></th>
          <th><?= $t($board->ladder->isElo ? 'ranks.by.rating' : 'ranks.xp') ?></th>
          <th class="r opt-2"><?= $t('ranks.kills') ?></th>
          <th class="r"><?= $t('ranks.kd') ?></th>
          <th class="r opt-1"><?= $t('ranks.playtime') ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td class="sp-display fs-7">
              <?= $v->partial('ranks::season', ['board' => $board, 'period' => $r['period']]) ?><?php if ($r['period'] === $board->current()): ?> <span class="sp-pill tone-accent ms-1"><?= $t('ranks.live') ?></span><?php endif ?>
            </td>
            <td><?= $v->partial('ranks::rating', ['ladder' => $board->ladder, 'points' => $r['points'], 'size' => 'sm']) ?></td>
            <td class="r opt-2"><?= $fmt->number($r['kills']) ?></td>
            <td class="r"><?= $fmt->kd($r['kills'], $r['deaths']) ?></td>
            <td class="r opt-1 mono fs-8"><?= $fmt->playtime($r['playtime']) ?></td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>
<?php endif ?>
