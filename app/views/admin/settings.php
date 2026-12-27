<?php defined('SP_ROOT') || exit; $v->extend('layouts/admin', ['title' => $t('admin.settings'), 'active' => 'admin.settings']) ?>
<form method="post" class="sp-panel" action="<?= $e($url('admin.settings.save')) ?>"><?= $csrf() ?>
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="s-name"><?= $t('settings.community') ?></label><input class="form-control" id="s-name" name="community" maxlength="48" required value="<?= $e($name) ?>"></div>
    <div class="col-md-6"><label class="form-label" for="s-tz"><?= $t('settings.timezone') ?></label><select class="form-select" id="s-tz" name="time_zone"><?php foreach ($timeZones as $zone): ?><option<?= $zone === $timeZone ? ' selected' : '' ?>><?= $e($zone) ?></option><?php endforeach ?></select></div>
    <div class="col-md-6"><label class="form-label" for="s-lang"><?= $t('settings.language') ?></label><select class="form-select" id="s-lang" name="locale"><?php foreach ($locales as $code => $label): ?><option value="<?= $e($code) ?>"<?= $code === $defaultLocale ? ' selected' : '' ?>><?= $e($label) ?></option><?php endforeach ?></select></div>
    <div class="col-12 text-end"><button class="btn btn-solid"><?= $t('settings.save') ?></button></div>
  </div>
</form>
