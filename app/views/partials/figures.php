<?php defined('SP_ROOT') || exit ?>
<?php if ($figures !== []): ?>
  <div class="sp-kpis <?= $e($class ?? '') ?>">
    <?php foreach ($figures as [$f, $value, $of]): ?>
      <div class="sp-kpi tone-<?= $e($f->tone) ?>">
        <i class="bi bi-<?= $e($f->icon) ?>"></i>
        <div class="sp-stat">
          <span class="sp-stat-value">
            <?= $fmt->number($value) ?><?php if ($of !== null): ?><small>/<?= $fmt->number($of) ?></small><?php endif ?>
          </span>
          <span class="sp-stat-label"><?= $t($f->label) ?></span>
        </div>
      </div>
    <?php endforeach ?>
  </div>
<?php endif ?>
