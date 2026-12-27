<?php defined('SP_ROOT') || exit; ?>
<div class="sp-map <?= $server->mapClass() ?> <?= $e($class ?? '') ?>"><?= $corners ?? '' ?><span class="sp-map-name"><?= $server->map() === '' ? $t('servers.nomap') : $e($server->mapTitle()) ?><?php if ($server->map() !== '' && ($class ?? '') !== 'mini'): ?><span class="sp-map-code"><?= $e($server->map()) ?></span><?php endif ?></span></div>
