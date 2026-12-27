<?php defined('SP_ROOT') || exit; ?>
<!doctype html>
<html lang="<?= $e($locale) ?>" data-bs-theme="dark" class="<?= $e($layout->htmlClass()) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $title === '' ? '' : $e($title) . ' · ' ?><?= $e($community) ?></title>
  <?php if ($site['logo'] !== ''): ?><link rel="icon" href="<?= $e($asset($site['logo'])) ?>"><?php endif ?>
  <link rel="stylesheet" href="<?= $e($asset('assets/vendor/bootstrap/bootstrap.min.css')) ?>">
  <link rel="stylesheet" href="<?= $e($asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
  <link rel="stylesheet" href="<?= $e($asset('assets/css/fonts.css')) ?>">
  <link rel="stylesheet" href="<?= $e($asset('assets/css/panel.css')) ?>">
  <link rel="stylesheet" href="<?= $e($asset('assets/css/pages.css')) ?>">
<?php foreach ([...$chrome->styles(), ...($styles ?? [])] as $style): ?>
  <link rel="stylesheet" href="<?= $e($asset($style)) ?>">
<?php endforeach ?>
  <link rel="stylesheet" href="<?= $e($themeUrl) ?>">
  <script src="<?= $e($asset('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>" defer></script>
  <script src="<?= $e($asset('assets/js/panel.js')) ?>" defer></script>
<?php foreach ($scripts ?? [] as $script): ?>
  <script src="<?= $e($asset($script)) ?>" defer></script>
<?php endforeach ?>
</head>
<body>
<?= $v->partial('partials/topbar', ['active' => $active ?? '']) ?>
<?= $v->partial('partials/sidenav', ['active' => $active ?? '']) ?>
<main class="sp-container py-4">
<?= $v->content() ?>
</main>
<?= $v->partial('partials/footer') ?>
<?php if ($flash !== null): ?>
<div class="sp-toast-stack" role="status"><div class="sp-toast tone-<?= $e($flash['tone']) ?>" data-toast><?= $e($flash['message']) ?></div></div>
<?php endif ?>
</body>
</html>
