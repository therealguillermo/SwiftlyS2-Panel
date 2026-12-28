<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/admin', [
    'title' => $id === null ? $t('content.pages.new') : $page['title'],
    'active' => 'admin.content',
]);

$key = $id ?? 'new';
?>
<?php if ($error !== null): ?>
  <div class="sp-callout tone-danger mb-3">
    <i class="bi bi-exclamation-triangle-fill"></i>
    <div><?= $t($error) ?></div>
  </div>
<?php endif ?>
<form method="post" id="own" class="sp-panel mb-3" action="<?= $e($url('admin.content.page.save', ['id' => $key])) ?>">
  <?= $csrf() ?>
  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label" for="p-title"><?= $t('content.page.title') ?></label>
      <input class="form-control" id="p-title" name="title" required maxlength="64" value="<?= $e($page['title']) ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label" for="p-slug"><?= $t('content.address') ?></label>
      <div class="input-group">
        <span class="input-group-text mono">/page/</span>
        <input class="form-control mono" id="p-slug" name="slug" required maxlength="48" value="<?= $e($page['slug']) ?>"
          placeholder="rules">
      </div>
    </div>
    <div class="col-md-4">
      <label class="form-label" for="p-menu"><?= $t('content.where') ?></label>
      <select class="form-select" id="p-menu" name="menu">
        <?php foreach (App\Core\Site\Pages::MENUS as $menu): ?>
          <option value="<?= $menu ?>"<?= $page['menu'] === $menu ? ' selected' : '' ?>>
            <?= $t('content.menu.' . ($menu ?: 'none')) ?>
          </option>
        <?php endforeach ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label" for="p-home"><?= $t('content.onhome') ?></label>
      <select class="form-select" id="p-home" name="home">
        <?php foreach (App\Core\Site\Pages::SIZES as $size): ?>
          <option value="<?= $size ?>"<?= $page['home'] === $size ? ' selected' : '' ?>>
            <?= $size === '' ? $t('content.menu.none') : $t("layout.size.$size") ?>
          </option>
        <?php endforeach ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label" for="p-icon"><?= $t('content.icon') ?></label>
      <input class="form-control mono" id="p-icon" name="icon" maxlength="48" value="<?= $e($page['icon']) ?>" placeholder="book-fill">
    </div>
    <div class="col-12">
      <label class="form-label" for="p-body"><?= $t('content.page.body') ?></label>
      <textarea class="form-control mono" id="p-body" name="body" rows="14" maxlength="50000"><?= $e($page['body']) ?></textarea>
      <div class="form-text"><?= $t('content.page.marks') ?></div>
    </div>
  </div>
</form>
<div class="d-flex flex-wrap gap-2 justify-content-between mb-4">
  <a class="btn btn-sp" href="<?= $e($url('admin.content')) ?>"><i class="bi bi-chevron-left"></i> <?= $t('admin.content') ?></a>
  <div class="d-flex gap-2">
    <?php if ($id !== null): ?>
      <form method="post" data-confirm="<?= $t('content.page.delete.confirm', ['name' => $page['title']]) ?>"
        action="<?= $e($url('admin.content.page.delete', ['id' => $id])) ?>">
        <?= $csrf() ?><button class="btn btn-danger"><?= $t('content.page.delete') ?></button>
      </form>
      <a class="btn btn-sp" href="<?= $e($url('page', ['slug' => $page['slug']])) ?>"><?= $t('content.page.open') ?></a>
    <?php endif ?>
    <button class="btn btn-solid" form="own"><?= $t('content.save') ?></button>
  </div>
</div>
<?php if ($preview !== null): ?>
  <h2 class="sp-section-title"><?= $t('content.page.preview') ?></h2>
  <div class="sp-panel sp-prose"><?= $preview ?></div>
<?php endif ?>
