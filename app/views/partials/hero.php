<?php defined('SP_ROOT') || exit; ?>
<section class="sp-hero">
  <span class="sp-eyebrow"><?= $t('hero.eyebrow') ?></span>
  <h1 class="sp-hero-title"><?= $e($community) ?><br><span class="accent">CS2</span> <?= $t('hero.servers') ?></h1>
  <p class="sp-hero-lead"><?= $t('hero.lead') ?></p>
  <div class="d-flex flex-wrap gap-2 mt-4"><?php if ($user->isGuest()): ?><a class="btn btn-steam btn-lg" href="<?= $e($url('auth.steam')) ?>"><i class="bi bi-steam me-1"></i><?= $t('auth.signin') ?></a>
    <?php else: ?><a class="btn btn-solid btn-lg" href="<?= $e($url('player', ['steamid' => (string) $user->steamId])) ?>"><i class="bi bi-person-vcard me-1"></i><?= $t('hero.profile') ?></a><?php endif ?></div>
</section>
