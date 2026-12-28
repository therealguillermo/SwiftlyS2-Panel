<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/admin', ['title' => $t('shop.catalog'), 'active' => 'shop.catalog']);

$counts = array_count_values(array_column($items, 'module'));
$known = Modules\Shop\Catalog::KNOWN;
?>
<?php foreach ($problems as $problem): ?>
  <div class="sp-callout tone-caution mb-2">
    <i class="bi bi-exclamation-triangle-fill"></i>
    <div><?= $t($problem) ?></div>
  </div>
<?php endforeach ?>
<?php if ($sources === []): ?>
  <div class="sp-panel empty mb-3"><?= $t('shop.modules.none') ?></div>
<?php else: ?>
  <div class="sp-table-wrap fit mb-3">
    <table class="sp-table compact">
      <thead>
        <tr>
          <th><?= $t('shop.module') ?></th>
          <th class="r"><?= $t('shop.modules.count') ?></th>
          <th><?= $t('shop.modules.web') ?></th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($sources as $name => $source):
          $fields = $csrf() . '<input type="hidden" name="module" value="' . $e($name) . '">';
          ?>
          <tr>
            <td class="mono">
              <?= $e($name) ?>
              <?php if (!isset($known[$name])): ?>
                <div class="fs-8 text-faint"><?= $t('shop.modules.unknown') ?></div>
              <?php endif ?>
            </td>
            <td class="r"><?= $counts[$name] ?? 0 ?></td>
            <td>
              <?php if (in_array($name, ['Shop_Rewards', 'Shop_VIP', 'Shop_DecoyTeleport'], true)): ?>
                —
              <?php else: ?>
                <form method="post" class="d-flex gap-2 align-items-center" action="<?= $e($url('shop.catalog.save')) ?>">
                  <?= $fields ?>
                  <input type="hidden" name="do" value="web">
                  <span class="sp-pill tone-<?= $source['web'] ? 'success' : 'muted' ?>">
                    <?= $t($source['web'] ? 'shop.modules.on' : 'shop.modules.off') ?>
                  </span>
                  <button class="btn btn-sp btn-sm" name="web" value="<?= $source['web'] ? '0' : '1' ?>">
                    <?= $t($source['web'] ? 'shop.modules.turnoff' : 'shop.modules.turnon') ?>
                  </button>
                </form>
              <?php endif ?>
            </td>
            <td class="r">
              <form method="post" data-confirm="<?= $t('shop.modules.remove.confirm', ['module' => $name]) ?>"
                action="<?= $e($url('shop.catalog.save')) ?>">
                <?= $fields ?><button class="btn btn-danger btn-sm" name="do" value="remove" aria-label="<?= $t('shop.staff.remove') ?>">
                  <i class="bi bi-trash3-fill"></i>
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>
<?php endif ?>
<form method="post" class="sp-panel" action="<?= $e($url('shop.catalog.save')) ?>">
  <?= $csrf() ?>
  <h2 class="sp-section-title"><?= $t('shop.import') ?></h2>
  <?php if ($error !== null): ?>
    <div class="sp-callout tone-danger mb-3">
      <i class="bi bi-exclamation-triangle-fill"></i>
      <div><?= $t($error) ?></div>
    </div>
  <?php endif ?>
  <label class="form-label" for="c-module"><?= $t('shop.module') ?></label>
  <input class="form-control mono mb-3" id="c-module" name="module" list="c-modules" required maxlength="64"
    value="<?= $e($module) ?>" placeholder="Shop_Tracers">
  <datalist id="c-modules">
    <?php foreach (array_keys($known) as $name): ?><option value="<?= $e($name) ?>"></option><?php endforeach ?>
  </datalist>
  <label class="form-label" for="c-config"><?= $t('shop.import.config') ?></label>
  <textarea class="form-control mono" id="c-config" name="config" rows="10" required spellcheck="false"
    placeholder='{ "Main": { "Items": [ … ] } }'><?= $e($config) ?></textarea>
  <div class="form-text"><?= $t('shop.import.note') ?></div>
  <div class="text-end mt-3">
    <button class="btn btn-solid"><?= $t('shop.import.save') ?></button>
  </div>
</form>
<?php if ($items !== []):
  $categories = array_values(array_unique(array_column($items, 'category')));
  $pictures = $look->pictures();
  ?>
  <h2 class="sp-section-title mt-4"><?= $t('shop.look') ?> <small><?= $t('shop.look.note') ?></small></h2>
  <form method="post" class="sp-panel mb-3" action="<?= $e($url('shop.look')) ?>">
    <?= $csrf() ?>
    <div class="row g-3">
      <?php foreach ($categories as $name): $now = $look->category($name) ?>
        <div class="col-md-6 col-xl-4">
          <fieldset class="tone-<?= $now['tone'] ?>">
            <legend class="form-label fs-7 mb-1"><i class="bi bi-<?= $e($now['icon']) ?> shop-hue me-1"></i><?= $e($name) ?></legend>
            <div class="input-group input-group-sm">
              <input class="form-control mono" name="look[<?= $e($name) ?>][icon]" required maxlength="48"
                value="<?= $e($now['icon']) ?>" aria-label="<?= $t('shop.look.icon') ?>">
              <select class="form-select" name="look[<?= $e($name) ?>][tone]" aria-label="<?= $t('shop.look.tone') ?>">
                <?php foreach (Modules\Shop\Look::TONES as $tone): ?>
                  <option value="<?= $tone ?>"<?= $tone === $now['tone'] ? ' selected' : '' ?>><?= $t("shop.tone.$tone") ?></option>
                <?php endforeach ?>
              </select>
            </div>
          </fieldset>
        </div>
      <?php endforeach ?>
    </div>
    <div class="d-flex justify-content-between align-items-center mt-3">
      <span class="fs-8 text-faint">
        <?= $t('shop.look.icons') ?>
        <a href="https://icons.getbootstrap.com" target="_blank" rel="noopener">icons.getbootstrap.com</a>
      </span>
      <button class="btn btn-solid"><?= $t('shop.look.save') ?></button>
    </div>
  </form>
  <h2 class="sp-section-title"><?= $t('shop.pictures') ?> <small><?= $t('shop.pictures.note') ?></small></h2>
  <form method="post" class="sp-panel mb-2" enctype="multipart/form-data" action="<?= $e($url('shop.picture')) ?>">
    <?= $csrf() ?>
    <div class="row g-2 align-items-end">
      <div class="col-md-5">
        <label class="form-label" for="p-item"><?= $t('shop.item') ?></label>
        <select class="form-select form-select-sm" id="p-item" name="id">
          <?php foreach ($items as $item): ?>
            <option value="<?= $e($item->id) ?>"><?= $e("$item->category: $item->name") ?></option>
          <?php endforeach ?>
        </select>
      </div>
      <div class="col-md-5">
        <label class="form-label" for="p-picture"><?= $t('shop.picture') ?></label>
        <input class="form-control form-control-sm" type="file" id="p-picture" name="picture" required
          accept="<?= App\Core\Site\Uploads::ACCEPT ?>">
      </div>
      <div class="col-md-2 text-end">
        <button class="btn btn-sp btn-sm"><?= $t('shop.upload') ?></button>
      </div>
    </div>
  </form>
  <div class="sp-grid shop-grid">
    <?php foreach ($pictures as $id => $path): ?>
      <form method="post" class="sp-tile static" action="<?= $e($url('shop.picture')) ?>">
        <?= $csrf() ?>
        <input type="hidden" name="id" value="<?= $e($id) ?>">
        <span class="sp-corner">
          <button class="btn btn-danger btn-sm btn-icon" name="do" value="delete"
            aria-label="<?= $t('shop.picture.delete', ['item' => $items[$id]->name ?? (string) $id]) ?>">
            <i class="bi bi-trash3-fill"></i>
          </button>
        </span>
        <div class="sp-tile-thumb"><img src="<?= $e($asset($path)) ?>" alt=""></div>
        <div class="sp-tile-name"><?= $e($items[$id]->name ?? $id) ?></div>
      </form>
    <?php endforeach ?>
  </div>
<?php endif ?>
