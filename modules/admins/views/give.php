<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/public', ['title' => $t("admins.give.$list"), 'active' => 'admins.bans']);
?>
<section class="sp-shell">
  <div class="sp-shell-head">
    <div><span class="sp-eyebrow"><?= $t('admins.punishments') ?></span><h1 class="sp-title"><?= $t("admins.give.$list") ?></h1></div>
    <a class="btn btn-sp btn-sm" href="<?= $e($url("admins.$list")) ?>"><i class="bi bi-chevron-left"></i> <?= $t("admins.$list") ?></a>
  </div>
  <div class="sp-rule"></div>
  <div class="sp-shell-body">
    <form method="post" class="admins-form" action="<?= $e($url("admins.$list.store")) ?>">
      <?= $csrf() ?>
      <?php if ($refused !== null): ?>
        <div class="sp-callout tone-danger mb-3" role="alert">
          <i class="bi bi-exclamation-triangle-fill"></i>
          <div><?= $t($refused) ?></div>
        </div>
      <?php endif ?>
      <div class="row g-3">
        <?php if ($list === 'comms'): ?>
          <div class="col-12">
            <span class="form-label d-block"><?= $t('admins.give.kind') ?></span>
            <div class="d-flex flex-wrap gap-2">
              <?php foreach (Modules\Admins\Punishments::KINDS as $kind): ?>
                <input type="radio" class="btn-check" name="kind" id="kind-<?= $kind ?>"
                  value="<?= $kind ?>"<?= $entered['kind'] === $kind ? ' checked' : '' ?>>
                <label class="btn btn-sp btn-sm" for="kind-<?= $kind ?>"><?= $t("admins.kind.$kind") ?></label>
              <?php endforeach ?>
            </div>
          </div>
        <?php endif ?>
        <div class="col-12">
          <label class="form-label" for="g-target"><?= $t('admins.give.target') ?></label>
          <input class="form-control mono" id="g-target" name="target" required maxlength="64"
            value="<?= $e($entered['target']) ?>" placeholder="76561198…, STEAM_0:1:…, [U:1:…], 88.106.12.9">
          <div class="form-text">
            <?= $t('admins.give.target.note') ?><?php if ($list === 'bans' && $mayGlobal): ?> <?= $t('admins.give.target.global') ?><?php endif ?>
          </div>
        </div>
        <div class="col-12">
          <label class="form-label" for="g-reason"><?= $t('admins.reason') ?></label>
          <input class="form-control" id="g-reason" name="reason" required maxlength="255" list="admins-reasons"
            value="<?= $e($entered['reason']) ?>">
          <datalist id="admins-reasons">
            <?php foreach ($reasons as $reason): ?><option value="<?= $e($reason) ?>"></option><?php endforeach ?>
          </datalist>
        </div>
        <div class="col-sm-5">
          <label class="form-label" for="g-length"><?= $t('admins.length') ?></label>
          <input class="form-control mono" id="g-length" name="length" required maxlength="32" list="admins-lengths"
            value="<?= $e($entered['length']) ?>">
          <?= $v->partial('admins::lengths') ?>
          <div class="form-text"><?= $t('admins.give.length.note') ?></div>
        </div>
        <div class="col-sm-7">
          <label class="form-label" for="g-server"><?= $t('admins.give.where') ?></label>
          <select class="form-select" id="g-server" name="server" required>
            <option value=""><?= $t('admins.give.choose') ?></option>
            <?php if ($mayGlobal): ?>
              <option value="*"<?= $entered['server'] === '*' ? ' selected' : '' ?>><?= $t('admins.scope.global') ?></option>
            <?php endif ?>
            <?php foreach ($servers as $guid => $name): ?>
              <option value="<?= $e($guid) ?>"<?= $entered['server'] === (string) $guid || (!$mayGlobal && count($servers) === 1) ? ' selected' : '' ?>>
                <?= $e($name) ?>
              </option>
            <?php endforeach ?>
          </select>
        </div>
      </div>
      <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center mt-4">
        <span class="fs-8 text-faint"><?= $t('admins.give.when') ?></span>
        <button class="btn btn-<?= $list === 'bans' ? 'danger' : 'solid' ?>"><?= $t("admins.give.save.$list") ?></button>
      </div>
    </form>
  </div>
</section>
