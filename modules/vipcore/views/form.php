<?php

defined('SP_ROOT') || exit;

$known = $groups->all();
?>
<form method="post" class="sp-panel" action="<?= $e($url('vipcore.give')) ?>">
  <?= $csrf() ?>
  <?php if ($steamId !== null): ?>
    <input type="hidden" name="from" value="player">
    <input type="hidden" name="steamid" value="<?= $steamId ?>">
  <?php endif ?>
  <h2 class="sp-section-title"><?= $t('vipcore.give') ?></h2>
  <div class="row g-3 align-items-end">
    <?php if ($steamId === null): ?>
      <div class="col-md-4">
        <label class="form-label" for="v-steamid">SteamID</label>
        <input class="form-control mono" id="v-steamid" name="steamid" required maxlength="64" placeholder="76561198…, [U:1:…]">
      </div>
    <?php endif ?>
    <div class="col-sm-4 col-md">
      <label class="form-label" for="v-group"><?= $t('vipcore.group') ?></label>
      <?php if ($known === []): ?>
        <input class="form-control" id="v-group" name="group" required maxlength="64">
      <?php else: ?>
        <select class="form-select" id="v-group" name="group">
          <?php foreach ($known as $group): ?><option><?= $e($group['name']) ?></option><?php endforeach ?>
        </select>
      <?php endif ?>
    </div>
    <div class="col-sm-4 col-md">
      <label class="form-label" for="v-server"><?= $t('vipcore.where') ?></label>
      <select class="form-select" id="v-server" name="server" required>
        <option value="0"><?= $t('vipcore.everywhere') ?></option>
        <?php foreach ($servers as $id => $address): ?><option value="<?= $id ?>"><?= $e($address) ?></option><?php endforeach ?>
      </select>
    </div>
    <div class="col-sm-4 col-md-2">
      <label class="form-label" for="v-length"><?= $t('vipcore.length') ?></label>
      <input class="form-control mono" id="v-length" name="length" required maxlength="32" placeholder="30d">
    </div>
    <div class="col-auto">
      <button class="btn btn-solid"><?= $t('vipcore.give') ?></button>
    </div>
  </div>
  <div class="form-text mt-2"><?= $t('vipcore.length.note') ?> <?= $t('vipcore.game') ?></div>
</form>
