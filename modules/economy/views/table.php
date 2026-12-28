<?php defined('SP_ROOT') || exit ?>
<div class="sp-table-wrap fit">
  <table class="sp-table hover">
    <thead>
      <tr><th>#</th><th><?= $t('economy.player') ?></th><th class="r"><?= $t('economy.balance') ?></th></tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $i => $r): $mine = $r['steamId'] === $user->steamId ?>
        <tr<?= $mine ? ' class="chosen"' : '' ?>>
          <td class="pos"><?= ($page - 1) * Modules\Economy\Wallets::PER_PAGE + $i + 1 ?></td>
          <td>
            <?= $v->partial('partials/player', [
              'steamId' => $r['steamId'],
              'name' => $names[$r['steamId']] ?? $r['steamId'],
              'sub' => $mine ? (string) $t('player.you') : '',
            ]) ?>
          </td>
          <td class="r sp-display fs-5"><?= App\Core\Support\Money::format($r['balance']) ?></td>
        </tr>
      <?php endforeach ?>
    </tbody>
  </table>
</div>
<?php if ($rows === []): ?>
  <div class="sp-empty"><i class="bi bi-coin"></i><?= $t('economy.none') ?></div>
<?php endif ?>
<?= $v->partial('partials/pager', [
  'route' => $route,
  'params' => $params,
  'query' => $query,
  'page' => $page,
  'pages' => (int) ceil($total / Modules\Economy\Wallets::PER_PAGE),
]) ?>
