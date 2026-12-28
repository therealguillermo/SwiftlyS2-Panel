<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/public', ['title' => $item->name, 'active' => 'shop.index']);

$has = $owned[$item->id] ?? null;
?>
<section class="sp-shell">
  <?= $v->partial('shop::head', [
    'title' => $item->name,
    'tab' => 'items',
    'steamId' => $steamId,
    'balance' => $balance,
    'owned' => $owned,
    'allowsGifts' => $allowsGifts,
  ]) ?>
  <div class="sp-shell-body">
    <div class="row g-4">
      <div class="col-md-5">
        <div class="shop-hero tone-<?= $look->category($item->category)['tone'] ?>">
          <?= $v->partial('shop::art', ['item' => $item, 'look' => $look]) ?>
          <div class="sp-tile-type text-muted2 mt-3"><?= $t("shop.type.$item->type") ?></div>
          <div class="sp-display fs-4"><?= $e($item->name) ?></div>
        </div>
        <div class="mt-3"><?= $v->partial('shop::wait', ['steamId' => $steamId, 'wait' => $wait]) ?></div>
      </div>
      <div class="col-md-7">
        <dl class="sp-fields mb-3">
          <dt><?= $t('shop.price') ?></dt>
          <dd><i class="bi bi-coin text-gold"></i> <?= $fmt->number($item->price) ?></dd>
          <dt><?= $t('shop.sellsfor') ?></dt>
          <dd><?= $item->isKept() && $item->canBeSold ? $fmt->number($sellPrice) : $t('shop.cannotsell') ?></dd>
          <dt><?= $t('shop.duration') ?></dt>
          <dd>
            <?= $item->type === 'Consumable' ? $t('shop.usedup') : ($item->duration > 0 ? $fmt->span($item->duration * 1000) : $t('shop.forever')) ?>
          </dd>
          <dt><?= $t('shop.teams') ?></dt>
          <dd><?= $item->team === 'Any' ? $t('shop.bothteams') : $e($item->team) ?></dd>
          <?php if ($item->permission !== ''): ?>
            <dt><?= $t('shop.requires') ?></dt>
            <dd><span class="sp-pill tone-gold"><i class="bi bi-lock-fill"></i><?= $e($item->permission) ?></span></dd>
          <?php endif ?>
          <dt><?= $t('shop.category') ?></dt>
          <dd>
            <a href="<?= $e($url('shop.index', [], ['category' => $item->category])) ?>"><?= $e($item->category) ?></a><?= $item->subcategory === '' ? '' : ' / ' . $e($item->subcategory) ?>
          </dd>
          <dt><?= $t('shop.module') ?></dt>
          <dd class="mono fs-8 text-muted2"><?= $e("$item->module · $item->id") ?></dd>
          <?php if ($has !== null): ?>
            <dt><?= $t('shop.yours') ?></dt>
            <dd class="d-flex flex-wrap gap-1"><?= $v->partial('shop::state', ['has' => $has, 'item' => $item]) ?></dd>
          <?php endif ?>
        </dl>
        <?php if ($steamId === null): ?>
          <?php if (!$item->isForWeb()): ?><span class="fs-7 text-muted2"><?= $t('shop.no.ingame') ?></span><?php endif ?>
        <?php elseif ($has !== null): ?>
          <?php if ($whyNotSell === null): ?>
            <form method="post"
              data-confirm="<?= $t('shop.sell.confirm', ['item' => $item->name, 'price' => $fmt->number($sellPrice)]) ?>"
              action="<?= $e($url('shop.sell')) ?>">
              <?= $csrf() ?><input type="hidden" name="id" value="<?= $e($item->id) ?>"><input type="hidden" name="price"
                value="<?= $sellPrice ?>"><button class="btn btn-danger">
                <i class="bi bi-cash-coin me-1"></i><?= $t('shop.sell') ?> · +<?= $fmt->number($sellPrice) ?>
              </button>
            </form>
          <?php else: ?>
            <span class="fs-7 text-muted2"><?= $t("shop.no.$whyNotSell->reason", $whyNotSell->values) ?></span>
          <?php endif ?>
        <?php elseif ($whyNotBuy === null): ?>
          <form method="post"
            data-confirm="<?= $t('shop.buy.confirm', ['item' => $item->name, 'price' => $fmt->number($item->price)]) ?>"
            action="<?= $e($url('shop.buy')) ?>">
            <?= $csrf() ?><input type="hidden" name="id" value="<?= $e($item->id) ?>"><input type="hidden" name="price"
              value="<?= $item->price ?>"><button class="btn btn-solid">
              <i class="bi bi-cart-plus-fill me-1"></i><?= $t('shop.buy') ?> · <?= $fmt->number($item->price) ?>
            </button>
          </form>
        <?php else: ?>
          <button class="btn btn-sp" disabled>
            <i class="bi bi-cart-x me-1"></i><?= $t('shop.buy') ?> · <?= $fmt->number($item->price) ?>
          </button>
          <div class="fs-7 text-muted2 mt-2"><?= $t("shop.no.$whyNotBuy->reason", $whyNotBuy->values) ?></div>
        <?php endif ?>
      </div>
    </div>
  </div>
  <div class="sp-shell-foot">
    <div>
      <a class="btn btn-sp btn-sm" href="<?= $e($url('shop.index')) ?>"><i class="bi bi-chevron-left"></i> <?= $t('shop.back') ?></a>
    </div>
  </div>
</section>
