<?php defined('SP_ROOT') || exit;
if (!$server->online): ?>—<?php else: ?><?= $server->count() ?><?php if ($server->live !== null): ?><span class="text-faint">/<?= $server->live['max'] ?><?= $server->live['bots'] > 0 && $server->source() === 'a2s' ? ' ' . $t('servers.bots', ['count' => $server->live['bots']]) : '' ?></span><?php endif; endif ?>
