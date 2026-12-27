<?php defined('SP_ROOT') || exit; $known = array_intersect_key(array_change_key_case($servers), array_flip(array_map('mb_strtolower', $list))) ?>
<span class="sp-badge tone-<?= $known === [] ? 'caution' : (count($known) === count($servers) ? 'gold' : 'info') ?>" title="<?= $e(implode(', ', $known)) ?>"><?= $t('admins.reach', ['count' => count($known), 'all' => count($servers)]) ?></span>
