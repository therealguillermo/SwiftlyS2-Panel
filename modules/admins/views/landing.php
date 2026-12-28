<?php defined('SP_ROOT') || exit ?>
<section class="sp-shell h-100">
  <div class="sp-shell-head">
    <div><span class="sp-eyebrow"><?= $t('admins.punishments') ?></span><h2 class="sp-title"><?= $t('admins.recent') ?></h2></div>
    <a class="btn btn-sp btn-sm" href="<?= $e($url('admins.bans')) ?>"><?= $t('admins.all') ?> <i class="bi bi-chevron-right"></i></a>
  </div>
  <div class="sp-rule"></div>
  <div class="sp-shell-body">
    <div class="sp-rows">
      <?php foreach ($rows as $p): ?>
        <a class="sp-row" href="<?= $e($url($p->route(), ['id' => $p->ids[0]])) ?>">
          <span class="min-w-0 flex-grow-1">
            <span class="d-flex gap-2 align-items-center">
              <?= $v->partial('admins::kind', ['kind' => $p->kind]) ?>
              <span class="sp-player-name text-truncate"><?= $e($p->name()) ?></span>
            </span>
            <span class="sp-row-sub d-block text-truncate mt-1">
              <?= $e($p->reason) ?> ·
              <?= $p->isPermanent() ? $t('admins.permanent') : $fmt->span($p->length) ?> ·
              <?= $t('admins.ago', ['span' => $fmt->since($p->createdAt)]) ?>
            </span>
          </span>
          <span class="end"><?= $v->partial('admins::status', ['p' => $p]) ?></span>
        </a>
      <?php endforeach ?>
    </div>
    <?php if ($rows === []): ?>
      <div class="sp-empty"><i class="bi bi-shield-check"></i><?= $t('admins.none') ?></div>
    <?php endif ?>
  </div>
</section>
