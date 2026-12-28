<?php

defined('SP_ROOT') || exit;

$id = (string) $row['steam_id'];
$name = $row['persona_name'] ?: $id;
$isLocked = (bool) $row['disabled'];
$v->extend('layouts/admin', ['title' => $name, 'active' => 'admin.users']);
?>
<div class="sp-panel mb-4 d-flex flex-wrap gap-3 align-items-center">
  <?= $v->partial('partials/player', ['steamId' => $id, 'name' => $name, 'sub' => $id]) ?>
  <?php foreach ($held as $role): ?><span class="sp-badge role-<?= $role->id ?> role-name"><?= $e($role->name) ?></span><?php endforeach ?>
  <?php if ($isLocked): ?><span class="sp-pill tone-danger"><?= $t('users.locked') ?></span><?php endif ?>
  <a class="btn btn-sp btn-sm ms-auto" href="<?= $e($url('admin.users')) ?>"><i class="bi bi-chevron-left"></i> <?= $t('admin.users') ?></a>
</div>
<?php if (!$isComplete): ?>
  <div class="sp-callout tone-caution mb-3">
    <i class="bi bi-plug"></i>
    <div><?= $t('roles.incomplete') ?></div>
  </div>
<?php endif ?>
<h2 class="sp-section-title"><?= $t('users.given.title') ?> <small><?= $t('users.given.note') ?></small></h2>
<div class="sp-rows mb-3">
  <?php foreach (array_intersect_key($roles, $given) as $role): ?>
    <div class="sp-row">
      <span class="sp-role-dot role-<?= $role->id ?>"></span>
      <?= $e($role->name) ?>
      <span class="fs-8 text-faint">
        <?= $given[$role->id] === null ? $t('users.forever') : $t('users.until', ['date' => $fmt->utc($given[$role->id])]) ?>
      </span>
      <?php if ($refusal === null || $user->steamId === $id): ?>
        <form method="post" class="ms-auto" action="<?= $e($url('admin.user.revoke', ['id' => $row['id']])) ?>">
          <?= $csrf() ?><input type="hidden" name="role" value="<?= $role->id ?>"><button class="btn btn-danger btn-sm">
            <?= $t('users.take') ?>
          </button>
        </form>
      <?php endif ?>
    </div>
  <?php endforeach ?>
</div>
<?php if ($given === []): ?>
  <div class="fs-8 text-faint mb-3"><?= $t('users.given.none') ?></div>
<?php endif ?>
<?php if ($grantable !== []): ?>
  <form method="post" class="sp-panel" action="<?= $e($url('admin.user.grant', ['id' => $row['id']])) ?>">
    <?= $csrf() ?>
    <div class="row g-3 align-items-end">
      <div class="col-md-5">
        <label class="form-label" for="u-role"><?= $t('users.role') ?></label>
        <select class="form-select" id="u-role" name="role">
          <?php foreach ($grantable as $role): ?><option value="<?= $role->id ?>"><?= $e($role->name) ?></option><?php endforeach ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="u-length"><?= $t('users.length') ?></label>
        <input class="form-control" id="u-length" name="length" placeholder="30d">
      </div>
      <div class="col-md-3">
        <button class="btn btn-solid w-100"><?= $t('users.give') ?></button>
      </div>
    </div>
    <div class="form-text"><?= $t('users.length.note') ?></div>
  </form>
<?php endif ?>
<h2 class="sp-section-title mt-4"><?= $t('users.access') ?></h2>
<div class="sp-panel d-flex flex-wrap gap-3 align-items-center">
  <div class="flex-grow-1">
    <?= $t($isLocked ? 'users.lock.is' : 'users.lock.note') ?>
    <div class="fs-8 text-faint"><?= $t('users.devices', ['count' => $devices]) ?></div>
  </div>
  <?php if ($refusal === null): ?>
    <form method="post"
      action="<?= $e($url('admin.user.lock', ['id' => $row['id']])) ?>"<?= $isLocked ? '' : ' data-confirm="' . $t('users.lock.confirm', ['name' => $name]) . '"' ?>>
      <?= $csrf() ?><input type="hidden" name="lock" value="<?= $isLocked ? '0' : '1' ?>"><button class="btn <?= $isLocked ? 'btn-sp' : 'btn-danger' ?>">
        <?= $t($isLocked ? 'users.unlock' : 'users.lock') ?>
      </button>
    </form>
  <?php else: ?>
    <span class="fs-8 text-faint"><i class="bi bi-lock-fill"></i> <?= $t($refusal) ?></span>
  <?php endif ?>
</div>
