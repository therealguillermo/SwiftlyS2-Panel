<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/public', ['title' => $t('account.title')]);
?>
<section class="sp-shell">
  <div class="sp-shell-head">
    <div><span class="sp-eyebrow"><?= $e($user->name) ?></span><h1 class="sp-title"><?= $t('account.title') ?></h1></div>
  </div>
  <div class="sp-rule"></div>
  <div class="sp-shell-body">
    <div class="row g-4">
      <?php if ($user->can('profile.edit')): ?>
        <div class="col-lg-5">
          <h2 class="sp-section-title"><?= $t('account.preferences') ?></h2>
          <form method="post" class="sp-panel" action="<?= $e($url('account.save')) ?>">
            <?= $csrf() ?>
            <?php if (count($locales) > 1): ?>
              <label class="form-label" for="a-lang"><?= $t('account.language') ?></label>
              <select class="form-select mb-3" id="a-lang" name="locale">
                <option value=""><?= $t('account.language.site') ?></option>
                <?php foreach ($locales as $code => $label): ?>
                  <option value="<?= $e($code) ?>"<?= $code === $ownLocale ? ' selected' : '' ?>><?= $e($label) ?></option>
                <?php endforeach ?>
              </select>
            <?php endif ?>
            <label class="d-flex gap-2">
              <input class="form-check-input mt-1" type="checkbox" name="private" value="1"<?= $isPrivate ? ' checked' : '' ?>>
              <span><?= $t('account.private') ?><span class="d-block fs-8 text-faint"><?= $t('account.private.note') ?></span></span>
            </label>
            <div class="text-end mt-3">
              <button class="btn btn-solid"><?= $t('account.save') ?></button>
            </div>
          </form>
        </div>
      <?php endif ?>
      <div class="col-lg-7">
        <h2 class="sp-section-title"><?= $t('account.devices') ?></h2>
        <?php if ($devices === []): ?>
          <div class="sp-empty"><i class="bi bi-laptop"></i><?= $t('account.devices.none') ?></div>
        <?php else: ?>
          <div class="sp-rows">
            <?php foreach ($devices as $d): ?>
              <div class="sp-row flex-wrap">
                <i class="bi bi-laptop"></i>
                <div class="min-w-0 flex-grow-1">
                  <div class="text-break fs-7"><?= $e($d['user_agent'] ?: '—') ?></div>
                  <div class="fs-8 text-faint">
                    <?= $d['id'] === $current ? $t('account.device.this') . ' · ' : '' ?>
                    <?= $t('account.device.seen', ['date' => $fmt->utc((string) $d['last_seen_at'])]) ?>
                    · <?= $e($d['ip']) ?>
                  </div>
                </div>
                <form method="post" action="<?= $e($url('account.forget')) ?>">
                  <?= $csrf() ?><input type="hidden" name="device" value="<?= $e($d['id']) ?>"><button class="btn btn-sp btn-sm">
                    <?= $t('auth.signout') ?>
                  </button>
                </form>
              </div>
            <?php endforeach ?>
          </div>
          <form method="post" class="text-end mt-3" action="<?= $e($url('account.forget')) ?>">
            <?= $csrf() ?><button class="btn btn-danger btn-sm"><?= $t('account.devices.all') ?></button>
          </form>
        <?php endif ?>
        <div class="fs-8 text-faint mt-2"><?= $t('account.devices.note') ?></div>
      </div>
    </div>
  </div>
</section>
