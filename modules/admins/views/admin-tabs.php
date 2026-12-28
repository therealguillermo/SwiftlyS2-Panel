<?php defined('SP_ROOT') || exit ?>
<nav class="sp-tabs mb-3">
  <?php foreach (['list' => 'admins', 'groups' => 'groups', 'exclusions' => 'exclusions'] as $id => $label): ?>
    <a class="sp-tab<?= $id === $tab ? ' active' : '' ?>"<?= $id === $tab ? ' aria-current="page"' : '' ?> href="<?= $e($url("admins.$id")) ?>">
      <?= $t("admins.tab.$label") ?>
    </a>
  <?php endforeach ?>
</nav>
