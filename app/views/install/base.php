<?php defined('SP_ROOT') || exit ?>
<!doctype html>
<html lang="<?= $e($locale) ?>" data-bs-theme="dark">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $t('install.tab') ?></title>
    <?php foreach (['vendor/bootstrap/bootstrap.min.css', 'vendor/bootstrap-icons/bootstrap-icons.min.css', 'css/fonts.css', 'css/panel.css'] as $file): ?>
      <link rel="stylesheet" href="<?= $e("$base/assets/$file") ?>">
    <?php endforeach ?>
  </head>
  <body>
    <main class="sp-container py-5">
      <section class="sp-shell">
        <div class="sp-shell-head">
          <div><span class="sp-eyebrow">SwiftlyS2 Panel</span><h1 class="sp-title"><?= $e($title) ?></h1></div>
        </div>
        <div class="sp-rule"></div>
        <div class="sp-shell-body"><?= $v->content() ?></div>
      </section>
    </main>
  </body>
</html>
