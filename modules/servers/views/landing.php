<?php defined('SP_ROOT') || exit ?>
<section class="sp-shell h-100">
  <div class="sp-shell-head">
    <div><span class="sp-eyebrow"><?= $t('nav.servers') ?></span><h2 class="sp-title"><?= $t('servers.live') ?></h2></div>
    <a class="btn btn-sp btn-sm" href="<?= $e($url('servers.index')) ?>"><?= $t('servers.all') ?> <i class="bi bi-chevron-right"></i></a>
  </div>
  <div class="sp-rule"></div>
  <div class="sp-shell-body">
    <div class="sp-rows">
      <?php foreach (array_slice($servers, 0, 8) as $server): ?>
        <div class="sp-row<?= $server->online ? '' : ' opacity-50' ?>">
          <?= $v->partial('servers::map', ['server' => $server, 'class' => 'mini']) ?>
          <div class="min-w-0 flex-grow-1">
            <a class="sp-hostname text-truncate d-block text-reset" href="<?= $e($url('servers.show', ['guid' => $server->guid])) ?>"><?= $e($server->hostname) ?></a>
            <div class="d-flex align-items-center gap-2 mt-1">
              <?php if ($server->live !== null): ?>
                <?= $v->partial('partials/meter', [
                  'value' => $server->online ? $server->count() * 100 / max(1, $server->live['max']) : 0,
                  'class' => $server->isFull() ? 'tone-caution' : '',
                ]) ?>
              <?php endif ?>
              <span class="mono fs-8 text-muted2 text-nowrap"><?= $v->partial('servers::count', ['server' => $server]) ?></span>
            </div>
          </div>
          <?php if (!$server->online): ?>
            <span class="sp-pill tone-faint"><?= $t('servers.offline') ?></span>
          <?php elseif ($server->address() !== ''): ?>
            <a class="btn btn-primary btn-sm btn-icon" href="steam://connect/<?= $e($server->address()) ?>"
              aria-label="<?= $t('servers.connect') ?>">
              <i class="bi bi-play-fill"></i>
            </a>
          <?php endif ?>
        </div>
      <?php endforeach ?>
    </div>
    <?php if ($servers === []): ?>
      <div class="sp-empty"><i class="bi bi-hdd-network"></i><?= $t('servers.none') ?></div>
    <?php endif ?>
  </div>
</section>
