<?php defined('SP_ROOT') || exit; $v->extend('layouts/public', ['active' => 'home']) ?>
<?= $v->partial('partials/panels', ['panels' => $panels]) ?>
