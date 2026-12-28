<?php defined('SP_ROOT') || exit ?>
<!doctype html>
<html lang="<?= $e($locale) ?>" data-bs-theme="dark">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= (int) $status ?></title>
    <link rel="stylesheet" href="<?= $e($asset('assets/vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= $e($asset('assets/css/fonts.css')) ?>">
    <link rel="stylesheet" href="<?= $e($asset('assets/css/panel.css')) ?>">
  </head>
  <body>
    <main class="sp-container py-5">
      <section class="sp-shell">
        <div class="sp-shell-body"><span class="sp-eyebrow"><?= (int) $status ?></span><h1 class="sp-title"><?= $e($message) ?></h1></div>
      </section>
    </main>
  </body>
</html>
