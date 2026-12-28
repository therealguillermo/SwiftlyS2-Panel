<?php

defined('SP_ROOT') || exit;

[$tone, $icon] = [
    'ban' => ['danger', 'hammer'],
    'gag' => ['info', 'chat-left-text-fill'],
    'mute' => ['t', 'mic-mute-fill'],
    'silence' => ['legend', 'volume-mute-fill'],
][$kind];
?>
<span class="sp-pill tone-<?= $tone ?>" title="<?= $t("admins.kind.$kind") ?>">
  <i class="bi bi-<?= $icon ?>"></i>
  <span class="admins-kind"><?= $t("admins.kind.$kind") ?></span>
</span>
