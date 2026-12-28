<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/admin', ['title' => $t('admin.settings'), 'active' => 'admin.settings']);
?>
<form method="post" class="sp-panel" action="<?= $e($url('admin.settings.save')) ?>">
  <?= $csrf() ?>
  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label" for="s-name"><?= $t('settings.community') ?></label>
      <input class="form-control" id="s-name" name="community" maxlength="48" required value="<?= $e($name) ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label" for="s-tz"><?= $t('settings.timezone') ?></label>
      <select class="form-select" id="s-tz" name="time_zone">
        <?php foreach ($timeZones as $zone): ?>
          <option<?= $zone === $timeZone ? ' selected' : '' ?>><?= $e($zone) ?></option>
        <?php endforeach ?>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label" for="s-lang"><?= $t('settings.language') ?></label>
      <select class="form-select" id="s-lang" name="locale">
        <?php foreach ($locales as $code => $label): ?>
          <option value="<?= $e($code) ?>"<?= $code === $defaultLocale ? ' selected' : '' ?>><?= $e($label) ?></option>
        <?php endforeach ?>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label" for="s-steam"><?= $t('settings.steam') ?></label>
      <input class="form-control mono" type="password" id="s-steam" name="steam_key" maxlength="32" autocomplete="off"
        placeholder="<?= $hasSteamKey ? '••••••••' : '' ?>">
      <div class="form-text">
        <?= $t('settings.steam.note') ?>
        <a href="https://steamcommunity.com/dev/apikey" target="_blank" rel="noopener">steamcommunity.com/dev/apikey</a>
      </div>
      <?php if ($hasSteamKey): ?>
        <label class="fs-8 text-faint mt-1">
          <input class="form-check-input me-1" type="checkbox" name="steam_key_remove" value="1"><?= $t('settings.steam.remove') ?>
        </label>
      <?php endif ?>
    </div>
    <div class="col-12 text-end">
      <button class="btn btn-solid"><?= $t('settings.save') ?></button>
    </div>
  </div>
</form>
<h2 class="sp-section-title mt-4"><?= $t('tasks.title') ?> <small><?= $t($isExternal ? 'tasks.cron' : 'tasks.visitors') ?></small></h2>
<div class="sp-table-wrap">
  <table class="sp-table compact">
    <thead>
      <tr>
        <th><?= $t('tasks.task') ?></th>
        <th><?= $t('tasks.every') ?></th>
        <th><?= $t('tasks.last') ?></th>
        <th><?= $t('tasks.status') ?></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($tasks as $id => $task): ?>
        <tr>
          <td class="mono fs-7"><?= $e($id) ?></td>
          <td><?= $fmt->span($task['seconds'] * 1000) ?></td>
          <td class="fs-7 text-muted2">
            <?= $task['at'] === null ? $t('tasks.never') : $fmt->utc($task['at']) ?>
          </td>
          <td>
            <?php if ($task['status'] !== null): ?>
              <span class="sp-pill tone-<?= $task['status'] === 'ok' ? 'success' : 'caution' ?>"><?= $e($task['status']) ?></span>
            <?php endif ?>
          </td>
        </tr>
      <?php endforeach ?>
    </tbody>
  </table>
</div>
<div class="sp-panel mt-3">
  <div class="mb-2"><?= $t('tasks.setup') ?></div>
  <div class="mono fs-8 text-break text-muted2">
    curl -s "<?= $e($cronUrl) ?>"
    <button type="button" class="sp-copy" data-copy="curl -s &quot;<?= $e($cronUrl) ?>&quot;" aria-label="<?= $t('player.copy') ?>">
      <i class="bi bi-copy"></i>
    </button>
  </div>
</div>
