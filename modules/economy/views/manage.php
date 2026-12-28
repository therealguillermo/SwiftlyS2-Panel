<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/admin', ['title' => $t('economy.balances'), 'active' => 'economy.manage']);
?>
<?= $v->partial('economy::form', ['steamId' => null, 'kinds' => $kinds]) ?>
<?php if (count($kinds) > 1): ?>
  <div class="sp-tabs mt-3">
    <?php foreach ($kinds as $kind): ?>
      <a class="sp-tab<?= $kind === $wallet ? ' active' : '' ?>" href="<?= $e($url('economy.manage', [], ['wallet' => $kind])) ?>">
        <?= $e($kind) ?>
      </a>
    <?php endforeach ?>
  </div>
<?php endif ?>
<div class="mt-3">
  <?= $v->partial('economy::table', [
    'rows' => $rows,
    'names' => $names,
    'page' => $page,
    'total' => $total,
    'route' => 'economy.manage',
    'params' => [],
    'query' => ['wallet' => $wallet],
  ]) ?>
</div>
