<?php defined('SP_ROOT') || exit; $v->extend('layouts/public', ['active' => 'home']) ?>
<div class="row g-4">
<?php foreach ($panels as [$panel, $span]): ?>
  <div class="col-12<?= $span < 12 ? " col-xl-$span" : '' ?>"><?= ($panel->render)() ?></div>
<?php endforeach ?>
</div>
