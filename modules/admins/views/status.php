<?php

defined('SP_ROOT') || exit;

$status = $p->status();
$tone = ['active' => 'danger', 'lifted' => 'success', 'expired' => 'faint'][$status];
$label = $status === 'lifted' && $p->kind === 'ban' ? 'unbanned' : $status;
?>
<span class="sp-pill tone-<?= $tone ?>">
  <?php if ($status === 'active'): ?><span class="sp-dot"></span><?php endif ?>
  <?= $t("admins.status.$label") ?>
</span>
