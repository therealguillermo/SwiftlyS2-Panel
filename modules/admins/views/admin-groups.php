<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/admin', [
    'title' => $t('admins.admins'),
    'active' => 'admins.list',
    'actions' => '<a class="btn btn-primary btn-sm" href="' . $e($url('admins.group.new')) . '"><i class="bi bi-plus-lg me-1"></i>' . $t('admins.edit.new.group') . '</a>',
]);

$members = [];
foreach ($access->admins() as $admin) {
    foreach (array_unique(array_map(Modules\Admins\AdminAccess::fold(...), $admin['groups'])) as $group) {
        $members[$group] = ($members[$group] ?? 0) + 1;
    }
}
?>
<?= $v->partial('admins::admin-tabs', ['tab' => 'groups']) ?>
<div class="sp-table-wrap fit">
  <table class="sp-table hover">
    <thead>
      <tr>
        <th><?= $t('admins.group') ?></th>
        <th class="r"><?= $t('admins.immunity') ?></th>
        <th class="opt-1"><?= $t('admins.permissions') ?></th>
        <th class="opt-2"><?= $t('admins.servers') ?></th>
        <th class="r"><?= $t('admins.tab.admins') ?></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($access->groups() as $key => $g): ?>
        <tr>
          <td>
            <a class="sp-pill tone-legend" href="<?= $e($url('admins.group.edit', ['name' => $g['name']])) ?>"><?= $e($g['name']) ?></a>
          </td>
          <td class="r sp-display fs-5"><?= $g['immunity'] ?></td>
          <td class="opt-1">
            <?php foreach ($g['permissions'] as $permission): ?><span class="sp-chip code me-1 mb-1"><?= $e($permission) ?></span><?php endforeach ?>
          </td>
          <td class="opt-2"><?= $v->partial('admins::reach', ['list' => $g['servers'], 'servers' => $servers]) ?></td>
          <td class="r"><?= $members[$key] ?? 0 ?></td>
        </tr>
      <?php endforeach ?>
    </tbody>
  </table>
</div>
<?php if ($access->groups() === []): ?>
  <div class="sp-empty"><i class="bi bi-people"></i><?= $t('admins.nogroups') ?></div>
<?php endif ?>
