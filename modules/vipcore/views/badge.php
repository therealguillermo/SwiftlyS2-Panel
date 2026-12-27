<?php defined('SP_ROOT') || exit; ?>
<span class="sp-pill tone-<?= $tone ?>"><i class="bi bi-gem"></i><?= $e($grant->group) ?> · <?= $grant->expires === 0 ? $t('vipcore.badge.forever') : $t('vipcore.badge.left', ['span' => $fmt->span($grant->left())]) ?></span>
