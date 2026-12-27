<?php defined('SP_ROOT') || exit;
if ($period === Modules\Ranks\Leaderboard::ALL_TIME) { echo $t('ranks.alltime'); return; }
[$key, $values] = $board->label($period);
echo $t($key, isset($values['month']) ? ['month' => (string) $t($values['month'])] + $values : $values);
