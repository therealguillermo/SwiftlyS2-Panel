<?php

defined('SP_ROOT') || exit;

$v->extend('layouts/admin', ['title' => $t('shop.history'), 'active' => 'shop.ledger']);

$here = static fn (array $change): array => array_filter($change + ['action' => $action] + $filter);
?>
<?= $v->partial('partials/figures', ['figures' => $figures, 'class' => 'mb-3']) ?>
<?php if ($isKept): ?>
  <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
    <div class="sp-tabs">
      <?php foreach (['', ...Modules\Shop\Ledger::ACTIONS] as $a): ?>
        <a class="sp-tab<?= $a === $action ? ' active' : '' ?>" href="<?= $e($url('shop.ledger', [], $here(['action' => $a]))) ?>">
          <?= $t('shop.action.' . ($a === '' ? 'all' : $a)) ?>
        </a>
      <?php endforeach ?>
    </div>
    <a class="sp-chip<?= isset($filter['web']) ? ' active' : '' ?>"
      href="<?= $e($url('shop.ledger', [], $here(['web' => isset($filter['web']) ? '' : '1']))) ?>">
      <?= $t('shop.webonly') ?>
    </a>
    <?= $getForm('shop.ledger', [], 'sp-search ms-auto') ?>
      <i class="bi bi-search"></i>
      <?php foreach (array_diff_key($here([]), ['q' => 1]) as $name => $value): ?>
        <input type="hidden" name="<?= $e($name) ?>" value="<?= $e($value) ?>">
      <?php endforeach ?>
      <input class="form-control" name="q" maxlength="64" value="<?= $e($filter['q'] ?? '') ?>"
        placeholder="<?= $t('shop.find') ?>" aria-label="<?= $t('shop.find') ?>">
    </form>
  </div>
<?php endif ?>
<?= $v->partial('shop::entries', ['entries' => $rows, 'isKept' => $isKept, 'showsPlayer' => true]) ?>
<?= $v->partial('partials/pager', [
  'route' => 'shop.ledger',
  'params' => [],
  'query' => $here([]),
  'page' => $page,
  'pages' => $page + ($hasMore ? 1 : 0),
]) ?>
