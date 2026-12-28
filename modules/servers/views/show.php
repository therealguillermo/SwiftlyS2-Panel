<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/public', ['title' => $server->hostname, 'active' => 'servers.index']);

$source = $server->source();
?>
<section class="sp-shell">
  <div class="sp-shell-head">
    <div class="min-w-0">
      <span class="sp-eyebrow"><?= $t('servers.server') ?></span>
      <h1 class="sp-title text-break"><?= $e($server->hostname) ?></h1>
    </div>
    <a class="btn btn-sp btn-sm" href="<?= $e($url('servers.index')) ?>"><i class="bi bi-chevron-left"></i> <?= $t('servers.all') ?></a>
  </div>
  <div class="sp-rule"></div>
  <div class="sp-shell-body">
    <div class="row g-4">
      <div class="col-lg-5">
        <?= $v->partial('servers::map', ['server' => $server, 'class' => 'mb-3']) ?>
        <dl class="sp-fields mb-3">
          <dt><?= $t('servers.address') ?></dt>
          <dd class="mono">
            <?php if ($server->address() === ''): ?>
              <?= $t('servers.noaddress') ?>
            <?php else: ?>
              <?= $e($server->address()) ?>
              <button type="button" class="sp-copy" data-copy="connect <?= $e($server->address()) ?>"
                aria-label="<?= $t('servers.copycommand') ?>">
                <i class="bi bi-terminal"></i>
              </button>
            <?php endif ?>
          </dd>
          <dt><?= $t('servers.players') ?></dt>
          <dd><?= $server->online ? $v->partial('servers::count', ['server' => $server]) : $t('servers.offline') ?></dd>
          <?php if ($server->online): ?>
            <dt><?= $t('servers.source') ?></dt>
            <dd>
              <?= $t("servers.source.$source.note") ?>
            <?php if ($server->live !== null): ?>
              <span class="text-faint fs-8">· <?= $t('servers.asof', ['ago' => $fmt->since($server->asOf * 1000)]) ?></span>
            <?php endif ?>
            </dd>
          <?php endif ?>
          <dt><?= $t('servers.report') ?></dt>
          <dd><?= $server->lastSeen > 0 ? $t('servers.ago', ['ago' => $fmt->since($server->lastSeen)]) : $t('servers.never') ?></dd>
          <?php if ($staff): ?>
            <dt>GUID</dt>
            <dd class="mono fs-8 text-break"><?= $e($server->guid) ?></dd>
          <?php endif ?>
        </dl>
        <?php if ($server->online && $server->address() !== ''): ?>
          <a class="btn btn-solid w-100" href="steam://connect/<?= $e($server->address()) ?>">
            <i class="bi bi-play-fill me-1"></i><?= $t('servers.connect') ?>
          </a>
        <?php endif ?>
      </div>
      <div class="col-lg-7">
        <h2 class="sp-section-title">
          <?= $t('servers.onserver') ?>
          <small><?= $t('servers.sessions', ['count' => count($server->players)]) ?></small>
        </h2>
        <div class="sp-rows">
          <?php foreach ($server->players as $p): ?>
            <div class="sp-row">
              <?= $v->partial('partials/player', [
                'steamId' => $p['steamId'],
                'name' => $p['name'],
                'sub' => $staff ? ($user->can('admins.ip.view') ? $p['ip'] : App\Core\Support\Ip::mask($p['ip'])) : '',
              ]) ?>
              <span class="end mono fs-8 text-muted2 text-nowrap"><?= $fmt->since($p['since']) ?></span>
            </div>
          <?php endforeach ?>
        </div>
        <?php if ($server->players === []): ?>
          <div class="sp-empty"><i class="bi bi-people"></i><?= $t('servers.nobody') ?></div>
        <?php endif ?>
      </div>
    </div>
  </div>
</section>
