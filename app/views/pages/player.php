<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/public', ['title' => $name]);
?>
<section class="sp-shell mb-3">
  <div class="sp-shell-body">
    <div class="sp-player-head">
      <?= $v->partial('partials/avatar', ['name' => $name, 'steamId' => $steamId, 'size' => 'xl']) ?>
      <div class="min-w-0">
        <span class="sp-eyebrow"><?= $t('player.title') ?><?= $user->steamId === $steamId ? ' · ' . $t('player.you') : '' ?></span>
        <h1 class="sp-title text-break"><?= $e($name) ?></h1>
        <div class="d-flex flex-wrap gap-2 mt-2"><?php foreach ($badges as $badge) { echo $e($badge); } ?></div>
        <div class="d-flex flex-wrap gap-3 mt-3 mono fs-8 text-muted2">
          <span>
            <?= $steamId ?>
            <button type="button" class="sp-copy" data-copy="<?= $steamId ?>" aria-label="<?= $t('player.copy') ?>">
              <i class="bi bi-copy"></i>
            </button>
          </span>
          <span><?= App\Core\Support\SteamId::steam2($steamId) ?></span>
          <span><?= App\Core\Support\SteamId::steam3($steamId) ?></span>
          <a href="https://steamcommunity.com/profiles/<?= $steamId ?>" target="_blank" rel="noopener">
            <i class="bi bi-steam"></i> <?= $t('player.steam') ?>
          </a>
        </div>
      </div>
    </div>
  </div>
</section>
<section class="sp-shell">
  <?php if ($open === null): ?>
    <div class="sp-shell-body">
      <div class="sp-empty"><i class="bi bi-person"></i><?= $t('player.nothing') ?></div>
    </div>
  <?php else: ?>
    <div class="sp-shell-head pb-2">
      <nav class="sp-tabs">
        <?php foreach ($tabs as $id => $tab): ?>
          <a class="sp-tab<?= $tab === $open ? ' active' : '' ?>"<?= $tab === $open ? ' aria-current="page"' : '' ?>
            href="<?= $e($url('player', ['steamid' => $steamId], ['tab' => $id])) ?>">
            <?= $t($tab->label) ?>
          </a>
        <?php endforeach ?>
      </nav>
    </div>
    <div class="sp-rule"></div>
    <div class="sp-shell-body"><?= $chrome->render($open) ?></div>
  <?php endif ?>
</section>
