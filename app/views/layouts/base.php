<?php

defined('SP_ROOT') || exit;

$fonts = [
    'assets/fonts/barlow-semi-condensed/barlow-semi-condensed-latin-600-normal.woff2',
    'assets/fonts/barlow-semi-condensed/barlow-semi-condensed-latin-700-normal.woff2',
    'assets/fonts/noto-sans/noto-sans-latin-wght-normal.woff2',
    'assets/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2?e34853135f9e39acf64315236852cd5a',
];
?>
<!doctype html>
<html lang="<?= $e($locale) ?>" data-bs-theme="dark" class="<?= $e($layout->htmlClass()) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $title === '' ? '' : $e($title) . ' · ' ?><?= $e($community) ?></title>
  <?php if ($site['logo'] !== ''): ?><link rel="icon" href="<?= $e($asset($site['logo'])) ?>"><?php endif ?>
<?php // The addresses the stylesheets use, or the browser would fetch the files twice
foreach ($fonts as $font): ?>
  <link rel="preload" href="<?= $e(substr($asset($font), 0, -strlen('?v=' . SP_VERSION))) ?>" as="font" type="font/woff2" crossorigin>
<?php endforeach ?>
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
<?php // Blocking, so that the menu fits before anything shows ?>
  <script src="<?= $e($asset('assets/js/panel.js')) ?>" defer blocking="render"></script>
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
