<?php defined('SP_ROOT') || exit ?>
<section class="sp-shell">
  <div class="sp-shell-body">
    <div class="row g-4 align-items-center">
      <div class="col-lg-4">
        <span class="sp-eyebrow"><?= $t('shop.shop') ?></span>
        <h2 class="sp-title"><?= $t('shop.landing.title') ?></h2>
        <p class="text-muted2 mt-2 mb-2"><?= $t('shop.landing.text', ['items' => $count, 'categories' => $categories]) ?></p>
        <?php if ($rewards !== []): ?>
          <div class="d-flex flex-wrap gap-1 mb-3">
            <?php foreach ($rewards as $for => $amount): ?>
              <span class="sp-chip"><?= $t("shop.earn.$for") ?> <b class="text-gold">+<?= $amount ?></b></span>
            <?php endforeach ?>
          </div>
        <?php endif ?>
        <a class="btn btn-primary mt-1" href="<?= $e($url('shop.index')) ?>">
          <i class="bi bi-bag-fill me-1"></i><?= $t('shop.landing.open') ?>
        </a>
        <div class="fs-8 text-faint mt-2"><?= $t('shop.landing.game') ?></div>
      </div>
      <div class="col-lg-8">
        <div class="sp-grid shop-grid">
          <?php foreach ($items as $item) { echo $v->partial('shop::tile', ['item' => $item, 'look' => $look]); } ?>
        </div>
      </div>
    </div>
  </div>
</section>
