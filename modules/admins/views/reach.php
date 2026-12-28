<?php

defined('SP_ROOT') || exit;

$known = array_intersect_key(array_change_key_case($servers), array_flip(array_map('mb_strtolower', $list)));
$tone = match (count($known)) {
    0 => 'caution',
    count($servers) => 'gold',
    default => 'info',
};
?>
<span class="sp-badge tone-<?= $tone ?>" title="<?= $e(implode(', ', $known)) ?>">
  <?= $t('admins.reach', ['count' => count($known), 'all' => count($servers)]) ?>
</span>
