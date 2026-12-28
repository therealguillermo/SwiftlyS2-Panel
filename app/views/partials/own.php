<?php defined('SP_ROOT') || exit ?>
<section class="sp-shell h-100">
  <div class="sp-shell-head">
    <div>
      <h2 class="sp-title">
        <?php if ($page['icon'] !== ''): ?><i class="bi bi-<?= $e($page['icon']) ?> me-2 text-accent"></i><?php endif ?><?= $e($page['title']) ?>
      </h2>
    </div>
  </div>
  <div class="sp-rule"></div>
  <div class="sp-shell-body sp-prose"><?= $body ?></div>
</section>
