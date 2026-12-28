<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/admin', [
    'title' => $t('admins.admins'),
    'active' => 'admins.list',
    'actions' => '<a class="btn btn-primary btn-sm" href="' . $e($url('admins.admin.new')) . '"><i class="bi bi-plus-lg me-1"></i>' . $t('admins.edit.new.admin') . '</a>',
]);
?>
<?= $v->partial('admins::admin-tabs', ['tab' => 'list']) ?>
<div class="sp-table-wrap fit">
  <table class="sp-table hover">
    <thead>
      <tr>
        <th><?= $t('admins.admin') ?></th>
        <th><?= $t('admins.tab.groups') ?></th>
        <th class="r"><?= $t('admins.immunity') ?></th>
        <th class="opt-1"><?= $t('admins.own') ?></th>
        <th class="opt-2"><?= $t('admins.servers') ?></th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($access->admins() as $id => $a): $immunity = $access->immunity((string) $id) ?>
        <tr>
          <td><?= $v->partial('partials/player', ['steamId' => (string) $id, 'name' => $a['name'], 'sub' => (string) $id]) ?></td>
          <td>
            <?php foreach ($a['groups'] as $name): ?>
<?php if (isset($access->groups()[Modules\Admins\AdminAccess::fold($name)])): ?>
<span class="sp-pill tone-legend me-1"><?= $e($name) ?></span><?php else: ?>
<span class="sp-pill tone-caution me-1" title="<?= $t('admins.nogroup') ?>"><?= $e($name) ?></span><?php endif ?>
<?php endforeach ?>
          </td>
          <td class="r">
            <span class="sp-display fs-5"><?= $immunity ?></span>
            <?php if ($immunity !== $a['immunity']): ?>
              <div class="fs-8 text-faint"><?= $t('admins.immunity.own', ['own' => $a['immunity']]) ?></div>
            <?php endif ?>
          </td>
          <td class="opt-1">
            <?php foreach ($a['permissions'] as $permission): ?><span class="sp-chip code me-1 mb-1"><?= $e($permission) ?></span><?php endforeach ?>

            <?php if ($a['permissions'] === []): ?><span class="text-faint fs-8"><?= $t('admins.fromgroups') ?></span><?php endif ?>
          </td>
          <td class="opt-2"><?= $v->partial('admins::reach', ['list' => $a['servers'], 'servers' => $servers]) ?></td>
          <td class="text-end">
            <a class="btn btn-ghost btn-sm" href="<?= $e($url('admins.admin.edit', ['steamid' => (string) $id])) ?>"
              aria-label="<?= $t('admins.edit') ?>">
              <i class="bi bi-pencil-fill"></i>
            </a>
          </td>
        </tr>
      <?php endforeach ?>
    </tbody>
  </table>
</div>
<?php if ($access->admins() === []): ?>
  <div class="sp-empty"><i class="bi bi-shield"></i><?= $t('admins.noadmins') ?></div>
<?php endif ?>
