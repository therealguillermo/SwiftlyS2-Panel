<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/admin', ['title' => $t($manifest->name), 'active' => 'admin.modules']);
?>
<form method="post" action="<?= $e($url('admin.modules.settings.save', ['id' => $manifest->id])) ?>" class="sp-panel">
  <?= $csrf() ?>
  <div class="row g-3">
    <?php foreach ($manifest->connections as $key => $c): ?>
      <div class="col-md-6">
        <label class="form-label" for="c-<?= $e($key) ?>"><?= $t($c['label']) ?></label>
        <select class="form-select" id="c-<?= $e($key) ?>" name="c[<?= $e($key) ?>]">
          <?php foreach ($connections as $name): ?>
            <option<?= $name === $settings->connectionName($key) ? ' selected' : '' ?>><?= $e($name) ?></option>
          <?php endforeach ?>
        </select>
      </div>
    <?php endforeach ?>
    <?php foreach ($manifest->settings as $key => $spec):
      $value = $settings->get($key);
      $id = 's-' . $key;
      ?>
      <div class="col-md-6">
        <?php if ($spec['type'] === 'bool'): ?>
          <div class="form-check form-switch mt-4">
            <input class="form-check-input" type="checkbox" role="switch" id="<?= $e($id) ?>" name="s[<?= $e($key) ?>]"
              value="1"<?= $value ? ' checked' : '' ?>><label class="form-check-label" for="<?= $e($id) ?>">
              <?= $t($spec['label']) ?>
            </label>
          </div>
        <?php else: ?>
          <label class="form-label" for="<?= $e($id) ?>"><?= $t($spec['label']) ?></label>
          <?php if ($spec['type'] === 'json'): ?>
            <textarea class="form-control mono" rows="6" id="<?= $e($id) ?>" name="s[<?= $e($key) ?>]"><?= $e(json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></textarea>
          <?php else: ?>
            <input class="form-control<?= isset($errors[$key]) ? ' is-invalid' : '' ?>" id="<?= $e($id) ?>"
              name="s[<?= $e($key) ?>]"
              value="<?= $e($value) ?>"<?= $spec['type'] === 'int' ? ' inputmode="numeric"' : '' ?>>
          <?php endif ?>
        <?php endif ?>
        <?php if ($spec['help'] !== ''): ?>
          <div class="form-text"><?= $t($spec['help']) ?></div>
        <?php endif ?>
        <?php if (isset($errors[$key])): ?>
          <div class="fs-8 text-danger2 mt-1"><?= $t($errors[$key]) ?></div>
        <?php endif ?>
      </div>
    <?php endforeach ?>
    <div class="col-12 d-flex justify-content-end gap-2">
      <a class="btn btn-ghost" href="<?= $e($url('admin.modules')) ?>"><?= $t('action.cancel') ?></a>
      <button class="btn btn-solid"><?= $t('settings.save') ?></button>
    </div>
  </div>
</form>
