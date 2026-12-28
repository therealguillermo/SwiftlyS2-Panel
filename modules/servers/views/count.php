<?php

defined('SP_ROOT') || exit;

$bots = $server->source() === 'a2s' ? $server->live['bots'] ?? 0 : 0;
?>
<?php if (!$server->online): ?>
—<?php else: ?>
<?= $server->count() ?>
<?php if ($server->live !== null): ?>
<span class="text-faint">/<?= $server->live['max'] ?><?= $bots > 0 ? ' ' . $t('servers.bots', ['count' => $bots]) : '' ?></span>
<?php endif ?>
<?php endif ?>
