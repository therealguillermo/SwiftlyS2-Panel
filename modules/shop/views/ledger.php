<?php defined('SP_ROOT') || exit; $v->extend('layouts/admin', ['title' => $t('shop.history'), 'active' => 'shop.ledger']) ?>
<?php if ($isKept): ?><div class="sp-tabs mb-3"><?php foreach (['', ...Modules\Shop\Ledger::ACTIONS] as $a): ?><a class="sp-tab<?= $a === $action ? ' active' : '' ?>" href="<?= $e($url('shop.ledger', [], $a === '' ? [] : ['action' => $a])) ?>"><?= $t('shop.action.' . ($a === '' ? 'all' : $a)) ?></a><?php endforeach ?></div><?php endif ?>
<?= $v->partial('shop::entries', ['entries' => $rows, 'isKept' => $isKept, 'showsPlayer' => true]) ?>
<?= $v->partial('partials/pager', ['route' => 'shop.ledger', 'params' => [], 'query' => $action === '' ? [] : ['action' => $action], 'page' => $page, 'pages' => $page + ($hasMore ? 1 : 0)]) ?>
