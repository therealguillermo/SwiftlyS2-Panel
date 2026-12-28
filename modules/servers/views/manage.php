<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/admin', ['title' => $t('servers.manage'), 'active' => 'servers.manage']);
?>
<h2 class="sp-section-title"><?= $t('nav.servers') ?> <small><?= $t('servers.manage.note') ?></small></h2>
<?php if ($servers === []): ?>
  <div class="sp-panel empty mb-4"><?= $t('servers.none') ?></div>
<?php else: ?>
  <form method="post" class="mb-4" action="<?= $e($url('servers.manage.save')) ?>">
    <?= $csrf() ?>
    <datalist id="modes">
      <?php foreach ($modes ?: ['5v5', 'AWP', 'Retakes', 'Arenas', 'Deathmatch', 'Surf'] as $mode): ?>
        <option value="<?= $e($mode) ?>"></option>
      <?php endforeach ?>
    </datalist>
    <div class="d-flex flex-column gap-2">
      <?php foreach ($servers as $s):
        $m = $meta->of($s->guid);
        $field = 's[' . $e($s->guid) . ']';
        ?>
        <fieldset class="sp-panel">
          <legend class="fs-7 mb-2 d-flex flex-wrap gap-2 align-items-center">
            <span class="sp-dot tone-<?= $s->online ? 'success' : 'faint' ?>"></span>
            <span class="sp-display"><?= $e($s->reported) ?></span>
            <span class="mono fs-8 text-faint"><?= $e($s->address()) ?></span>
          </legend>
          <div class="row g-2 align-items-end">
            <div class="col-md-4">
              <label class="form-label w-100">
                <?= $t('servers.own') ?>
                <input class="form-control form-control-sm mt-1" name="<?= $field ?>[name]" maxlength="96"
                  value="<?= $e($m['name']) ?>" placeholder="<?= $e($s->reported) ?>">
              </label>
            </div>
            <div class="col-6 col-md-2">
              <label class="form-label w-100">
                <?= $t('servers.mode') ?>
                <input class="form-control form-control-sm mt-1" name="<?= $field ?>[mode]" maxlength="32" list="modes"
                  value="<?= $e($m['mode']) ?>" placeholder="Retakes">
              </label>
            </div>
            <div class="col-6 col-md-1">
              <label class="form-label w-100">
                <?= $t('servers.place') ?>
                <input class="form-control form-control-sm mt-1 mono" name="<?= $field ?>[order]" inputmode="numeric"
                  maxlength="3" value="<?= $m['order'] ?: '' ?>">
              </label>
            </div>
            <div class="col-md-3">
              <label class="form-label w-100">
                <?= $t('servers.query') ?>
                <input class="form-control form-control-sm mt-1 mono" name="<?= $field ?>[query]" maxlength="21"
                  value="<?= $e($m['query']) ?>" placeholder="<?= $e($s->address()) ?>">
              </label>
            </div>
            <div class="col-md-2 pb-2">
              <label class="fs-7 text-muted2">
                <input class="form-check-input me-1" type="checkbox" name="<?= $field ?>[hidden]"
                  value="1"<?= $m['hidden'] ? ' checked' : '' ?>><?= $t('servers.hide') ?>
              </label>
            </div>
          </div>
        </fieldset>
      <?php endforeach ?>
    </div>
    <div class="d-flex flex-wrap gap-3 justify-content-between mt-2">
      <span class="fs-8 text-faint"><?= $t('servers.manage.help') ?></span>
      <button class="btn btn-solid"><?= $t('servers.save') ?></button>
    </div>
  </form>
<?php endif ?>
<h2 class="sp-section-title"><?= $t('servers.maps') ?> <small><?= $t('servers.maps.note') ?></small></h2>
<form method="post" class="sp-panel mb-2" enctype="multipart/form-data" action="<?= $e($url('servers.picture')) ?>">
  <?= $csrf() ?>
  <div class="row g-2 align-items-end">
    <div class="col-md-4">
      <label class="form-label" for="m-map"><?= $t('servers.map') ?></label>
      <input class="form-control form-control-sm mono" id="m-map" name="map" required maxlength="64" list="maps" placeholder="de_mirage">
      <datalist id="maps">
        <?php foreach ($maps as $map): ?><option value="<?= $e($map) ?>"></option><?php endforeach ?>
      </datalist>
    </div>
    <div class="col-md-6">
      <label class="form-label" for="m-picture"><?= $t('servers.picture') ?></label>
      <input class="form-control form-control-sm" type="file" id="m-picture" name="picture" required
        accept="<?= App\Core\Site\Uploads::ACCEPT ?>">
    </div>
    <div class="col-md-2 text-end">
      <button class="btn btn-sp btn-sm"><?= $t('servers.upload') ?></button>
    </div>
  </div>
</form>
<div class="sp-grid">
  <?php foreach ($pictures as $map => $path): ?>
    <form method="post" class="sp-tile static p-0" action="<?= $e($url('servers.picture')) ?>">
      <?= $csrf() ?>
      <input type="hidden" name="map" value="<?= $e($map) ?>">
      <div class="sp-map">
        <img src="<?= $e($asset($path)) ?>" alt="">
        <span class="sp-corner">
          <button class="btn btn-danger btn-sm btn-icon" name="do" value="delete"
            aria-label="<?= $t('servers.picture.delete', ['map' => $map]) ?>">
            <i class="bi bi-trash3-fill"></i>
          </button>
        </span>
        <span class="sp-map-name"><span class="sp-map-code"><?= $e($map) ?></span></span>
      </div>
    </form>
  <?php endforeach ?>
</div>
