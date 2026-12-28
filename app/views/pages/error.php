<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/public', ['title' => (string) $status]);
?>
<section class="sp-shell">
  <div class="sp-shell-body">
    <div class="sp-empty">
      <i class="bi bi-<?= $status === 403 ? 'shield-lock-fill' : 'compass' ?>"></i>
      <h1 class="sp-display fs-4 text-body mb-2"><?= $e($message) ?></h1>
      <?php if ($permission !== null): ?>
        <p class="mb-3"><?= $t('error.needs') ?> <span class="mono"><?= $e($permission) ?></span></p>
      <?php endif ?>
      <?php if ($status === 403 && $user->isGuest()): ?>
        <a class="btn btn-steam" href="<?= $e($url('auth.steam')) ?>"><i class="bi bi-steam me-1"></i><?= $t('auth.signin') ?></a>
      <?php else: ?>
        <a class="btn btn-primary" href="<?= $e($url('home')) ?>"><?= $t('error.home') ?></a>
      <?php endif ?>
    </div>
  </div>
</section>
