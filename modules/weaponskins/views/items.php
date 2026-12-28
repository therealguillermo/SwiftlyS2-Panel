<?php

defined('SP_ROOT') || exit;

$v->extend('weaponskins::locker', $locker);
?>
<?php if ($counts !== []): ?>
  <nav class="sp-tabs mb-3" aria-label="<?= $t('weaponskins.section.weapons') ?>">
    <?php foreach ($counts as $id => $count): ?>
      <a class="sp-tab<?= $id === $category ? ' active' : '' ?>"<?= $id === $category ? ' aria-current="true"' : '' ?>
        href="<?= $e($url('weaponskins.section', ['section' => 'weapons'], ['category' => $id, 'team' => $team])) ?>">
        <?= $t("weaponskins.category.$id") ?>
        <span class="count"><?= $count ?></span>
      </a>
    <?php endforeach ?>
  </nav>
<?php endif ?>
<div class="sp-grid">
  <?php foreach ($items as $def => ['item' => $item, 'image' => $image, 'finish' => $finish, 'isWorn' => $isWorn]): ?>
    <a class="sp-tile rarity r-<?= $finish['rarity'] ?? ($section === 'weapons' ? 1 : 6) ?><?= $isWorn ? ' chosen' : '' ?>"
      href="<?= $e($url('weaponskins.item', ['def' => $def], ['team' => $team])) ?>">
      <?= $v->partial('weaponskins::tile', [
        'chosen' => $isWorn && $section !== 'weapons',
        'image' => $image,
        'type' => $section === 'weapons' ? '' : '★',
        'name' => $item['name'],
        'value' => $isWorn ? $finish['name'] ?? '' : '',
      ]) ?>
    </a>
  <?php endforeach ?>
</div>
