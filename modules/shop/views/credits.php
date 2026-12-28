<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/public', ['title' => $t('shop.credits'), 'active' => 'shop.index']);
?>
<section class="sp-shell">
  <?= $v->partial('shop::head', [
    'title' => $t('shop.credits'),
    'tab' => 'credits',
    'steamId' => $steamId,
    'balance' => $balance,
    'owned' => $owned,
    'allowsGifts' => $allowsGifts,
  ]) ?>
  <div class="sp-shell-body">
    <?php if ($rules->allowsGifts): ?>
      <?php if ($wait !== null): ?>
        <div class="mb-3"><?= $v->partial('shop::wait', ['steamId' => $steamId, 'wait' => $wait]) ?></div>
      <?php else: ?>
        <form method="post" id="gift" class="sp-panel mb-3" data-confirm="<?= $t('shop.gift.confirm') ?>"
          action="<?= $e($url('shop.gift')) ?>">
          <?= $csrf() ?>
          <h2 class="sp-section-title"><?= $t('shop.gift') ?></h2>
          <div class="row g-3 align-items-end">
            <div class="col-md-6">
              <label class="form-label" for="g-to"><?= $t('shop.gift.to') ?></label>
              <input class="form-control mono" id="g-to" name="steamid" required maxlength="64" placeholder="SteamID">
            </div>
            <div class="col-6 col-md-3">
              <label class="form-label" for="g-credits"><?= $t('shop.gift.amount') ?></label>
              <input class="form-control mono" id="g-credits" name="credits" required inputmode="numeric" maxlength="9"
                placeholder="<?= $rules->minimumGift ?>">
            </div>
            <div class="col-auto">
              <button class="btn btn-solid"><i class="bi bi-gift-fill me-1"></i><?= $t('shop.gift') ?></button>
            </div>
          </div>
          <div class="form-text mt-2"><?= $t('shop.gift.note', ['least' => $rules->minimumGift]) ?></div>
        </form>
      <?php endif ?>
    <?php endif ?>
    <?= $v->partial('shop::entries', ['entries' => $entries, 'isKept' => $isKept]) ?>
  </div>
</section>
