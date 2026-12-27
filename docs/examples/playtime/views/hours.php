<?php defined('SP_ROOT') || exit; ?>
<h2 class="sp-section-title"><?= $t('playtime.title') ?></h2>
<span class="sp-stat-value playtime-hours"><?= $fmt->playtime($minutes * 60) ?></span>
<?php if ($minutes > 0 && $user->can('playtime.manage')): ?>
  <form method="post" class="mt-2" data-confirm="<?= $t('playtime.reset.confirm') ?>" action="<?= $e($url('playtime.reset')) ?>">
    <?= $csrf() ?><input type="hidden" name="steamid" value="<?= $steamId ?>">
    <button class="btn btn-danger btn-sm"><?= $t('playtime.reset') ?></button>
  </form>
<?php endif ?>
