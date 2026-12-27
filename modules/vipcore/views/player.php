<?php defined('SP_ROOT') || exit; ?>
<?= $v->partial('vipcore::table', ['rows' => $rows, 'groups' => $groups, 'servers' => $servers]) ?>
<?php if ($rows === []): ?><div class="sp-empty"><i class="bi bi-gem"></i><?= $t('vipcore.none.player') ?></div><?php endif ?>
<div class="mt-3"><?= $v->partial('vipcore::form', ['steamId' => $steamId, 'groups' => $groups, 'servers' => $servers]) ?></div>
