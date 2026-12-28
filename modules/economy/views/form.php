<?php defined('SP_ROOT') || exit ?>
<form method="post" class="sp-panel" action="<?= $e($url('economy.change')) ?>">
  <?= $csrf() ?>
  <?php if ($steamId !== null): ?>
    <input type="hidden" name="from" value="player">
    <input type="hidden" name="steamid" value="<?= $steamId ?>">
  <?php endif ?>
  <h2 class="sp-section-title"><?= $t('economy.change') ?></h2>
  <div class="row g-3 align-items-end">
    <?php if ($steamId === null): ?>
      <div class="col-md-5">
        <label class="form-label" for="w-steamid">SteamID</label>
        <input class="form-control mono" id="w-steamid" name="steamid" required maxlength="64" placeholder="76561198…, [U:1:…]">
      </div>
    <?php endif ?>
    <div class="col-6 col-md">
      <label class="form-label" for="w-wallet"><?= $t('economy.wallet') ?></label>
      <select class="form-select" id="w-wallet" name="wallet">
        <?php foreach ($kinds as $kind): ?><option><?= $e($kind) ?></option><?php endforeach ?>
      </select>
    </div>
    <div class="col-6 col-md">
      <label class="form-label" for="w-amount"><?= $t('economy.amount') ?></label>
      <input class="form-control mono" id="w-amount" name="amount" required inputmode="decimal" maxlength="14" placeholder="500">
    </div>
    <div class="col-auto d-flex gap-2">
      <button class="btn btn-solid" name="do" value="add"><?= $t('economy.add') ?></button>
      <button class="btn btn-danger" name="do" value="take"><?= $t('economy.take') ?></button>
    </div>
  </div>
  <div class="form-text mt-2"><?= $t('economy.note') ?></div>
</form>
