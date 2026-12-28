<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/admin', [
    'title' => $t('admin.roles'),
    'active' => 'admin.roles',
    'scripts' => ['assets/js/roles.js'],
]);

$held = $role->panel ?? [];
$known = [];
$ro = $editable ? '' : ' disabled';
?>
<div class="row g-4">
  <div class="col-xl-3">
    <div class="d-flex flex-column gap-1">
      <?php foreach ($roles as $r): ?>
        <a class="sp-side-item<?= $role?->id === $r->id ? ' active' : '' ?>" href="<?= $e($url('admin.roles', [], ['role' => $r->id])) ?>">
          <span class="sp-role-dot role-<?= $r->id ?>"></span>
          <?= $e($r->name) ?>
          <span class="count"><?= $r->weight ?></span>
        </a>
      <?php endforeach ?>
      <a class="btn btn-sp btn-sm mt-2" href="<?= $e($url('admin.roles', [], ['role' => 'new'])) ?>">
        <i class="bi bi-plus-lg me-1"></i><?= $t('roles.new') ?>
      </a>
    </div>
  </div>
  <div class="col-xl-9">
    <form method="post" class="sp-panel" action="<?= $e($url('admin.roles.save')) ?>">
      <?= $csrf() ?><input type="hidden" name="id" value="<?= $role?->id ?>">
      <?php if (!$editable): ?>
        <div class="sp-callout mb-3">
          <i class="bi bi-lock-fill"></i>
          <div><?= $t('roles.locked') ?></div>
        </div>
      <?php endif ?>
      <div class="row g-3 mb-3">
        <div class="col-md-5">
          <label class="form-label" for="r-name"><?= $t('roles.name') ?></label>
          <input class="form-control" id="r-name" name="name" maxlength="64" required
            value="<?= $e($role?->name) ?>"<?= $role?->isSystem ? ' readonly' : '' ?><?= $ro ?>>
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label" for="r-color"><?= $t('roles.colour') ?></label>
          <input class="form-control form-control-color w-100" type="color" id="r-color" name="color"
            value="<?= $e($role->color ?? '#a5afbd') ?>"<?= $ro ?>>
        </div>
        <div class="col-6 col-md-4">
          <label class="form-label" for="r-weight"><?= $t('roles.weight') ?></label>
          <input class="form-control" type="number" id="r-weight" name="weight" value="<?= $role->weight ?? 10 ?>"<?= $ro ?>>
          <div class="form-text"><?= $t('roles.weight.note') ?></div>
        </div>
      </div>
      <?php if (in_array('*', $held, true)): ?>
        <div class="sp-callout tone-gold mb-3">
          <i class="bi bi-stars"></i>
          <div><?= $t('roles.owner') ?></div>
        </div>
      <?php endif ?>
      <h2 class="sp-section-title"><?= $t('roles.panel') ?> <small><?= $t('roles.panel.note') ?></small></h2>
      <div class="row g-3">
        <?php foreach ($catalog as $group => $keys):
          $wild = strtok((string) array_key_first($keys), '.') . '.*';
          $known[] = $wild;
          ?>
          <div class="col-md-6">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <span class="sp-stat-label"><?= $t($group) ?></span>
              <label class="fs-8 text-faint">
                <input class="form-check-input me-1" type="checkbox" name="panel[]"
                  value="<?= $e($wild) ?>"<?= in_array($wild, $held, true) ? ' checked' : '' ?><?= $ro ?>><?= $e($wild) ?>
              </label>
            </div>
            <?php foreach ($keys as $key => $what):
              $known[] = $key;
              $own = in_array($key, $held, true);
              $via = !$own && App\Core\Access\Permissions::any($held, $key);
              ?>
              <label class="sp-perm">
                <input class="form-check-input mt-1"
                  type="checkbox"<?= $via ? ' checked disabled' : ' name="panel[]" value="' . $e($key) . '"' . ($own ? ' checked' : '') . $ro ?>>
                <span>
                  <span class="mono d-block"><?= $e($key) ?></span>
                  <span class="fs-8 text-faint"><?= $t($what) ?><?= $via ? ' · ' . $t('roles.via') : '' ?></span>
                </span>
              </label>
            <?php endforeach ?>
          </div>
        <?php endforeach ?>
      </div>
      <?php $other = array_diff($held, $known) ?>
      <?php foreach ($other as $key): ?><input type="hidden" name="panel[]" value="<?= $e($key) ?>"<?= $ro ?>><?php endforeach ?>
      <?php if ($other !== [] && $other !== ['*']): ?>
        <div class="fs-8 text-faint mt-2"><?= $t('roles.other') ?> <span class="mono"><?= $e(implode(', ', $other)) ?></span></div>
      <?php endif ?>
      <h2 class="sp-section-title mt-4"><?= $t('roles.game') ?> <small><?= $t('roles.game.note') ?></small></h2>
      <input class="form-control mono" name="game" aria-label="<?= $t('roles.game') ?>" placeholder="vip"
        value="<?= $e(implode(', ', $role->game ?? [])) ?>"<?= $ro ?>>
      <h2 class="sp-section-title mt-4"><?= $t('roles.auto') ?> <small><?= $t('roles.auto.note') ?></small></h2>
      <div class="d-flex flex-column gap-2" data-links>
        <?php foreach ([...($role->links ?? []), ['source' => '', 'value' => '']] as $link): ?>
          <div class="sp-link-row"<?= $link['source'] === '' ? ' data-blank' : '' ?>>
            <select class="form-select form-select-sm" name="source[]" aria-label="<?= $t('roles.auto') ?>"<?= $ro ?>>
              <option value=""><?= $t('roles.norule') ?></option>
              <?php foreach ($sources as $id => $source): ?>
                <option value="<?= $e($id) ?>"<?= $id === $link['source'] ? ' selected' : '' ?>><?= $t($source['label']) ?></option>
              <?php endforeach ?>
              <?php if ($link['source'] !== '' && !isset($sources[$link['source']])): ?>
                <option selected><?= $e($link['source']) ?></option>
              <?php endif ?>
            </select>
            <input class="form-control form-control-sm mono" name="value[]" aria-label="<?= $t('roles.value') ?>"
              placeholder="<?= $t('roles.value') ?>" value="<?= $e($link['value']) ?>" list="roles-options"<?= $ro ?>>
          </div>
        <?php endforeach ?>
      </div>
      <datalist id="roles-options">
        <?php foreach ($sources as $source) { foreach ($source['options'] ?? [] as $option): ?>
          <option value="<?= $e($option) ?>"></option>
        <?php endforeach ?>
        <?php } ?>
      </datalist>
      <?php if ($editable): ?>
        <div class="d-flex justify-content-between align-items-center mt-4">
          <?php if ($role !== null && !$role->isSystem): ?>
            <button class="btn btn-danger btn-sm" form="delete-role">
              <i class="bi bi-trash3-fill me-1"></i><?= $t('roles.delete') ?>
            </button>
          <?php else: ?>
            <span class="fs-8 text-faint"><?= $role === null ? '' : $t('roles.builtin') ?></span>
          <?php endif ?>
          <button class="btn btn-solid"><?= $t('roles.save') ?></button>
        </div>
      <?php endif ?>
    </form>
    <?php if ($editable && $role !== null && !$role->isSystem): ?>
      <form method="post" id="delete-role" data-confirm="<?= $t('roles.delete.confirm', ['name' => $role->name]) ?>"
        action="<?= $e($url('admin.roles.delete')) ?>">
        <?= $csrf() ?><input type="hidden" name="id" value="<?= $role->id ?>">
      </form>
    <?php endif ?>
    <h2 class="sp-section-title mt-4"><?= $t('roles.tester') ?> <small><?= $t('roles.tester.note') ?></small></h2>
    <?= $getForm('admin.roles', [], 'sp-panel') ?>
      <input type="hidden" name="role" value="<?= $role?->id ?>">
      <div class="input-group">
        <input class="form-control mono" name="test" aria-label="SteamID" placeholder="76561198…" value="<?= $e($tested) ?>">
        <button class="btn btn-primary"><?= $t('roles.test') ?></button>
      </div>
      <?php if ($tester !== null): ?>
        <div class="mt-3 d-flex flex-wrap gap-2">
          <?php foreach ($tester['roles'] as $r): ?>
            <span class="sp-badge role-<?= $r->id ?> role-name"><?= $e($r->name) ?></span>
          <?php endforeach ?>
        </div>
        <div class="mono fs-8 text-muted2 mt-2">
          <?= $e(implode(', ', array_unique(array_merge(...array_map(fn ($r) => $r->panel, $tester['roles']))))) ?>
        </div>
        <?php if ($tester['game'] !== []): ?>
          <div class="fs-8 text-faint mt-2">
            <?= $t('roles.game') ?> <span class="mono text-muted2"><?= $e(implode(', ', $tester['game'])) ?></span>
          </div>
        <?php endif ?>
        <?php if (!$tester['complete']): ?>
          <div class="fs-8 text-gold mt-2"><?= $t('roles.incomplete') ?></div>
        <?php endif ?>
      <?php elseif ($tested !== ''): ?>
        <div class="fs-8 text-danger2 mt-2"><?= $t('error.notsteam') ?></div>
      <?php endif ?>
    </form>
  </div>
</div>
