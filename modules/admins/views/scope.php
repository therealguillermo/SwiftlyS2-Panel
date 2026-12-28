<?php defined('SP_ROOT') || exit ?>
<?php if ($p->global): ?>
<span class="sp-badge tone-gold"><i class="bi bi-globe2"></i><?= $t('admins.scope.global') ?></span>
<?php else: ?>
<span class="sp-badge tone-info admins-scope" title="<?= $e($servers[$p->server] ?? $p->server) ?>">
  <i class="bi bi-hdd-network"></i>
  <span class="text-truncate"><?= isset($servers[$p->server]) ? $e($servers[$p->server]) : $t('admins.scope.unknown') ?></span>
</span>
<?php endif ?>
