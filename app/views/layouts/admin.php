<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/base', [
    'title' => $title,
    'active' => 'admin',
    'styles' => ['assets/css/admin.css'],
    'scripts' => $scripts ?? [],
]);

$item = static function (App\Core\Module\NavEntry $n) use ($active, $e, $t): void {
    $isActive = $n->id === $active;
?>
  <a class="sp-side-item<?= $isActive ? ' active' : '' ?>"<?= $isActive ? ' aria-current="page"' : '' ?> href="<?= $e($n->url) ?>">
    <i class="bi bi-<?= $e($n->icon) ?>"></i>
    <?= $t($n->label) ?>
  </a>
<?php
};
?>
<section class="sp-shell">
  <div class="sp-shell-head">
    <div><span class="sp-eyebrow"><?= $t('nav.admin') ?></span><h1 class="sp-title"><?= $e($title) ?></h1></div>
    <?php if (isset($actions)): ?>
      <div class="d-flex flex-wrap gap-2 align-items-center"><?= $actions ?></div>
    <?php endif ?>
  </div>
  <div class="sp-rule"></div>
  <div class="sp-shell-body">
    <div class="sp-locker">
      <aside class="sp-side" aria-label="<?= $t('nav.admin') ?>">
        <?php foreach ($chrome->adminMenu() as $n) { $item($n); } ?>
        <?php $own = $chrome->adminModuleMenu() ?>
        <?php if ($own !== []): ?>
          <div class="sp-side-label"><?= $t('admin.modules') ?></div>
          <?php foreach ($own as $n) { $item($n); } ?>
        <?php endif ?>
      </aside>
      <div class="min-w-0"><?= $v->content() ?></div>
    </div>
  </div>
</section>
