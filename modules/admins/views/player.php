<?php defined('SP_ROOT') || exit; ?>
<?= $v->partial('admins::table', ['rows' => $rows, 'servers' => $servers, 'single' => true]) ?>
