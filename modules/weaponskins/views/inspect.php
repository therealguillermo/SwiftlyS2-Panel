<?php

defined('SP_ROOT') || exit;

$v->extend('weaponskins::locker', $locker);
$tones = ['fn' => 'success', 'mw' => 'success', 'ft' => 'caution', 'ww' => 't', 'bs' => 'danger'];
$number = static fn (float $n): string => rtrim(rtrim(number_format($n, 6, '.', ''), '0'), '.');
$off = static fn (string $key): string => $may[$key] ? '' : ' disabled';
$need = static fn (string $key) => $v->partial('weaponskins::need', ['may' => $may[$key], 'need' => $needs[$key]]);

$name = ($section === 'weapons' ? '' : '★ ') . "$item[name] | $finish[name]" . ($finish['phase'] === '' ? '' : " ($finish[phase])");
?>
<div class="ws-inspect">
  <div class="mb-3">
    <a class="btn btn-sp btn-sm" href="<?= $e($url('weaponskins.item', ['def' => $item['id']], ['team' => $team])) ?>">
      <i class="bi bi-chevron-left"></i> <?= $e($item['name']) ?>
    </a>
  </div>
  <div class="ws-hero r-<?= $finish['rarity'] ?> mb-3">
    <?php if ($finish['image'] !== ''): ?><img src="<?= $e($finish['image']) ?>" alt=""><?php endif ?>
    <div class="bar"></div>
    <h2 class="sp-display fs-4 m-0"><?= $e($name) ?></h2>
  </div>
  <form method="post" action="<?= $e($url('weaponskins.save', ['def' => $item['id'], 'paint' => $finish['paint']])) ?>">
    <?= $csrf() ?>
    <div class="ws-field<?= $may['Wear'] ? '' : ' locked' ?>">
      <label class="form-label mb-0" for="ws-wear"><?= $t('weaponskins.wear') ?><?= $need('Wear') ?></label>
      <div data-ws-wear>
        <div class="d-flex justify-content-between align-items-center">
          <span>
            <?php foreach ($tones as $id => $tone): ?>
<span class="sp-pill tone-<?= $tone ?>" data-exterior="<?= $id ?>"<?= $id === $skin->exterior() ? '' : ' hidden' ?>><?= $t("weaponskins.wear.$id") ?></span><?php endforeach ?>
          </span>
          <input class="form-control form-control-sm mono text-end ws-short" id="ws-wear" name="wear" inputmode="decimal"
            value="<?= $number($skin->wear) ?>"<?= $off('Wear') ?>>
        </div>
        <div class="sp-wear" data-val="<?= $number($skin->wear) ?>" data-min="<?= $number($finish['min']) ?>"
          data-max="<?= $number($finish['max']) ?>">
          <span class="out-lo"></span><span class="lit"></span><span class="out-hi"></span><span class="knob"></span><input
            type="range" min="0" max="1" step="0.0001" value="<?= $number($skin->wear) ?>"
            aria-label="<?= $t('weaponskins.wear') ?>"<?= $off('Wear') ?>>
        </div>
        <div class="sp-wear-legend" aria-hidden="true"><span>FN</span><span>MW</span><span>FT</span><span>WW</span><span>BS</span></div>
        <?php if ($finish['min'] > 0 || $finish['max'] < 1): ?>
          <div class="form-text">
            <?= $t('weaponskins.wear.range', ['min' => $number($finish['min']), 'max' => $number($finish['max'])]) ?>
          </div>
        <?php endif ?>
      </div>
    </div>
    <div class="ws-field<?= $may['Seed'] ? '' : ' locked' ?>">
      <label class="form-label mb-0" for="ws-seed"><?= $t('weaponskins.seed') ?><?= $need('Seed') ?></label>
      <input class="form-control form-control-sm mono ws-short" type="number" min="0" max="<?= max(999, $skin->seed) ?>"
        id="ws-seed" name="seed" value="<?= $skin->seed ?>" required<?= $off('Seed') ?>>
    </div>
    <?php if ($section !== 'gloves'): ?>
      <div class="ws-field<?= $may['StatTrak'] ? '' : ' locked' ?>">
        <label class="form-label mb-0" for="ws-stattrak"><?= $t('weaponskins.stattrak') ?><?= $need('StatTrak') ?></label>
        <div class="d-flex align-items-center gap-3">
          <div class="form-check form-switch m-0">
            <input class="form-check-input" type="checkbox" role="switch" id="ws-stattrak" name="stattrak"
              value="1"<?= $skin->isStatTrak ? ' checked' : '' ?><?= $off('StatTrak') ?>>
          </div>
          <input type="hidden" name="kills_shown" value="<?= $skin->kills ?>">
          <input class="form-control form-control-sm mono ws-short" type="number" min="0" max="2147483647" name="kills"
            value="<?= $skin->kills ?>"
            aria-label="<?= $t('weaponskins.kills') ?>"<?= $may['StatTrak'] ? '' : ' readonly' ?>>
        </div>
      </div>
      <div class="ws-field<?= $may['Nametag'] ? '' : ' locked' ?>">
        <label class="form-label mb-0" for="ws-nametag"><?= $t('weaponskins.nametag') ?><?= $need('Nametag') ?></label>
        <input class="form-control form-control-sm" maxlength="32" id="ws-nametag" name="nametag"
          value="<?= $e($skin->nametag) ?>" placeholder="<?= $t('weaponskins.nametag.none') ?>"<?= $off('Nametag') ?>>
      </div>
    <?php endif ?>
    <?php if ($section === 'weapons'): ?>
      <div class="ws-field<?= $may['Stickers'] ? '' : ' locked' ?>">
        <span class="form-label mb-0"><?= $t('weaponskins.stickers') ?><?= $need('Stickers') ?></span>
        <div class="ws-slots">
          <?php foreach ($skin->stickerIds() as $i => $id): ?>
            <?= $v->partial('weaponskins::slot', [
              'kind' => 'stickers',
              'field' => 'sticker[]',
              'id' => $id,
              'list' => $stickers,
              'label' => $t('weaponskins.sticker.slot', ['slot' => $i + 1]),
              'number' => $i + 1,
              'enabled' => $may['Stickers'],
            ]) ?>
          <?php endforeach ?>
        </div>
      </div>
      <div class="ws-field<?= $may['Keychains'] ? '' : ' locked' ?>">
        <span class="form-label mb-0"><?= $t('weaponskins.charm') ?><?= $need('Keychains') ?></span>
        <div class="ws-slots">
          <?= $v->partial('weaponskins::slot', [
            'kind' => 'charms',
            'field' => 'charm',
            'id' => $skin->charmId(),
            'list' => $charms,
            'label' => $t('weaponskins.charm'),
            'enabled' => $may['Keychains'],
          ]) ?>
        </div>
      </div>
    <?php endif ?>
    <fieldset class="ws-field">
      <legend class="form-label mb-0"><?= $t('weaponskins.teams') ?></legend>
      <div class="d-flex flex-wrap gap-3">
        <?php foreach ([2, 3] as $id): ?>
          <label class="form-check">
            <input class="form-check-input" type="checkbox" name="teams[]"
              value="<?= $id ?>"<?= $team === 'both' || $team === (string) $id ? ' checked' : '' ?>>
            <span class="form-check-label"><?= $t("weaponskins.team.$id.long") ?></span>
          </label>
        <?php endforeach ?>
      </div>
    </fieldset>
    <div class="d-flex flex-wrap gap-2 justify-content-end mt-3">
      <?php if ($isSaved): ?>
        <button class="btn btn-danger" form="ws-remove"><i class="bi bi-trash3-fill me-1"></i><?= $t('weaponskins.remove') ?></button>
      <?php endif ?>
      <button class="btn btn-solid"><i class="bi bi-check2-circle me-1"></i><?= $t('weaponskins.save') ?></button>
    </div>
  </form>
  <?php if ($isSaved): ?>
    <form method="post" id="ws-remove" data-confirm="<?= $t('weaponskins.remove.confirm', ['name' => $item['name']]) ?>"
      action="<?= $e($url('weaponskins.remove', ['def' => $item['id']])) ?>">
      <?= $csrf() ?><input type="hidden" name="team" value="<?= $e($team) ?>">
    </form>
  <?php endif ?>
</div>
<?php if ($section === 'weapons') { echo $v->partial('weaponskins::picker'); } ?>
