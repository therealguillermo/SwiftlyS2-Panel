<?php defined('SP_ROOT') || exit; $v->extend('layouts/admin', ['title' => $t('admins.admins'), 'active' => 'admins.list', 'actions' => '<span class="sp-pill lg tone-muted">' . $t('admins.readonly') . '</span>']); $list = $access->exclusions() ?>
<?= $v->partial('admins::admin-tabs', ['tab' => 'exclusions']) ?>
<div class="sp-callout mb-3"><i class="bi bi-shield-shaded"></i><div><?= $t('admins.exclusions.note') ?></div></div>
<div class="sp-rows"><?php foreach ($list as $x): ?><div class="sp-row"><?= $v->partial('partials/player', ['steamId' => $x['steamId'], 'name' => $x['name'], 'sub' => $x['steamId']]) ?><span class="end fs-8 text-faint"><?= $t('admins.exclusions.by', ['admin' => $x['admin'], 'span' => $fmt->since($x['createdAt'])]) ?></span></div><?php endforeach ?></div>
<?php if ($list === []): ?><div class="sp-empty"><i class="bi bi-shield"></i><?= $t('admins.exclusions.none') ?></div><?php endif ?>
