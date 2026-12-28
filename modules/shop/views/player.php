<?php defined('SP_ROOT') || exit ?>
<div class="sp-kpi tone-gold mb-3">
  <i class="bi bi-coin"></i>
  <div class="sp-stat">
    <span class="sp-stat-value"><?= App\Core\Support\Money::format($credits) ?></span>
    <span class="sp-stat-label"><?= $e($rules->wallet) ?></span>
  </div>
</div>
<?php if ($wait !== null): ?>
  <div class="sp-callout tone-caution mb-3">
    <i class="bi bi-controller"></i>
    <div><?= $t($wait) ?></div>
  </div>
<?php endif ?>
<div class="row g-3 mb-3">
  <?php if ($user->can('shop.credits.manage')): ?>
    <div class="col-md-6">
      <form method="post" class="sp-panel h-100" action="<?= $e($url('shop.adjust')) ?>">
        <?= $csrf() ?><input type="hidden" name="steamid" value="<?= $steamId ?>">
        <h2 class="sp-section-title"><?= $t('shop.staff.credits') ?></h2>
        <div class="d-flex gap-2">
          <input class="form-control mono" name="credits" required inputmode="numeric" maxlength="9" placeholder="500"
            aria-label="<?= $t('shop.gift.amount') ?>">
          <button class="btn btn-solid" name="do" value="give"><?= $t('shop.staff.give') ?></button>
          <button class="btn btn-danger" name="do" value="remove"<?= $wait === null ? '' : ' disabled' ?>>
            <?= $t('shop.staff.remove') ?>
          </button>
        </div>
      </form>
    </div>
  <?php endif ?>
  <?php if ($user->can('shop.items.manage')): ?>
    <div class="col-md-6">
      <form method="post" class="sp-panel h-100" action="<?= $e($url('shop.grant')) ?>">
        <?= $csrf() ?><input type="hidden" name="steamid" value="<?= $steamId ?>">
        <h2 class="sp-section-title"><?= $t('shop.staff.item') ?></h2>
        <div class="d-flex gap-2">
          <select class="form-select" name="id" aria-label="<?= $t('shop.staff.item') ?>">
            <?php foreach ($items as $item): if (!$item->isKept() || isset($owned[$item->id])) { continue; } ?>
              <option value="<?= $e($item->id) ?>"><?= $e("$item->category: $item->name") ?></option>
            <?php endforeach ?>
          </select>
          <button class="btn btn-solid"<?= $wait === null ? '' : ' disabled' ?>><?= $t('shop.staff.grant') ?></button>
        </div>
        <div class="form-text"><?= $t('shop.staff.grant.note') ?></div>
      </form>
    </div>
  <?php endif ?>
</div>
<h2 class="sp-section-title"><?= $t('shop.inventory') ?></h2>
<div class="sp-rows mb-3">
  <?php foreach ($owned as $id => $has): $item = $items[$id] ?? null ?>
    <div class="sp-row">
      <div class="min-w-0">
        <span class="sp-display"><?= $e($item->name ?? $id) ?></span>
        <div class="fs-8 text-faint mono"><?= $e($id) ?></div>
      </div>
      <div class="end d-flex flex-wrap gap-1 justify-content-end align-items-center">
        <?= $v->partial('shop::state', ['has' => $has, 'item' => $item]) ?>
        <?php if ($wait === null && $user->can('shop.items.manage')): ?>
          <form method="post" data-confirm="<?= $t('shop.staff.revoke.confirm', ['item' => $item->name ?? (string) $id]) ?>"
            action="<?= $e($url('shop.grant')) ?>">
            <?= $csrf() ?><input type="hidden" name="steamid" value="<?= $steamId ?>"><input type="hidden" name="id" value="<?= $e($id) ?>"><button
              class="btn btn-danger btn-sm" name="do" value="revoke">
              <?= $t('shop.staff.revoke') ?>
            </button>
          </form>
        <?php endif ?>
      </div>
    </div>
  <?php endforeach ?>
</div>
<?php if ($owned === []): ?>
  <div class="sp-panel empty mb-3"><?= $t('shop.nothing.player') ?></div>
<?php endif ?>
<?php if ($user->can('shop.ledger.view')): ?>
  <h2 class="sp-section-title"><?= $t('shop.history') ?></h2>
  <?= $v->partial('shop::entries', ['entries' => $entries, 'isKept' => $isKept]) ?>
<?php endif ?>
