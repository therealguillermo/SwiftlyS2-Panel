<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/public', ['title' => $t("admins.kind.$p->kind") . ' ' . $p->number(), 'active' => 'admins.bans']);

$served = $p->served();
$seesIps = $user->can('admins.ip.view');
?>
<section class="sp-shell">
  <div class="sp-shell-head">
    <div>
      <span class="sp-eyebrow"><?= $t('admins.record') ?></span>
      <h1 class="sp-title"><?= $t("admins.kind.$p->kind") ?> <?= $p->number() ?></h1>
    </div>
    <div class="d-flex gap-2 align-items-center">
      <?= $v->partial('admins::status', ['p' => $p]) ?>
      <a class="btn btn-sp btn-sm" href="<?= $e($url("admins.$list")) ?>"><i class="bi bi-chevron-left"></i> <?= $t("admins.$list") ?></a>
    </div>
  </div>
  <div class="sp-rule"></div>
  <div class="sp-shell-body">
    <div class="row g-4">
      <div class="col-md-5">
        <div class="sp-panel team tone-danger mb-3">
          <?= $v->partial('admins::who', ['p' => $p]) ?>
          <?php if ($p->hasPlayer()): ?>
            <div class="mono fs-8 text-muted2 mt-2"><?= $p->steamId ?></div>
            <div class="mono fs-8 text-faint">
              <?= App\Core\Support\SteamId::steam2($p->steamId) ?> ·
              <?= App\Core\Support\SteamId::steam3($p->steamId) ?>
            </div>
          <?php endif ?>
        </div>
        <?php if ($served !== null): ?>
          <div class="d-flex justify-content-between fs-8 mb-1">
            <span class="sp-stat-label"><?= $t('admins.served') ?></span>
            <span class="mono"><?= (int) $served ?>%</span>
          </div>
          <?= $v->partial('partials/meter', ['value' => $served, 'class' => 'lg tone-danger']) ?>
        <?php endif ?>
      </div>
      <div class="col-md-7">
        <dl class="sp-fields">
          <dt><?= $t('admins.reason') ?></dt>
          <dd class="text-break"><?= $e($p->reason) ?: '—' ?></dd>
          <dt><?= $t('admins.matches') ?></dt>
          <dd><?= $t($p->isByIp() ? 'admins.matches.ip' : 'admins.matches.steamid') ?></dd>
          <dt><?= $t('admins.length') ?></dt>
          <dd><?= $p->isPermanent() ? $t('admins.permanent') : $fmt->span($p->length) ?></dd>
          <dt><?= $t('admins.issued') ?></dt>
          <dd>
            <?= $fmt->date($p->createdAt) ?>
            <span class="text-faint fs-8">· <?= $t('admins.ago', ['span' => $fmt->since($p->createdAt)]) ?></span>
          </dd>
          <dt><?= $t('admins.ends') ?></dt>
          <dd>
            <?php if ($p->expiresAt === 0): ?>
              <?= $t($p->timeline(), ['span' => $p->timelineSpan()]) ?>
            <?php else: ?>
              <?= $fmt->date($p->expiresAt) ?>
              <span class="text-faint fs-8">· <?= $t($p->timeline(), ['span' => $p->timelineSpan()]) ?></span>
            <?php endif ?>
          </dd>
          <dt><?= $t('admins.admin') ?></dt>
          <dd>
            <?php if ($p->adminSteamId === '0'): ?>
              <?= $t('admins.console') ?>
            <?php else: ?>
              <a href="<?= $e($url('player', ['steamid' => $p->adminSteamId])) ?>"><?= $e($p->adminName) ?></a>
            <?php endif ?>
          </dd>
          <dt><?= $t('admins.scope') ?></dt>
          <dd><?= $v->partial('admins::scope', ['p' => $p, 'servers' => $servers]) ?></dd>
          <?php if ($user->isStaff()): ?>
            <dt>IP</dt>
            <dd class="mono"><?= $e($seesIps ? $p->ip : App\Core\Support\Ip::mask($p->ip)) ?: '—' ?></dd>
          <?php endif ?>
        </dl>
        <?php if ($user->isStaff() && $p->kind === 'ban' && $p->status() === 'active'): ?>
          <h2 class="sp-section-title mt-3"><?= $t('admins.kick') ?></h2>
          <div class="admins-kick"><?= $t('admins.kick.text', [
            'reason' => $p->reason,
            'end' => $p->expiresAt === 0 ? (string) $t('admins.kick.never') : $fmt->date($p->expiresAt),
            'admin' => $p->adminName,
            'id' => $p->adminSteamId,
          ]) ?></div>
        <?php endif ?>
        <?php
        $isOpen = $p->status() === 'active' && (!$p->global || $user->can("admins.$list.create.global"));
        $mayLift = $isOpen && $user->can("admins.$list.lift");
        $mayChange = $isOpen && $user->can("admins.$list.create");
        ?>
        <?php if ($mayLift || $mayChange): ?>
          <h2 class="sp-section-title mt-4"><?= $t('admins.change') ?></h2>
          <div class="d-flex flex-wrap gap-3 align-items-start justify-content-between">
            <?php if ($mayChange): ?>
              <form method="post" action="<?= $e($url("admins.$list.length", ['id' => (string) $p->ids[0]])) ?>">
                <?= $csrf() ?>
                <div class="input-group input-group-sm">
                  <input class="form-control mono" name="length" required maxlength="32" list="admins-lengths"
                    placeholder="7d" aria-label="<?= $t('admins.change.length') ?>">
                  <button class="btn btn-sp"><?= $t('admins.change.save') ?></button>
                </div>
                <div class="form-text"><?= $t('admins.give.length.note') ?> <?= $t('admins.change.note') ?></div>
                <?= $v->partial('admins::lengths') ?>
              </form>
            <?php endif ?>
            <?php if ($mayLift): ?>
              <form method="post" action="<?= $e($url("admins.$list.lift", ['id' => (string) $p->ids[0]])) ?>">
                <?= $csrf() ?><button class="btn btn-success btn-sm">
                  <i class="bi bi-unlock-fill me-1"></i><?= $t("admins.lift.$p->kind") ?>
                </button>
              </form>
            <?php endif ?>
          </div>
        <?php endif ?>
      </div>
    </div>
  </div>
</section>
