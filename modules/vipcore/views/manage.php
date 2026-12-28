<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/admin', ['title' => $t('vipcore.vip'), 'active' => 'vipcore.manage']);
?>
<?= $v->partial('vipcore::form', ['steamId' => null, 'groups' => $groups, 'servers' => $servers]) ?>
<?= $getForm('vipcore.manage', [], 'd-flex flex-wrap gap-2 align-items-center my-3') ?>
  <div class="sp-search">
    <i class="bi bi-search"></i>
    <input class="form-control" name="q" maxlength="64" value="<?= $e($filter['q'] ?? '') ?>"
      placeholder="<?= $t('vipcore.find') ?>" aria-label="<?= $t('vipcore.find') ?>">
  </div>
  <?php if ($groups->all() !== []): ?>
    <select class="form-select w-auto" name="group" aria-label="<?= $t('vipcore.group') ?>">
      <option value=""><?= $t('vipcore.group.all') ?></option>
      <?php foreach ($groups->all() as $group): ?>
        <option<?= ($filter['group'] ?? '') === $group['name'] ? ' selected' : '' ?>><?= $e($group['name']) ?></option>
      <?php endforeach ?>
    </select>
  <?php endif ?>
  <button class="btn btn-sp btn-sm"><?= $t('vipcore.filter') ?></button>
</form>
<?= $v->partial('vipcore::table', ['rows' => $rows, 'groups' => $groups, 'servers' => $servers, 'names' => $names]) ?>
<?php if ($rows === []): ?>
  <div class="sp-empty"><i class="bi bi-gem"></i><?= $t('vipcore.none') ?></div>
<?php endif ?>
<?= $v->partial('partials/pager', [
  'route' => 'vipcore.manage',
  'params' => [],
  'query' => $filter,
  'page' => $page,
  'pages' => (int) ceil($total / Modules\Vipcore\Grants::PER_PAGE),
]) ?>
