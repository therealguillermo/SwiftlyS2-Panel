<?php defined('SP_ROOT') || exit ?>
<h2 class="sp-section-title"><?= $t('ranks.combos') ?></h2>
<?php if ($combos === []): ?>
  <div class="sp-panel empty"><?= $t('ranks.nocombos') ?></div>
<?php else: ?>
  <div class="sp-rows">
    <?php foreach ($combos as $key => $count): ?>
      <div class="sp-row">
        <i class="bi bi-stars text-gold"></i>
        <span class="flex-grow-1"><?= $t(Modules\Ranks\Combos::name((string) $key, $names)) ?></span>
        <span class="sp-display fs-5 num"><?= $fmt->number($count) ?></span>
      </div>
    <?php endforeach ?>
  </div>
<?php endif ?>
