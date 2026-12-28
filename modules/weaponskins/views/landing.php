<?php defined('SP_ROOT') || exit ?>
<section class="sp-shell">
  <div class="sp-shell-body">
    <div class="row g-4 align-items-center">
      <div class="col-lg-4">
        <span class="sp-eyebrow"><?= $t('weaponskins.changer') ?></span>
        <h2 class="sp-title"><?= $t('weaponskins.landing.title') ?></h2>
        <p class="text-muted2 mt-2 mb-3"><?= $t('weaponskins.landing.text') ?></p>
        <a class="btn btn-primary" href="<?= $e($url('weaponskins.index')) ?>">
          <i class="bi bi-crosshair me-1"></i><?= $t('weaponskins.landing.open') ?>
        </a>
        <div class="fs-8 text-faint mt-2"><?= $t('weaponskins.landing.game') ?></div>
      </div>
      <div class="col-lg-8">
        <div class="sp-grid">
          <?php foreach ($tiles as ['item' => $item, 'finish' => $f]): ?>
            <div class="sp-tile rarity static r-<?= $f['rarity'] ?>">
              <?= $v->partial('weaponskins::tile', [
                'image' => $f['image'],
                'type' => $item['name'],
                'name' => $f['name'] . ($f['phase'] === '' ? '' : " · $f[phase]"),
              ]) ?>
            </div>
          <?php endforeach ?>
        </div>
      </div>
    </div>
  </div>
</section>
