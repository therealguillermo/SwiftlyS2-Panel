<?php

defined('SP_ROOT') || exit;

$names ??= null;
$from = $names === null ? '<input type="hidden" name="from" value="player">' : '';
?>
<div class="sp-table-wrap fit">
  <table class="sp-table hover">
    <thead>
      <tr>
        <?php if ($names !== null): ?><th><?= $t('vipcore.player') ?></th><?php endif ?>
        <th><?= $t('vipcore.group') ?></th>
        <th class="opt-2"><?= $t('vipcore.where') ?></th>
        <th><?= $t('vipcore.ends') ?></th>
        <th class="opt-1"><?= $t('vipcore.since') ?></th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $g):
        $name = $names[$g->steamId] ?? $g->name;
        $fields = $csrf() . $from
            . '<input type="hidden" name="steamid" value="' . $g->steamId . '">'
            . '<input type="hidden" name="group" value="' . $e($g->group) . '">'
            . '<input type="hidden" name="server" value="' . $g->server . '">';
        ?>
        <tr>
          <?php if ($names !== null): ?>
            <td><?= $v->partial('partials/player', ['steamId' => $g->steamId, 'name' => $name, 'sub' => $g->steamId]) ?></td>
          <?php endif ?>
          <td><span class="sp-pill tone-<?= $groups->tone($g->group) ?>"><?= $e($g->group) ?></span></td>
          <td class="opt-2 fs-7">
            <?= $g->isGlobal() ? $t('vipcore.everywhere') : $e($servers[$g->server] ?? $t('vipcore.unknown', ['id' => $g->server])) ?>
          </td>
          <td class="fs-7 text-nowrap">
            <?php if ($g->expires === 0): ?>
              <?= $t('vipcore.badge.forever') ?>
            <?php else: ?>
              <?= $t('vipcore.badge.left', ['span' => $fmt->span($g->left())]) ?>
              <div class="fs-8 text-faint"><?= $fmt->date($g->expires * 1000) ?></div>
            <?php endif ?>
          </td>
          <td class="opt-1 fs-7 text-muted2"><?= $g->granted === 0 ? '—' : $fmt->date($g->granted * 1000) ?></td>
          <td>
            <div class="d-flex gap-2 justify-content-end">
              <?php if ($g->expires !== 0): ?>
                <form method="post" class="input-group input-group-sm flex-nowrap w-auto" action="<?= $e($url('vipcore.give')) ?>">
                  <?= $fields ?>
                  <input class="form-control mono vipcore-length" name="length" required maxlength="32" placeholder="30d"
                    aria-label="<?= $t('vipcore.extend.by', ['group' => $g->group]) ?>">
                  <button class="btn btn-sp"><?= $t('vipcore.extend') ?></button>
                </form>
              <?php endif ?>
              <form method="post" data-confirm="<?= $t('vipcore.remove.confirm', ['group' => $g->group, 'name' => $name]) ?>"
                action="<?= $e($url('vipcore.remove')) ?>">
                <?= $fields ?><button class="btn btn-danger btn-sm" aria-label="<?= $t('vipcore.remove') ?>">
                  <i class="bi bi-trash3-fill"></i>
                </button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach ?>
    </tbody>
  </table>
</div>
