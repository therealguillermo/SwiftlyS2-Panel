<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/admin', ['title' => $t('admins.admins'), 'active' => 'admins.list']);

$list = $access->exclusions();
?>
<?= $v->partial('admins::admin-tabs', ['tab' => 'exclusions']) ?>
<div class="sp-callout mb-3">
  <i class="bi bi-shield-shaded"></i>
  <div><?= $t('admins.exclusions.note') ?></div>
</div>
<?php if ($mayExclude): ?>
  <form method="post" class="input-group mb-3 admins-form" action="<?= $e($url('admins.exclusions.add')) ?>">
    <?= $csrf() ?>
    <input class="form-control mono" name="steamid" required maxlength="64" placeholder="76561198…, STEAM_0:1:…, [U:1:…]"
      aria-label="SteamID">
    <button class="btn btn-primary"><?= $t('admins.exclusions.add') ?></button>
  </form>
<?php endif ?>
<div class="sp-rows">
  <?php foreach ($list as $x): ?>
    <div class="sp-row">
      <?= $v->partial('partials/player', ['steamId' => $x['steamId'], 'name' => $x['name'], 'sub' => $x['steamId']]) ?>
      <span class="end fs-8 text-faint">
        <?= $t('admins.exclusions.by', ['admin' => $x['admin'], 'span' => $fmt->since($x['createdAt'])]) ?>
      </span>
      <?php if ($mayExclude): ?>
        <form method="post" action="<?= $e($url('admins.exclusions.remove')) ?>">
          <?= $csrf() ?><input type="hidden" name="steamid" value="<?= $e($x['steamId']) ?>"><button class="btn btn-danger btn-sm">
            <?= $t('admins.edit.remove') ?>
          </button>
        </form>
      <?php endif ?>
    </div>
  <?php endforeach ?>
</div>
<?php if ($list === []): ?>
  <div class="sp-empty"><i class="bi bi-shield"></i><?= $t('admins.exclusions.none') ?></div>
<?php endif ?>
