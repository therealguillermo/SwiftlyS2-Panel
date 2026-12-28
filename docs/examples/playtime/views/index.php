<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/public', ['title' => $t('playtime.title'), 'active' => 'playtime.index']);
?>
<section class="sp-shell">
  <div class="sp-shell-head"><h1 class="sp-title"><?= $t('playtime.title') ?></h1></div>
  <div class="sp-rule"></div>
  <div class="sp-shell-body">
    <?php if ($players === []): ?>
      <div class="sp-empty"><i class="bi bi-hourglass"></i><?= $t('playtime.none') ?></div>
    <?php else: ?>
      <div class="sp-table-wrap fit">
        <table class="sp-table">
          <thead>
            <tr><th><?= $t('playtime.player') ?></th><th class="r"><?= $t('playtime.time') ?></th></tr>
          </thead>
          <tbody>
            <?php foreach ($players as $p): ?>
              <tr>
                <td><?= $v->partial('partials/player', ['steamId' => $p['steamId'], 'name' => $p['name']]) ?></td>
                <td class="r playtime-hours"><?= $fmt->playtime($p['minutes'] * 60) ?></td>
              </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      </div>
    <?php endif ?>
    <?= $v->partial('partials/pager', ['route' => 'playtime.index', 'params' => [], 'query' => [], 'page' => $page, 'pages' => $pages]) ?>
  </div>
</section>
