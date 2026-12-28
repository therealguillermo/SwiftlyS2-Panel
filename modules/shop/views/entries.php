<?php

defined('SP_ROOT') || exit;

$showsPlayer ??= false;
$tones = ['purchase' => 'accent', 'sell' => 'success', 'credits_add' => 'gold', 'credits_subtract' => 'danger'];
?>
<?php if (!$isKept): ?>
  <div class="sp-callout tone-info">
    <i class="bi bi-info-circle-fill"></i>
    <div><?= $t('shop.notkept') ?></div>
  </div>
<?php elseif ($entries === []): ?>
  <div class="sp-empty"><i class="bi bi-journal-text"></i><?= $t('shop.nohistory') ?></div>
<?php else: ?>
  <div class="sp-table-wrap fit">
    <table class="sp-table compact">
      <thead>
        <tr>
          <th><?= $t('shop.when') ?></th>
          <?php if ($showsPlayer): ?><th><?= $t('shop.player') ?></th><?php endif ?>
          <th><?= $t('shop.what') ?></th>
          <th class="r"><?= $t('shop.amount') ?></th>
          <th class="r opt-1"><?= $t('shop.balance') ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($entries as $x): $isKnown = isset($tones[$x['action']]) ?>
          <tr>
            <td class="fs-7 text-muted2"><?= $fmt->date($x['time'] * 1000) ?></td>
            <?php if ($showsPlayer): ?>
              <td><?= $v->partial('partials/player', ['steamId' => $x['steamId'], 'name' => $x['name']]) ?></td>
            <?php endif ?>
            <td>
              <span class="sp-pill tone-<?= $tones[$x['action']] ?? 'muted' ?>">
                <?= $isKnown ? $t("shop.action.$x[action]") : $e($x['action']) ?>
              </span>
              <?= $e($x['item']) ?>
            <?php if ($x['count'] > 1): ?><span class="fs-8 text-faint"><?= $t('shop.times', ['count' => $x['count']]) ?></span><?php endif ?>

            <?php if ($x['web']): ?><span class="sp-chip"><?= $t('shop.web') ?></span><?php endif ?>
            </td>
            <td class="r sp-display">
              <?= in_array($x['action'], ['purchase', 'credits_subtract'], true) ? '−' : '+' ?><?= App\Core\Support\Money::format($x['amount']) ?>
            </td>
            <td class="r opt-1 text-muted2"><?= App\Core\Support\Money::format($x['balance']) ?></td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>
<?php endif ?>
