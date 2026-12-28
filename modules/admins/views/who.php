<?php

defined('SP_ROOT') || exit;

$name = $p->name($user->can('admins.ip.view'));
?>
<?php if ($p->hasPlayer()): ?>
<?= $v->partial('partials/player', ['steamId' => $p->steamId, 'name' => $name]) ?>
<?php else: ?>
<span class="sp-player">
  <?= $v->partial('partials/avatar', ['name' => '?', 'steamId' => '00']) ?>
  <span>
    <span class="sp-player-name d-block"><?= $e($name) ?></span>
    <span class="sp-player-sub"><?= $t('admins.iponly') ?></span>
  </span>
</span>
<?php endif ?>
