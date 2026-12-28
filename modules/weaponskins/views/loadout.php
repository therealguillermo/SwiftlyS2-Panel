<?php defined('SP_ROOT') || exit ?>
<?php if ($isOwn && $user->can('weaponskins.use')): ?>
  <div class="text-end mb-3">
    <a class="btn btn-primary btn-sm" href="<?= $e($url('weaponskins.index')) ?>">
      <i class="bi bi-crosshair me-1"></i><?= $t('weaponskins.edit') ?>
    </a>
  </div>
<?php endif ?>
<?php $isEmpty = $extras === [] ?>
<?php foreach ($teams as $team => ['worn' => $worn, 'agent' => $agent]):
  if ($worn === [] && $agent === null) { continue; };
  $isEmpty = false;
  ?>
  <h2 class="sp-section-title">
    <span>
      <i class="bi bi-circle-fill text-hue tone-<?= $team === 3 ? 'ct' : 't' ?> me-1"></i><?= $t("weaponskins.team.$team.long") ?>
    </span>
  </h2>
  <div class="sp-grid ws-loadout mb-4">
    <?php if ($agent !== null): ?>
      <div class="sp-tile rarity static r-<?= $agent['rarity'] ?>">
        <?= $v->partial('weaponskins::tile', [
          'image' => $agent['image'],
          'type' => $t('weaponskins.section.agents'),
          'name' => $agent['name'],
        ]) ?>
      </div>
    <?php endif ?>
    <?php foreach ($worn as ['item' => $item, 'skin' => $s]):
      $f = $catalog->finishes($item['id'])[$s->paint] ?? null;
      $stickers = array_filter($s->stickerIds());
      ?>
      <div class="sp-tile rarity static r-<?= $f['rarity'] ?? 1 ?>">
        <?php if ($s->isStatTrak): ?>
          <span class="sp-corner"><span class="sp-pill solid tone-t">ST™ <?= $fmt->number($s->kills) ?></span></span>
        <?php endif ?>
        <?= $v->partial('weaponskins::tile', [
          'image' => $f['image'] ?? $item['image'],
          'type' => $item['name'],
          'name' => $f === null ? $t('weaponskins.vanilla') : $f['name'] . ($f['phase'] === '' ? '' : " · $f[phase]"),
        ]) ?>
        <span class="fs-8 text-muted2 mono"><?= $t('weaponskins.wear.' . $s->exterior()) ?><?= $s->seed > 0 ? " · #$s->seed" : '' ?></span>
        <?php if ($s->nametag !== ''): ?><span class="fs-8 text-truncate">“<?= $e($s->nametag) ?>”</span><?php endif ?>
        <?php if ($stickers !== []): ?>
          <span class="ws-stickers">
            <?php foreach ($stickers as $id): $x = $catalog->all('stickers')[$id] ?? null ?>
              <?php if ($x !== null && $x['image'] !== ''): ?>
                <img src="<?= $e($x['image']) ?>" alt="<?= $e($x['name']) ?>" title="<?= $e($x['name']) ?>" loading="lazy">
              <?php endif ?>
            <?php endforeach ?>
          </span>
        <?php endif ?>
      </div>
    <?php endforeach ?>
  </div>
<?php endforeach ?>
<?php if ($extras !== []): ?>
  <h2 class="sp-section-title"><?= $t('weaponskins.team.all') ?></h2>
  <div class="sp-grid ws-loadout">
    <?php foreach ($extras as $kind => $x): ?>
      <div class="sp-tile rarity static r-<?= $x['rarity'] ?>">
        <?= $v->partial('weaponskins::tile', ['image' => $x['image'], 'type' => $t("weaponskins.section.$kind"), 'name' => $x['name']]) ?>
      </div>
    <?php endforeach ?>
  </div>
<?php endif ?>
<?php if ($isEmpty): ?>
  <div class="sp-empty"><i class="bi bi-crosshair"></i><?= $t('weaponskins.nothing') ?></div>
<?php endif ?>
