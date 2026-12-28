<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/public', [
    'title' => (string) $t('weaponskins.changer'),
    'active' => 'weaponskins.index',
    'scripts' => ['modules/weaponskins/public/weaponskins.js'],
]);

[$route, $params, $query] = $here;
$keep = $teams === [] ? [] : ['team' => $team];
?>
<section class="sp-shell">
  <div class="sp-shell-head">
    <div>
      <span class="sp-eyebrow"><?= $t('weaponskins.changer') ?></span>
      <h1 class="sp-title"><?= $t("weaponskins.section.$section") ?></h1>
    </div>
    <?php if ($teams === []): ?>
      <span class="sp-pill lg tone-muted"><?= $t('weaponskins.team.all') ?></span>
    <?php else: ?>
      <nav class="sp-tabs" aria-label="<?= $t('weaponskins.teams') ?>">
        <?php foreach ($teams as $id): ?>
          <a class="sp-tab<?= $id === $team ? ' active' : '' ?>"<?= $id === $team ? ' aria-current="true"' : '' ?>
            href="<?= $e($url($route, $params, ['team' => $id] + $query)) ?>">
            <?php if ($id !== 'both'): ?><i class="bi bi-circle-fill text-hue tone-<?= $id === '3' ? 'ct' : 't' ?>"></i><?php endif ?>
            <?= $t("weaponskins.team.$id") ?>
          </a>
        <?php endforeach ?>
      </nav>
    <?php endif ?>
  </div>
  <div class="sp-rule"></div>
  <div class="sp-shell-body">
    <div class="sp-locker">
      <aside class="sp-side" aria-label="<?= $t('weaponskins.changer') ?>">
        <?php foreach ($sections as $id => $s): ?>
          <a
            class="sp-side-item<?= $s['need'] === null ? '' : ' locked' ?><?= $id === $section ? ' active' : '' ?>"<?= $id === $section ? ' aria-current="page"' : '' ?>
            href="<?= $e($url('weaponskins.section', ['section' => $id], $keep)) ?>">
            <i class="bi bi-<?= $s['icon'] ?>"></i>
            <?= $t("weaponskins.section.$id") ?>
            <?php if ($s['need'] === null): ?><span class="count"><?= $s['count'] ?></span><?php endif ?>
          </a>
        <?php endforeach ?>
        <div class="sp-side-sep"></div>
        <div class="sp-panel fs-8 text-muted2 ws-note">
          <i class="bi bi-arrow-repeat text-info2 me-1"></i><?= $t('weaponskins.apply') ?>
        </div>
      </aside>
      <div class="min-w-0">
        <?php if ($isIncomplete): ?>
          <div class="sp-callout tone-caution mb-3">
            <i class="bi bi-plug"></i>
            <div><?= $t('weaponskins.incomplete') ?></div>
          </div>
        <?php endif ?>
        <?= $v->content() ?>
      </div>
    </div>
  </div>
</section>
