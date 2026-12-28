<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/admin', ['title' => $t('admin.content'), 'active' => 'admin.content']);

$default = [
    'tagline' => $t('brand.sub'),
    'eyebrow' => $t('hero.eyebrow'),
    'title' => $community,
    'lead' => $t('hero.lead'),
    'button' => $t('hero.play'),
    'address' => '/servers',
    'footer' => '',
];

$link = static function (?array $l) use ($e, $t, $url, $csrf): void {
?>
  <form method="post" class="sp-row flex-wrap" action="<?= $e($url('admin.content.link')) ?>">
    <?= $csrf() ?>
    <input type="hidden" name="id" value="<?= $l['id'] ?? 0 ?>">
    <input class="form-control form-control-sm sp-w-name" name="label" required maxlength="64"
      value="<?= $e($l['label'] ?? '') ?>" placeholder="Discord" aria-label="<?= $t('content.link.label') ?>">
    <input class="form-control form-control-sm mono flex-grow-1 sp-w-address" name="url" required maxlength="255"
      value="<?= $e($l['url'] ?? '') ?>" placeholder="https://discord.gg/…" aria-label="<?= $t('content.address') ?>">
    <input class="form-control form-control-sm mono sp-w-icon" name="icon" maxlength="48" value="<?= $e($l['icon'] ?? '') ?>"
      placeholder="discord" aria-label="<?= $t('content.icon') ?>">
    <select class="form-select form-select-sm sp-w-icon" name="area" aria-label="<?= $t('content.where') ?>">
      <?php foreach (['footer', 'public'] as $area): ?>
        <option value="<?= $area ?>"<?= ($l['area'] ?? 'footer') === $area ? ' selected' : '' ?>><?= $t("content.menu.$area") ?></option>
      <?php endforeach ?>
    </select>
    <label class="fs-8 text-muted2 text-nowrap">
      <input class="form-check-input me-1" type="checkbox" name="new_tab" value="1"<?= ($l['newTab'] ?? true) ? ' checked' : '' ?>><?= $t('content.newtab') ?>
    </label>
    <span class="d-flex gap-1 ms-auto">
      <button class="btn btn-sp btn-sm" name="do" value="save"><?= $t($l === null ? 'content.add' : 'content.save') ?></button>
      <?php if ($l !== null): ?>
        <button class="btn btn-danger btn-sm" name="do" value="delete"
          aria-label="<?= $t('content.link.delete', ['name' => $l['label']]) ?>">
          <i class="bi bi-trash3-fill"></i>
        </button>
      <?php endif ?>
    </span>
  </form>
<?php
};
?>
<h2 class="sp-section-title"><?= $t('content.home') ?> <small><?= $t('content.home.note') ?></small></h2>
<form method="post" class="sp-panel mb-4" enctype="multipart/form-data" action="<?= $e($url('admin.content.save')) ?>">
  <?= $csrf() ?>
  <div class="row g-3">
    <?php foreach (App\Core\Site\Site::TEXTS as $key => $length): ?>
      <div class="<?= $key === 'lead' || $key === 'footer' ? 'col-12' : 'col-md-6' ?>">
        <label class="form-label" for="c-<?= $key ?>"><?= $t("content.text.$key") ?></label>
        <?php if ($key === 'lead'): ?>
          <textarea class="form-control" id="c-lead" name="lead" rows="2" maxlength="<?= $length ?>"
            placeholder="<?= $e($default[$key]) ?>"><?= $e($site[$key]) ?></textarea>
        <?php else: ?>
          <input class="form-control<?= $key === 'address' ? ' mono' : '' ?>" id="c-<?= $key ?>" name="<?= $key ?>"
            maxlength="<?= $length ?>" value="<?= $e($site[$key]) ?>" placeholder="<?= $e($default[$key]) ?>">
        <?php endif ?>
      </div>
    <?php endforeach ?>
    <?php foreach (array_keys(App\Core\Site\Site::IMAGES) as $key): ?>
      <div class="col-md-4">
        <label class="form-label" for="c-<?= $key ?>"><?= $t("content.image.$key") ?></label>
        <?php if ($site[$key] !== ''): ?>
          <div class="d-flex align-items-center gap-3 mb-2">
            <img class="sp-upload" src="<?= $e($asset($site[$key])) ?>" alt="">
            <label class="fs-8 text-muted2">
              <input class="form-check-input me-1" type="checkbox" name="remove_<?= $key ?>" value="1"><?= $t('content.image.remove') ?>
            </label>
          </div>
        <?php endif ?>
        <input class="form-control form-control-sm" type="file" id="c-<?= $key ?>" name="<?= $key ?>"
          accept="<?= App\Core\Site\Uploads::ACCEPT ?>">
        <div class="form-text"><?= $t("content.image.$key.note") ?></div>
      </div>
    <?php endforeach ?>
    <div class="col-12 text-end">
      <button class="btn btn-solid"><?= $t('content.save') ?></button>
    </div>
  </div>
</form>

<h2 class="sp-section-title"><?= $t('content.pages') ?> <small><?= $t('content.pages.note') ?></small></h2>
<div class="sp-rows mb-2">
  <?php foreach ($pages as $p): ?>
    <div class="sp-row">
      <i class="bi bi-<?= $e($p['icon'] ?: 'file-text-fill') ?> text-muted2"></i>
      <div class="min-w-0">
        <a class="sp-display" href="<?= $e($url('admin.content.page', ['id' => $p['id']])) ?>"><?= $e($p['title']) ?></a>
        <div class="mono fs-8 text-faint">/page/<?= $e($p['slug']) ?></div>
      </div>
      <span class="end d-flex flex-wrap gap-1 justify-content-end">
        <?php if ($p['menu'] !== ''): ?><span class="sp-badge"><?= $t("content.menu.$p[menu]") ?></span><?php endif ?>
        <?php if ($p['home'] !== ''): ?><span class="sp-badge tone-accent"><?= $t('nav.home') ?></span><?php endif ?>
      </span>
    </div>
  <?php endforeach ?>
</div>
<?php if ($pages === []): ?>
  <div class="sp-panel empty mb-2"><?= $t('content.pages.none') ?></div>
<?php endif ?>
<a class="btn btn-sp btn-sm mb-4" href="<?= $e($url('admin.content.page', ['id' => 'new'])) ?>">
  <i class="bi bi-plus-lg me-1"></i><?= $t('content.pages.new') ?>
</a>

<h2 class="sp-section-title"><?= $t('content.links') ?> <small><?= $t('content.links.note') ?></small></h2>
<div class="sp-rows"><?php foreach ($links as $l) { $link($l); } $link(null) ?></div>
<div class="fs-8 text-faint mt-2">
  <?= $t('content.icons') ?>
  <a href="https://icons.getbootstrap.com" target="_blank" rel="noopener">icons.getbootstrap.com</a>.
  <?= $t('content.order') ?>
</div>
