<?php defined('SP_ROOT') || exit ?>
<section class="sp-hero<?= $site['hero'] === '' ? '' : ' pictured' ?>">
  <?php if ($site['hero'] !== ''): ?><img class="sp-hero-image" src="<?= $e($asset($site['hero'])) ?>" alt=""><?php endif ?>
  <span class="sp-eyebrow"><?= $site['eyebrow'] === '' ? $t('hero.eyebrow') : $e($site['eyebrow']) ?></span>
  <h1 class="sp-hero-title">
    <?php if ($site['title'] !== ''): ?>
      <?= $e($site['title']) ?>
    <?php else: ?>
      <?= $e($community) ?><br><span class="accent">CS2</span> <?= $t('hero.servers') ?>
    <?php endif ?>
  </h1>
  <p class="sp-hero-lead"><?= $site['lead'] === '' ? $t('hero.lead') : nl2br($e($site['lead']), false) ?></p>
  <div class="d-flex flex-wrap gap-2 mt-4">
    <?php if ($user->isGuest()): ?>
      <a class="btn btn-steam btn-lg" href="<?= $e($url('auth.steam')) ?>"><i class="bi bi-steam me-1"></i><?= $t('auth.signin') ?></a>
    <?php else: ?>
      <a class="btn btn-solid btn-lg" href="<?= $e($url('player', ['steamid' => (string) $user->steamId])) ?>">
        <i class="bi bi-person-vcard me-1"></i><?= $t('hero.profile') ?>
      </a>
    <?php endif ?>
    <?php if ($play !== null): ?>
      <a class="btn btn-sp btn-lg" href="<?= $e($play) ?>">
        <i class="bi bi-play-fill me-1"></i><?= $site['button'] === '' ? $t('hero.play') : $e($site['button']) ?>
      </a>
    <?php endif ?>
  </div>
  <?= $v->partial('partials/figures', ['figures' => $figures, 'class' => 'mt-4']) ?>
</section>
