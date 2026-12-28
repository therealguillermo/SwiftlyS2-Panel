<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/admin', [
    'title' => $t('admin.theme'),
    'active' => 'admin.theme',
    'scripts' => ['assets/js/theme-editor.js'],
    'actions' => new App\Core\View\Raw(
        '<span class="sp-pill lg tone-accent" data-preset-name></span>'
        . '<label class="btn btn-sp btn-sm mb-0"><i class="bi bi-upload me-1"></i>' . $t('theme.import')
        . '<input type="file" accept="application/json" hidden data-import></label>'
        . '<button class="btn btn-sp btn-sm" type="button" data-export><i class="bi bi-download me-1"></i>' . $t('theme.export') . '</button>'
        . '<button class="btn btn-solid btn-sm" form="theme"><i class="bi bi-check2-circle me-1"></i>' . $t('theme.save') . '</button>',
    ),
]);

$pairs = array_map(
    static fn (string $pair): string => (string) $t("theme.contrast.$pair"),
    ['text', 'muted', 'faint', 'accent', 'ink', 'gold'],
);

$row = static function (string $token, string|App\Core\I18n\Phrase $label) use ($e, $t, $tokens): void {
?>
  <div class="sp-token">
    <input type="color" class="form-control form-control-color" value="<?= $e($tokens[$token]) ?>"
      data-token="<?= $e($token) ?>" aria-label="<?= $t($label) ?>">
    <span class="fs-7 fw-semibold"><?= $t($label) ?></span>
    <input class="form-control form-control-sm mono" value="<?= $e($tokens[$token]) ?>" data-hex="<?= $e($token) ?>"
      maxlength="7" aria-label="<?= $t($label) ?> hex">
  </div>
<?php
};
?>
<form method="post" id="theme" action="<?= $e($url('admin.theme.save')) ?>" data-presets="<?= $e(json_encode($presets)) ?>"
  data-custom="<?= $t('theme.custom') ?>" data-refused="<?= $t('theme.notheme') ?>"
  data-large="<?= $t('theme.contrast.large') ?>" data-fail="<?= $t('theme.contrast.fail') ?>">
  <?= $csrf() ?>
  <input type="hidden" name="preset" value="<?= $e($preset) ?>"><input type="hidden" name="tokens"
    value="<?= $e(json_encode(array_intersect_key($tokens, array_merge(...array_values($groups))))) ?>">
</form>
<div class="row g-4">
  <div class="col-xl-7">
    <h2 class="sp-section-title"><?= $t('theme.presets') ?> <small><?= $t('theme.presets.note') ?></small></h2>
    <div class="sp-grid sp-grid-150 mb-4">
      <?php foreach ($presets as $id => $p): ?>
        <button class="sp-preset" type="button" data-preset="<?= $e($id) ?>">
          <svg viewBox="0 0 4 1" preserveAspectRatio="none" aria-hidden="true">
            <?php foreach (['--sp-accent', '--sp-accent-strong', '--sp-tile', '--sp-bg'] as $i => $token): ?>
              <rect x="<?= $i ?>" width="1" height="1" fill="<?= $e($p['tokens'][$token]) ?>"/>
            <?php endforeach ?>
          </svg>
          <span class="sp-display fs-6"><?= $e($p['label']) ?></span>
          <span class="fs-8 text-faint"><?= $e($p['note']) ?></span>
        </button>
      <?php endforeach ?>
    </div>
    <?php foreach (['brand', 'signals', 'teams', 'surfaces', 'text'] as $group): ?>
      <h2 class="sp-section-title mt-2"><?= $t("theme.group.$group") ?></h2>
      <div class="mb-3"><?php foreach ($groups[$group] as $token => $label) { $row($token, $label); } ?></div>
    <?php endforeach ?>
    <h2 class="sp-section-title mt-2"><?= $t('theme.shape') ?></h2>
    <div class="sp-panel mb-3">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label" for="radius"><?= $t('theme.radius') ?></label><input type="range" class="form-range"
            min="0" max="12" id="radius" value="<?= (int) $tokens['--sp-radius'] ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label" for="glass"><?= $t('theme.opacity') ?></label><input type="range" class="form-range"
            min="60" max="100" id="glass" value="<?= (int) $tokens['--sp-shell-opacity'] ?>">
        </div>
        <div class="col-12">
          <label class="form-label" for="font"><?= $t('theme.font') ?></label>
          <select class="form-select" id="font">
            <?php foreach ($fonts as $font): ?>
              <option value="<?= $e($font) ?>"<?= $font === $tokens['--sp-font-display'] ? ' selected' : '' ?>>
                <?= $e(trim(strtok($font, ','), '"')) ?>
              </option>
            <?php endforeach ?>
          </select>
        </div>
      </div>
    </div>
    <details class="mb-3">
      <summary class="sp-section-title"><?= $t('theme.game') ?> <small><?= $t('theme.game.note') ?></small></summary>
      <?php foreach (['rarity', 'wear', 'rating'] as $group): ?>
        <div class="sp-stat-label mt-3 mb-1"><?= $t("theme.group.$group") ?></div>
        <?php foreach ($groups[$group] as $token => $label) { $row($token, $label); } ?>
      <?php endforeach ?>
    </details>
  </div>
  <div class="col-xl-5">
    <div class="sp-sticky">
      <div class="sp-shell">
        <div class="sp-shell-head">
          <div><span class="sp-eyebrow"><?= $t('theme.preview') ?></span><h2 class="sp-title fs-4"><?= $e($community) ?></h2></div>
        </div>
        <div class="sp-rule"></div>
        <div class="sp-shell-body">
          <div class="d-flex flex-wrap gap-1 mb-3">
            <span class="sp-pill tone-danger"><?= $t('theme.sample.active') ?></span>
            <span class="sp-pill tone-success"><?= $t('theme.sample.unbanned') ?></span>
            <span class="sp-pill tone-ct">CT</span>
            <span class="sp-pill tone-t">T</span>
          </div>
          <div class="d-flex flex-wrap gap-2 mb-3">
            <button type="button" class="btn btn-primary btn-sm"><?= $t('theme.sample.primary') ?></button>
            <button type="button" class="btn btn-solid btn-sm"><?= $t('theme.sample.solid') ?></button>
            <button type="button" class="btn btn-danger btn-sm"><?= $t('theme.sample.danger') ?></button>
            <button type="button" class="btn btn-sp btn-sm"><?= $t('theme.sample.control') ?></button>
          </div>
          <div class="sp-rows">
            <div class="sp-row chosen">
              <span class="sp-display">1</span>
              <span class="flex-grow-1"><?= $t('theme.sample.player') ?></span>
            </div>
            <div class="sp-row hover">
              <span class="sp-display text-faint">2</span>
              <span class="flex-grow-1"><?= $t('theme.sample.player') ?></span>
            </div>
          </div>
        </div>
      </div>
      <h2 class="sp-section-title mt-4"><?= $t('theme.contrast') ?> <small>WCAG 2.1</small></h2>
      <div class="sp-panel" data-contrast
        data-pairs="<?= $e(json_encode($pairs)) ?>"></div>
    </div>
  </div>
</div>
