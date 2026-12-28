<?php

defined('SP_ROOT') || exit;

$isAdmin = $type === 'admin';
$isNew = $id === null;
$back = $e($url($isAdmin ? 'admins.list' : 'admins.groups'));
$v->extend('layouts/admin', [
    'title' => $isNew ? $t("admins.edit.new.$type") : ($entry['name'] ?: $id),
    'active' => 'admins.list',
    'actions' => '<a class="btn btn-sp btn-sm" href="' . $back . '"><i class="bi bi-chevron-left"></i> ' . $t($isAdmin ? 'admins.tab.admins' : 'admins.tab.groups') . '</a>',
]);
$fold = Modules\Admins\AdminAccess::fold(...);
$ro = $editable ? '' : ' disabled';
$param = $isAdmin ? 'steamid' : 'name';
$held = array_map($fold, $entry['groups']);
$on = array_map($fold, $entry['servers']);
$gone = array_filter($entry['servers'], static fn (string $s): bool => !in_array($fold($s), array_map($fold, array_map('strval', array_keys($servers))), true));
$lost = array_filter($entry['groups'], static fn (string $g): bool => !isset($access->groups()[$fold($g)]));
?>
<form method="post" class="admins-form"
  action="<?= $e($isNew ? $url("admins.$type.create") : $url("admins.$type.save", [$param => $id])) ?>">
  <?= $csrf() ?>
  <?php if ($refused !== null): ?>
    <div class="sp-callout tone-danger mb-3" role="alert">
      <i class="bi bi-exclamation-triangle-fill"></i>
      <div><?= $t($refused) ?></div>
    </div>
  <?php endif ?>
  <?php if (!$editable): ?>
    <div class="sp-callout mb-3">
      <i class="bi bi-lock-fill"></i>
      <div><?= $t('admins.edit.locked') ?></div>
    </div>
  <?php endif ?>
  <div class="row g-3">
    <div class="col-sm-8">
      <label class="form-label" for="a-name"><?= $t('admins.name') ?></label>
      <input class="form-control" id="a-name" name="name" required maxlength="<?= $isAdmin ? 255 : 100 ?>"
        value="<?= $e($entry['name']) ?>"<?= !$isAdmin && !$isNew ? ' readonly' : '' ?><?= $ro ?>>
      <div class="form-text"><?= $t("admins.edit.name.$type") ?></div>
    </div>
    <div class="col-sm-4">
      <label class="form-label" for="a-immunity"><?= $t('admins.immunity') ?></label>
      <input class="form-control" type="number" min="0" id="a-immunity" name="immunity" required
        value="<?= max(0, $entry['immunity']) ?>"<?= $ro ?>>
    </div>
    <?php if ($isAdmin): ?>
      <div class="col-12">
        <label class="form-label" for="a-steamid">SteamID</label>
        <input class="form-control mono" id="a-steamid" name="steamid" required maxlength="64"
          value="<?= $e($id ?? $newId) ?>"
          placeholder="76561198…, STEAM_0:1:…, [U:1:…]"<?= $isNew ? '' : ' readonly' ?><?= $ro ?>>
      </div>
      <div class="col-12">
        <span class="form-label d-block"><?= $t('admins.tab.groups') ?></span>
        <div class="d-flex flex-wrap gap-2">
          <?php foreach ([...array_column($access->groups(), 'immunity', 'name'), ...array_fill_keys($lost, null)] as $name => $immunity):
            $i = md5((string) $name);
            ?>
            <input type="checkbox" class="btn-check" name="groups[]" id="g-<?= $i ?>"
              value="<?= $e($name) ?>"<?= in_array($fold((string) $name), $held, true) ? ' checked' : '' ?><?= $ro ?>>
            <label class="btn btn-sp btn-sm" for="g-<?= $i ?>">
              <?= $e($name) ?> <span class="text-faint"><?= $immunity ?? $t('admins.edit.gone') ?></span>
            </label>
          <?php endforeach ?>
          <?php if ($access->groups() === [] && $lost === []): ?>
            <span class="fs-8 text-faint"><?= $t('admins.nogroups') ?></span>
          <?php endif ?>
        </div>
      </div>
    <?php endif ?>
    <div class="col-12">
      <label class="form-label" for="a-permissions"><?= $t($isAdmin ? 'admins.own' : 'admins.permissions') ?></label>
      <textarea class="form-control mono" rows="4" id="a-permissions" name="permissions" spellcheck="false"<?= $ro ?>><?= $e(implode("\n", $entry['permissions'])) ?></textarea>
      <div class="form-text"><?= $t('admins.edit.permissions') ?></div>
      <details class="mt-1">
        <summary class="fs-8 text-muted2"><?= $t('admins.edit.known') ?></summary>
        <div class="d-flex flex-wrap gap-1 mt-2">
          <?php foreach ($known as $permission): ?><span class="sp-chip code"><?= $e($permission) ?></span><?php endforeach ?>
        </div>
      </details>
    </div>
    <div class="col-12">
      <span class="form-label d-block"><?= $t('admins.servers') ?></span>
      <label class="sp-perm">
        <input class="form-check-input mt-1" type="checkbox" name="everywhere" value="1"<?= $ro ?>>
        <span>
          <?= $t('admins.edit.everywhere') ?>
          <span class="d-block fs-8 text-faint"><?= $t('admins.edit.everywhere.note') ?></span>
        </span>
      </label>
      <?php foreach ($servers + array_fill_keys($gone, $t('admins.scope.unknown')) as $guid => $name): ?>
        <label class="sp-perm">
          <input class="form-check-input mt-1" type="checkbox" name="servers[]"
            value="<?= $e($guid) ?>"<?= in_array($fold((string) $guid), $on, true) ? ' checked' : '' ?><?= $ro ?>>
          <span class="min-w-0">
            <?= $e($name) ?>
            <span class="mono d-block fs-8 text-faint text-break"><?= $e($guid) ?></span>
          </span>
        </label>
      <?php endforeach ?>
    </div>
  </div>
  <?php if ($editable): ?>
    <div class="d-flex justify-content-between align-items-center mt-4">
      <?php if ($isNew): ?>
        <span></span>
      <?php else: ?>
        <button class="btn btn-danger btn-sm" form="admins-delete">
          <i class="bi bi-trash3-fill me-1"></i><?= $t('admins.edit.remove') ?>
        </button>
      <?php endif ?>
      <button class="btn btn-solid"><?= $t('admins.edit.save') ?></button>
    </div>
  <?php endif ?>
</form>
<?php if ($editable && !$isNew): ?>
  <form method="post" id="admins-delete" data-confirm="<?= $t("admins.edit.confirm.$type", ['name' => $entry['name']]) ?>"
    action="<?= $e($url("admins.$type.delete", [$param => $id])) ?>">
    <?= $csrf() ?>
  </form>
<?php endif ?>
