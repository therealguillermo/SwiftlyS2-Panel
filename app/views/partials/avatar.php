<?php defined('SP_ROOT') || exit;
preg_match('/[\p{L}\p{N}]/u', $name, $m); ?>
<span class="sp-avatar <?= $size ?? '' ?> r-<?= 1 + (int) substr($steamId, -2) % 7 ?>"><?= $e($m[0] ?? '?') ?></span>
