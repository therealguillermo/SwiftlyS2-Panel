<?php defined('SP_ROOT') || exit; $v->extend('install/base', ['title' => $t('install.locked')]) ?>
<p><?= $t('install.locked.note') ?></p><a class="btn btn-primary" href="<?= $e("$base/") ?>"><?= $t('install.open') ?></a>
