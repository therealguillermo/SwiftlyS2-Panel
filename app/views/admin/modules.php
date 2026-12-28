<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/admin', ['title' => $t('admin.modules'), 'active' => 'admin.modules']);
?>
<div class="d-flex flex-column gap-2">
  <?= $v->partial('partials/modules', ['modules' => $modules]) ?>
  <?php foreach ($invalid as $folder => $reason): ?>
    <div class="sp-callout tone-danger">
      <i class="bi bi-x-octagon-fill"></i>
      <div><strong class="mono">modules/<?= $e($folder) ?></strong> <?= $t($reason) ?></div>
    </div>
  <?php endforeach ?>
  <?php if ($modules === [] && $invalid === []): ?>
    <div class="sp-empty"><i class="bi bi-puzzle"></i><?= $t('modules.none') ?></div>
  <?php endif ?>
</div>
<div class="fs-8 text-faint mt-3"><?= $t('modules.upload') ?></div>
