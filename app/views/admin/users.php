<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/admin', ['title' => $t('admin.users'), 'active' => 'admin.users']);

$ms = static fn (string $utc): int => App\Core\Support\Time::fromUtc($utc)->getTimestamp() * 1000;
?>
<div class="row g-3 mb-3">
  <div class="col-md-6">
    <?= $getForm('admin.users') ?>
      <div class="input-group">
        <input class="form-control" name="q" maxlength="64" value="<?= $e($search) ?>"
          placeholder="<?= $t('users.search') ?>" aria-label="<?= $t('users.search') ?>">
        <button class="btn btn-primary"><?= $t('users.find') ?></button>
      </div>
    </form>
  </div>
  <div class="col-md-6">
    <form method="post" action="<?= $e($url('admin.users.add')) ?>">
      <?= $csrf() ?>
      <div class="input-group">
        <input class="form-control mono" name="steamid" required placeholder="76561198…" aria-label="SteamID">
        <button class="btn btn-sp"><i class="bi bi-plus-lg me-1"></i><?= $t('users.add') ?></button>
      </div>
      <div class="form-text"><?= $t('users.add.note') ?></div>
    </form>
  </div>
</div>
<?php if ($rows === []): ?>
  <div class="sp-empty"><i class="bi bi-people"></i><?= $t('users.none') ?></div>
<?php else: ?>
  <div class="sp-table-wrap">
    <table class="sp-table compact">
      <thead>
        <tr><th><?= $t('users.user') ?></th><th><?= $t('users.given.title') ?></th><th><?= $t('users.seen') ?></th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $row): $id = (string) $row['steam_id'] ?>
          <tr>
            <td><?= $v->partial('partials/player', ['steamId' => $id, 'name' => $row['persona_name'] ?: $id, 'sub' => $id]) ?></td>
            <td>
              <?php foreach (array_intersect_key($roles, $given[(int) $row['id']] ?? []) as $role): ?><span class="sp-badge role-<?= $role->id ?> role-name me-1"><?= $e($role->name) ?></span><?php endforeach ?>

            <?php if ($row['disabled']): ?><span class="sp-pill tone-danger"><?= $t('users.locked') ?></span><?php endif ?>
            </td>
            <td class="fs-7 text-muted2 text-nowrap">
              <?= $row['last_login_at'] === null ? $t('users.never') : $fmt->date($ms((string) $row['last_login_at'])) ?>
            </td>
            <td class="text-end">
              <a class="btn btn-sp btn-sm" href="<?= $e($url('admin.user', ['id' => $row['id']])) ?>"><?= $t('users.open') ?></a>
            </td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>
  <?= $v->partial('partials/pager', [
    'page' => $page,
    'pages' => $pages,
    'route' => 'admin.users',
    'params' => [],
    'query' => $search === '' ? [] : ['q' => $search],
  ]) ?>
<?php endif ?>
<div class="fs-8 text-faint mt-3"><?= $t('users.note') ?></div>
