<?php defined('SP_ROOT') || exit ?>
<a class="sp-brand" href="<?= $e($url('home')) ?>">
  <?= $v->partial('partials/logo') ?>
  <span class="lh-1">
    <span class="sp-brand-name"><?= $e($community) ?></span>
    <span class="sp-brand-sub"><?= $site['tagline'] === '' ? $t('brand.sub') : $e($site['tagline']) ?></span>
  </span>
</a>
