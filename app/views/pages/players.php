<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/public', ['title' => $t('players.title')]);
?>
<section class="sp-shell">
  <div class="sp-shell-head">
    <div>
      <span class="sp-eyebrow"><?= $t('players.search') ?></span>
      <h1 class="sp-title"><?= $query === '' ? $t('players.title') : $t('players.matching', ['query' => $query]) ?></h1>
    </div>
  </div>
  <div class="sp-rule"></div>
  <div class="sp-shell-body">
    <?php if (!$complete): ?>
      <div class="sp-callout tone-caution mb-3">
        <i class="bi bi-plug"></i>
        <div><?= $t('players.incomplete') ?></div>
      </div>
    <?php endif ?>
    <div class="sp-rows">
      <?php foreach ($found as $id => $name): ?>
        <div class="sp-row"><?= $v->partial('partials/player', ['steamId' => (string) $id, 'name' => $name, 'sub' => (string) $id]) ?></div>
      <?php endforeach ?>
    </div>
    <?php if ($found === []): ?>
      <div class="sp-empty"><i class="bi bi-search"></i><?= $t(mb_strlen($query) < 2 ? 'players.short' : 'players.none') ?></div>
    <?php endif ?>
  </div>
</section>
