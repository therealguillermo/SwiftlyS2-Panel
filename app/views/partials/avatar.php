<?php

defined('SP_ROOT') || exit;

preg_match('/[\p{L}\p{N}]/u', $name, $m);
$size ??= '';
$initial = $e($m[0] ?? '?');
$hasPicture = $name !== $steamId && ($picture ?? true);
?>
<span class="sp-avatar <?= $size ?> r-<?= 1 + (int) substr($steamId, -2) % 7 ?>">
  <?= $hasPicture ? App\Core\View\Avatars::mark($steamId, (string) $initial, $size === 'xl') : $initial ?>
</span>
