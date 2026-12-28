<?php defined('SP_ROOT') || exit ?>
<?php if ($steamId === null): ?>
  <div class="sp-panel fs-8 text-muted2"><?= $t('shop.browse') ?></div>
<?php else: ?>
  <div class="sp-panel team tone-<?= $wait === null ? 'success' : 'caution' ?> fs-8">
    <?= $wait === null ? $t('shop.ready') : $t("shop.no.$wait->reason") ?>
  </div>
<?php endif ?>
