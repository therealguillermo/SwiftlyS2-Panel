<?php

defined('SP_ROOT') || exit;

$isShort ??= false;
?>
<div class="row g-3">
  <?php foreach ($tiers as $tier): $shown = $isShort ? array_slice($tier['features'], 0, 5) : $tier['features'] ?>
    <div class="col-md-6 col-xl-4">
      <div class="sp-panel team tone-<?= $tier['tone'] ?> h-100 d-flex gap-3">
        <i class="bi bi-gem fs-1 text-hue"></i>
        <div class="min-w-0">
          <h3 class="sp-display fs-4 mb-0"><?= $e($tier['name']) ?></h3>
          <div class="fs-8 text-faint">
            <?= $tier['members'] === 1 ? $t('vipcore.member') : $t('vipcore.members', ['count' => $tier['members']]) ?>
          </div>
          <?php if ($tier['text'] !== ''): ?><p class="fs-7 text-muted2 mt-2 mb-0"><?= $e($tier['text']) ?></p><?php endif ?>
          <?php if ($shown !== []): ?>
            <div class="d-flex flex-wrap gap-1 mt-2">
              <?php foreach ($shown as $feature): ?><span class="sp-chip"><?= $e($feature) ?></span><?php endforeach ?>
              <?php if (count($shown) < count($tier['features'])): ?>
                <span class="fs-8 text-faint align-self-center">
                  <?= $t('vipcore.features', ['count' => count($tier['features']) - count($shown)]) ?>
                </span>
              <?php endif ?>
            </div>
          <?php endif ?>
        </div>
      </div>
    </div>
  <?php endforeach ?>
</div>
<?php if ($isShort): ?>
  <div class="mt-3">
    <a class="btn btn-sp btn-sm" href="<?= $e($url('vipcore.index')) ?>"><?= $t('vipcore.more') ?> <i class="bi bi-chevron-right"></i></a>
  </div>
<?php endif ?>
