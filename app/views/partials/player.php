<?php defined('SP_ROOT') || exit ?>
<a class="sp-player" href="<?= $e($url('player', ['steamid' => $steamId])) ?>">
  <?= $v->partial('partials/avatar', ['name' => $name, 'steamId' => $steamId]) ?>
  <span class="min-w-0 d-block text-start">
    <span class="sp-player-name d-block"><?= $e($name) ?></span>
    <?php if (($sub ?? '') !== ''): ?><span class="sp-player-sub"><?= $e($sub) ?></span><?php endif ?>
  </span>
</a>
