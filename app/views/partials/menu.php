<?php defined('SP_ROOT') || exit ?>
<?php foreach ($chrome->menu() as $n): ?>
  <li>
    <a class="<?= $cls ?><?= $n->id === $active ? ' active' : '' ?>"<?= $n->id === $active ? ' aria-current="page"' : '' ?>
      href="<?= $e($n->url) ?>"<?= $n->opensNewTab ? ' target="_blank" rel="noopener"' : '' ?>>
      <i class="bi bi-<?= $e($n->icon) ?>"></i>
      <span class="label"><?= $t($n->label) ?></span>
    </a>
  </li>
<?php endforeach ?>
<?php if ($user->isStaff()): ?>
  <?php if ($separator): ?><li class="sp-sidenav-sep" role="separator"></li><?php endif ?>
  <li>
    <a class="<?= $cls ?><?= $active === 'admin' ? ' active' : '' ?>" href="<?= $e($url('admin')) ?>">
      <i class="bi bi-shield-lock-fill"></i>
      <span class="label"><?= $t('nav.admin') ?></span>
    </a>
  </li>
<?php endif ?>
