<?php defined('SP_ROOT') || exit; $v->extend('layouts/admin', ['title' => $t('admin.layout'), 'active' => 'admin.layout', 'scripts' => ['assets/js/layout-editor.js'], 'actions' => new App\Core\View\Raw(
    '<button class="btn btn-ghost btn-sm" form="layout" name="reset" value="1">' . $t('layout.defaults') . '</button><button class="btn btn-solid btn-sm" form="layout"><i class="bi bi-check2-circle me-1"></i>' . $t('layout.save') . '</button>',
)]);
$sort = static function (string $group, array $items) use ($e, $t): void { ?>
  <ul class="sp-sort" data-sort><?php foreach ($items as $item): ?><li class="sp-sort-item" draggable="true"><input type="hidden" name="order[<?= $e($group) ?>][]" value="<?= $e($item->id) ?>"><i class="bi bi-grip-vertical handle"></i><span class="flex-grow-1 min-w-0 text-truncate"><?php if (isset($item->icon)): ?><i class="bi bi-<?= $e($item->icon) ?> me-2"></i><?php endif ?><?= $t($item->label) ?></span><?php if (isset($item->size)): ?><span class="sp-badge"><?= $t("layout.size.$item->size") ?></span><?php endif ?>
    <button type="button" class="btn btn-ghost btn-sm btn-icon" data-move="-1" aria-label="<?= $t('layout.up', ['name' => (string) $t($item->label)]) ?>"><i class="bi bi-arrow-up"></i></button><button type="button" class="btn btn-ghost btn-sm btn-icon" data-move="1" aria-label="<?= $t('layout.down', ['name' => (string) $t($item->label)]) ?>"><i class="bi bi-arrow-down"></i></button></li><?php endforeach ?></ul>
<?php } ?>
<form method="post" id="layout" action="<?= $e($url('admin.layout.save')) ?>"><?= $csrf() ?>
  <h2 class="sp-section-title"><?= $t('layout.nav') ?> <small><?= $t('layout.nav.note') ?></small></h2>
  <div class="sp-picks mb-4"><?php foreach (App\Core\View\Layout::NAV as $id): ?><label class="sp-pick"><input type="radio" class="visually-hidden" name="nav" value="<?= $id ?>"<?= $current['nav'] === $id ? ' checked' : '' ?>><span class="sp-wire <?= $id ?>" aria-hidden="true"><i class="nav"></i><i></i><i></i><i></i><i></i></span><span class="sp-display fs-6"><?= $t("layout.nav.$id") ?></span></label><?php endforeach ?></div>
  <h2 class="sp-section-title"><?= $t('layout.width') ?></h2>
  <div class="sp-picks mb-4"><?php foreach (App\Core\View\Layout::WIDTH as $id): ?><label class="sp-pick"><input type="radio" class="visually-hidden" name="width" value="<?= $id ?>"<?= $current['width'] === $id ? ' checked' : '' ?>><span class="sp-display fs-6"><?= $t("layout.width.$id") ?></span><span class="fs-8 text-faint"><?= $t("layout.width.$id.note") ?></span></label><?php endforeach ?></div>
  <h2 class="sp-section-title"><?= $t('layout.menu') ?> <small><?= $t('layout.menu.note') ?></small></h2>
  <div class="mb-4"><?php $sort('nav', $menu) ?></div>
  <?php foreach ($groups as $id => $group): ?><h2 class="sp-section-title"><?= $t($group['label']) ?> <small><?= $t('layout.panels.note') ?></small></h2><div class="mb-4"><?php $sort($id, $group['panels']) ?></div><?php endforeach ?>
</form>
