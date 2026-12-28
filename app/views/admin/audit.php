<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/admin', ['title' => $t('admin.audit'), 'active' => 'admin.audit']);
?>
<?= $v->partial('partials/audit', ['rows' => $rows]) ?>
<?php if ($pages > 1): ?>
  <nav class="d-flex justify-content-between align-items-center mt-3">
    <?php if ($page > 1): ?>
    <a class="btn btn-sp btn-sm" href="<?= $e($url('admin.audit', [], ['page' => $page - 1])) ?>"><?= $t('page.newer') ?></a>
  <?php else: ?>
    <span></span>
  <?php endif ?>
    <span class="fs-8 text-faint"><?= $page ?> / <?= $pages ?></span>
    <?php if ($page < $pages): ?>
    <a class="btn btn-sp btn-sm" href="<?= $e($url('admin.audit', [], ['page' => $page + 1])) ?>"><?= $t('page.older') ?></a>
  <?php else: ?>
    <span></span>
  <?php endif ?>
  </nav>
<?php endif ?>
