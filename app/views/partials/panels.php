<?php defined('SP_ROOT') || exit; ?>
<div class="row g-4">
<?php foreach ($panels as [$panel, $span]): ?>
  <div class="col-12<?= $span < 12 ? " col-xl-$span" : '' ?>"><?= $chrome->render($panel) ?></div>
<?php endforeach ?>
</div>
