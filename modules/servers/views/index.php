<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/public', [
    'title' => $t('nav.servers'),
    'active' => 'servers.index',
    'scripts' => ['modules/servers/public/servers.js'],
]);

$up = array_filter($servers, static fn ($s) => $s->online);
$modes = array_unique(array_filter(array_column($servers, 'mode')));
?>
<section class="sp-shell">
  <div class="sp-shell-head">
    <div><span class="sp-eyebrow"><?= $t('nav.servers') ?></span><h1 class="sp-title"><?= $t('servers.title') ?></h1></div>
    <div class="d-flex flex-wrap gap-2">
      <span class="sp-pill lg tone-success">
        <span class="sp-dot live"></span>
        <?= $t('servers.up', ['up' => count($up), 'all' => count($servers)]) ?>
      </span>
      <span class="sp-pill lg tone-info">
        <i class="bi bi-people-fill"></i>
        <?= $t('servers.playing', ['count' => array_sum(array_map(static fn ($s) => $s->count(), $up))]) ?>
      </span>
    </div>
  </div>
  <div class="sp-rule"></div>
  <div class="sp-shell-body">
    <?php if ($servers === []): ?>
      <div class="sp-empty"><i class="bi bi-hdd-network"></i><?= $t('servers.none') ?></div>
    <?php else: ?>
      <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <?php if (count($modes) > 1): ?>
          <div class="d-flex flex-wrap gap-1" role="group" aria-label="<?= $t('servers.mode') ?>">
            <button type="button" class="sp-chip active" data-mode="" aria-pressed="true"><?= $t('servers.allmodes') ?></button>
            <?php foreach ($modes as $mode): ?>
              <button type="button" class="sp-chip" data-mode="<?= $e($mode) ?>" aria-pressed="false"><?= $e($mode) ?></button>
            <?php endforeach ?>
          </div>
        <?php endif ?>
        <div class="sp-search ms-auto">
          <i class="bi bi-search"></i>
          <input class="form-control" data-filter placeholder="<?= $t('servers.filter') ?>" aria-label="<?= $t('servers.filter') ?>">
        </div>
      </div>
      <div class="sp-grid sp-grid-300">
        <?php foreach ($servers as $s):
          $full = $s->isFull();
          $source = $s->source();
          [$tone, $state] = match (true) {
            !$s->online => ['faint', 'servers.offline'],
            $full => ['caution', 'servers.full'],
            default => ['success', 'servers.online'],
          };
          $corners = '<span class="sp-corner"><span class="sp-pill solid tone-' . $tone . '">' . $t($state) . '</span></span>';
          if ($s->mode !== '') {
            $corners .= '<span class="sp-corner-l"><span class="sp-badge">' . $e($s->mode) . '</span></span>';
          }
          ?>
          <article class="sp-tile sp-server<?= $s->online ? '' : ' offline' ?>" data-is="<?= $e($s->mode) ?>"
            data-search="<?= $e(mb_strtolower($s->hostname . ' ' . $s->mode . ' ' . $s->map() . ' ' . implode(' ', array_column($s->players, 'name')))) ?>">
            <?= $v->partial('servers::map', ['server' => $s, 'corners' => $corners]) ?>
            <div class="body">
              <a class="sp-hostname text-reset" href="<?= $e($url('servers.show', ['guid' => $s->guid])) ?>"><?= $e($s->hostname) ?></a>
              <div class="d-flex align-items-center gap-2 mono fs-8 text-muted2">
                <?php if ($s->address() !== ''): ?>
                  <?= $e($s->address()) ?>
                  <button type="button" class="sp-copy" data-copy="<?= $e($s->address()) ?>" aria-label="<?= $t('servers.copy') ?>">
                    <i class="bi bi-copy"></i>
                  </button>
                <?php else: ?>
                  <?= $t('servers.noaddress') ?>
                <?php endif ?>
                <?php if ($s->online): ?>
                  <span class="ms-auto text-faint" data-bs-toggle="tooltip" title="<?= $t("servers.source.$source.note") ?>">
                    <i class="bi bi-<?= $source === 'a2s' ? 'reception-4' : 'database-fill' ?>"></i>
                    <?= $t("servers.source.$source") ?>
                  </span>
                <?php endif ?>
              </div>
              <div>
                <div class="d-flex justify-content-between fs-8 mb-1">
                  <span class="sp-stat-label"><?= $t('servers.players') ?></span>
                  <span class="mono"><?= $v->partial('servers::count', ['server' => $s]) ?></span>
                </div>
                <?php if ($s->live !== null): ?>
                  <?= $v->partial('partials/meter', [
                    'value' => $s->online ? $s->count() * 100 / max(1, $s->live['max']) : 0,
                    'class' => 'lg' . ($full ? ' tone-caution' : ''),
                  ]) ?>
                <?php endif ?>
              </div>
              <div class="d-flex align-items-center gap-2 mt-auto">
                <span class="sp-stack">
                  <?php foreach (array_slice($s->players, 0, 5) as $p): ?>
                    <?= $v->partial('partials/avatar', ['name' => $p['name'], 'steamId' => $p['steamId'], 'size' => 'sm']) ?>
                  <?php endforeach ?>
                </span>
                <span class="fs-8 text-faint">
                  <?php if (!$s->online): ?>
                    <?= $s->lastSeen > 0 ? $t('servers.lastseen', ['ago' => $fmt->since($s->lastSeen)]) : $t('servers.never') ?>
                  <?php elseif (count($s->players) > 5): ?>
                    <?= $t('servers.more', ['count' => count($s->players) - 5]) ?>
                  <?php endif ?>
                </span>
                <?php if ($s->online && $s->address() !== ''): ?>
                  <a class="btn btn-primary btn-sm ms-auto" href="steam://connect/<?= $e($s->address()) ?>">
                    <i class="bi bi-play-fill"></i> <?= $t('servers.connect') ?>
                  </a>
                <?php endif ?>
              </div>
            </div>
          </article>
        <?php endforeach ?>
      </div>
      <div class="sp-empty" data-nothing hidden><i class="bi bi-hdd-network"></i><?= $t('servers.nomatch') ?></div>
    <?php endif ?>
  </div>
</section>
