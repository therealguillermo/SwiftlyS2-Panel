<?php

defined('SP_ROOT') || exit;

$v->extend('install/base', ['title' => $t('install.title')]);
?>
<?php if ($error !== null): ?>
  <div class="sp-callout tone-danger mb-4" role="alert">
    <i class="bi bi-x-octagon-fill"></i>
    <div><?= $e($error) ?></div>
  </div>
<?php endif ?>
<div class="row g-4">
  <div class="col-lg-4">
    <h2 class="sp-section-title"><?= $t('install.requirements') ?></h2>
    <div class="sp-panel">
      <?php foreach ($requirements as $r): ?>
        <div class="d-flex gap-2 py-1 fs-7">
          <i class="bi bi-<?= $r['ok'] ? 'check-circle-fill text-success2' : ($r['required'] ? 'x-octagon-fill text-danger2' : 'dash-circle text-faint') ?>"></i>
          <span><?= $t($r['what']) ?></span>
        </div>
      <?php endforeach ?>
    </div>
  </div>
  <div class="col-lg-8">
    <form method="post" class="sp-panel">
      <input type="hidden" name="_token" value="<?= $e($token) ?>">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label" for="community"><?= $t('install.community') ?></label>
          <input class="form-control" id="community" name="community" maxlength="48" required value="<?= $e($form['community']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label" for="owner"><?= $t('install.owner') ?></label>
          <input class="form-control mono" id="owner" name="owner" required placeholder="76561198…" value="<?= $e($form['owner']) ?>">
          <div class="form-text"><?= $t('install.owner.note') ?></div>
        </div>
        <div class="col-12">
          <label class="form-label" for="url"><?= $t('install.url') ?></label>
          <input class="form-control mono" id="url" name="url" type="url" required value="<?= $e($form['url']) ?>">
          <div class="form-text"><?= $t('install.url.note') ?></div>
        </div>
        <div class="col-12">
          <label class="form-label" for="database"><?= $t('install.database') ?></label>
          <input class="form-control mono" id="database" name="database" required autocomplete="off"
            placeholder="mysql://user:password@localhost:3306/panel" value="<?= $e($form['database']) ?>">
          <div class="form-text"><?= $t('install.database.note') ?></div>
        </div>
        <div class="col-12">
          <label class="form-label" for="plugins"><?= $t('install.plugins') ?></label>
          <textarea class="form-control mono" id="plugins" name="plugins" rows="8" autocomplete="off"
            placeholder="<?= $t('install.plugins.paste') ?>"><?= $e($form['plugins']) ?></textarea>
          <div class="form-text"><?= $t('install.plugins.note') ?></div>
        </div>
        <div class="col-12">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="rewrite" name="rewrite" value="1"<?= $form['rewrite'] ? ' checked' : '' ?>><label
              class="form-check-label" for="rewrite">
              <?= $t('install.rewrite') ?>
            </label>
          </div>
        </div>
        <div class="col-12 text-end">
          <button class="btn btn-solid"><?= $t('install.title') ?></button>
        </div>
      </div>
    </form>
  </div>
</div>
