<?php defined('SP_ROOT') || exit;
if ($online): ?><span class="sp-pill tone-success"><span class="sp-dot live"></span><?= $t('admins.online') ?></span><?php endif;
if ($staff): ?><span class="sp-pill tone-legend"><i class="bi bi-shield-fill-check"></i><?= $t('admins.staff') ?></span><?php endif;
foreach ($active as $kind): ?><span class="sp-pill tone-danger"><?= $t("admins.held.$kind") ?></span><?php endforeach ?>
