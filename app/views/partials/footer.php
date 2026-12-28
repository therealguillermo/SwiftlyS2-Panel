<?php

defined('SP_ROOT') || exit;

$links = $chrome->footer();
?>
<footer class="sp-footer">
  <div class="sp-container py-4 d-flex flex-wrap gap-3 justify-content-between align-items-center">
    <div class="d-flex align-items-center gap-2">
      <?= $v->partial('partials/logo') ?>
      <span>
        <?php if ($site['footer'] !== ''): ?><?= $e($site['footer']) ?> <span class="text-faint">·</span> <?php endif ?><?= $t('footer.powered') ?>
        <a href="https://github.com/shmitzas/SwiftlyS2-Panel" rel="noopener">SwiftlyS2 Panel</a>
        <span class="text-faint">· v<?= $e(SP_VERSION) ?></span>
      </span>
    </div>
    <?php if ($links !== []): ?>
      <nav class="d-flex flex-wrap gap-3" aria-label="<?= $t('footer.links') ?>">
        <?php foreach ($links as $n): ?>
          <a href="<?= $e($n->url) ?>"<?= $n->opensNewTab ? ' target="_blank" rel="noopener"' : '' ?>>
            <i class="bi bi-<?= $e($n->icon) ?> me-1"></i><?= $t($n->label) ?>
          </a>
        <?php endforeach ?>
      </nav>
    <?php endif ?>
  </div>
</footer>
