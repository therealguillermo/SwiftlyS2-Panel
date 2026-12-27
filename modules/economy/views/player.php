<?php defined('SP_ROOT') || exit; ?>
<?= $v->partial('economy::balances', ['balances' => $balances]) ?>
<div class="mt-3"><?= $v->partial('economy::form', ['steamId' => $steamId, 'kinds' => $kinds]) ?></div>
