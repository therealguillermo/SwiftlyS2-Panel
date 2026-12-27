<?php defined('SP_ROOT') || exit; ?>
<section class="sp-hero">
  <span class="sp-eyebrow"><?= $t('hero.eyebrow') ?></span>
  <h1 class="sp-hero-title"><?= $e($community) ?><br><span class="accent">CS2</span> <?= $t('hero.servers') ?></h1>
  <p class="sp-hero-lead"><?= $t('hero.lead') ?></p>
  <?php if ($user->isGuest()): ?><div class="d-flex flex-wrap gap-2 mt-4"><a class="btn btn-steam btn-lg" href="<?= $e($url('auth.steam')) ?>"><i class="bi bi-steam me-1"></i><?= $t('auth.signin') ?></a></div><?php endif ?>
</section>
