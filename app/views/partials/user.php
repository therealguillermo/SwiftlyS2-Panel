<?php defined('SP_ROOT') || exit ?>
<?php if ($user->isGuest()): ?>
  <div class="btn-group<?= $placement === 'top' ? '' : ' dropup w-100' ?>">
    <a class="btn btn-steam btn-sm" href="<?= $e($url('auth.steam')) ?>">
      <i class="bi bi-steam"></i> <span class="sp-signin"><?= $t('auth.signin') ?></span>
    </a>
    <button type="button" class="btn btn-steam btn-sm dropdown-toggle dropdown-toggle-split flex-grow-0"
      data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= $t('auth.more') ?>"></button>
    <ul class="dropdown-menu dropdown-menu-end">
      <li>
        <a class="dropdown-item" href="<?= $e($url('auth.steam', [], ['remember' => 1])) ?>"><i class="bi bi-steam me-2"></i><?= $t('auth.remember') ?></a>
      </li>
    </ul>
  </div>
  <?php return ?>
<?php endif ?>
<?php $role = $user->topRole() ?>
<div class="<?= $placement === 'top' ? 'dropdown' : 'dropup' ?>">
  <a class="sp-user" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
    <?= $v->partial('partials/avatar', ['name' => $user->name, 'steamId' => $user->steamId]) ?>
    <span class="d-none d-md-block text-start min-w-0">
      <span class="sp-user-name d-block text-truncate"><?= $e($user->name) ?></span>
      <?php if ($role !== null): ?><span class="sp-user-role role-<?= $role->id ?> role-name"><?= $e($role->name) ?></span><?php endif ?>
    </span>
    <i class="bi bi-chevron-<?= $placement === 'top' ? 'down' : 'up' ?> text-faint small ms-auto"></i>
  </a>
  <ul class="dropdown-menu<?= $placement === 'left' ? '' : ' dropdown-menu-end' ?>">
    <li><h6 class="dropdown-header"><?= $t('auth.signedin') ?></h6></li>
    <li>
      <a class="dropdown-item" href="<?= $e($url('player', ['steamid' => (string) $user->steamId])) ?>"><i class="bi bi-person-vcard me-2"></i><?= $t('hero.profile') ?></a>
    </li>
    <li><a class="dropdown-item" href="<?= $e($url('account')) ?>"><i class="bi bi-sliders me-2"></i><?= $t('account.title') ?></a></li>
    <?php if ($user->isStaff()): ?>
      <li>
        <a class="dropdown-item" href="<?= $e($url('admin')) ?>"><i class="bi bi-shield-lock-fill me-2"></i><?= $t('nav.adminarea') ?></a>
      </li>
    <?php endif ?>
    <li>
      <form method="post" action="<?= $e($url('auth.logout')) ?>">
        <?= $csrf() ?><button class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i><?= $t('auth.signout') ?></button>
      </form>
    </li>
  </ul>
</div>
