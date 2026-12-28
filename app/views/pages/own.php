<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/public', ['title' => $page['title'], 'active' => "page.$page[id]"]);
?>
<section class="sp-shell">
  <div class="sp-shell-head">
    <div><span class="sp-eyebrow"><?= $e($community) ?></span><h1 class="sp-title"><?= $e($page['title']) ?></h1></div>
  </div>
  <div class="sp-rule"></div>
  <div class="sp-shell-body sp-prose"><?= $body ?></div>
</section>
