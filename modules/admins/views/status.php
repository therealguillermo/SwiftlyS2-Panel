<?php defined('SP_ROOT') || exit; $status = $p->status() ?>
<span class="sp-pill tone-<?= ['active' => 'danger', 'lifted' => 'success', 'expired' => 'faint'][$status] ?>"><?php if ($status === 'active'): ?><span class="sp-dot"></span><?php endif ?><?= $t('admins.status.' . ($status === 'lifted' && $p->kind === 'ban' ? 'unbanned' : $status)) ?></span>
