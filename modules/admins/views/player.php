<?php defined('SP_ROOT') || exit ?>
<?php $give = array_filter(['bans' => 'hammer', 'comms' => 'chat-left-text-fill'], static fn (string $list): bool => $user->can("admins.$list.create"), ARRAY_FILTER_USE_KEY) ?>
<?php if ($give !== []): ?>
  <div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ($give as $list => $icon): ?>
      <a class="btn btn-sp btn-sm" href="<?= $e($url("admins.$list.give", [], ['player' => $steamId])) ?>">
        <i class="bi bi-<?= $icon ?> me-1"></i><?= $t("admins.give.$list") ?>
      </a>
    <?php endforeach ?>
  </div>
<?php endif ?>
<?= $v->partial('admins::table', ['rows' => $rows, 'servers' => $servers, 'single' => true]) ?>
