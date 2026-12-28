<?php defined('SP_ROOT') || exit ?>
<div class="sp-rows">
  <?php foreach ($owned as $id => $has): $item = $items[$id] ?? null ?>
    <div class="sp-row">
      <?php if ($item !== null): ?><?= $v->partial('shop::art', ['item' => $item, 'look' => $look]) ?><?php endif ?>
      <div class="min-w-0">
        <?php if ($item === null): ?>
          <span class="mono"><?= $e($id) ?></span>
          <div class="fs-8 text-faint"><?= $t('shop.unlisted') ?></div>
        <?php else: ?>
          <a class="sp-display" href="<?= $e($url('shop.item', [], ['id' => $id])) ?>"><?= $e($item->name) ?></a>
          <div class="fs-8 text-faint"><?= $e(trim("$item->category / $item->subcategory", ' /')) ?></div>
        <?php endif ?>
      </div>
      <div class="end d-flex flex-wrap gap-1 justify-content-end"><?= $v->partial('shop::state', ['has' => $has, 'item' => $item]) ?></div>
    </div>
  <?php endforeach ?>
</div>
<?php if ($owned === []): ?>
  <div class="sp-empty"><i class="bi bi-bag"></i><?= $t($none) ?></div>
<?php endif ?>
