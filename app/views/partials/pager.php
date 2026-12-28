<?php defined('SP_ROOT') || exit ?>
<?php if ($pages > 1): ?>
  <nav class="d-flex justify-content-between align-items-center mt-3">
    <?php if ($page > 1): ?>
      <a class="btn btn-sp btn-sm" href="<?= $e($url($route, $params, ['page' => $page - 1] + $query)) ?>">
        <i class="bi bi-chevron-left"></i>
      </a>
    <?php else: ?>
      <span></span>
    <?php endif ?>
    <span class="fs-8 text-faint"><?= $page ?> / <?= $pages ?></span>
    <?php if ($page < $pages): ?>
      <a class="btn btn-sp btn-sm" href="<?= $e($url($route, $params, ['page' => $page + 1] + $query)) ?>">
        <i class="bi bi-chevron-right"></i>
      </a>
    <?php else: ?>
      <span></span>
    <?php endif ?>
  </nav>
<?php endif ?>
