<?php

defined('SP_ROOT') || exit;

// One table for the lists and for a player's own record, which leaves the player out.
$single = $single ?? false;
$comms = $comms ?? true;
$seesIps = $user->can('admins.ip.view');
?>
<div class="sp-table-wrap fit">
  <table class="sp-table hover">
    <thead>
      <tr>
        <th class="opt-1">#</th>
        <?php if ($comms): ?><th><?= $t('admins.type') ?></th><?php endif ?>
        <?php if (!$single): ?><th><?= $t('admins.player') ?></th><?php endif ?>
        <th><?= $t('admins.reason') ?></th>
        <th class="opt-3"><?= $t('admins.length') ?></th>
        <th class="opt-1"><?= $t('admins.issued') ?></th>
        <th class="opt-3"><?= $t('admins.ends') ?></th>
        <th class="opt-2"><?= $t('admins.admin') ?></th>
        <th class="opt-2"><?= $t('admins.scope') ?></th>
        <?php if ($seesIps): ?><th class="opt-1">IP</th><?php endif ?>
        <th><?= $t('admins.status') ?></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $p):
        $link = $e($url($p->route(), ['id' => $p->ids[0]]));
        $served = $p->served();
        ?>
        <tr<?= $p->status() === 'active' ? '' : ' class="muted"' ?>>
          <td class="opt-1 mono fs-8"><a class="text-faint" href="<?= $link ?>"><?= $p->number() ?></a></td>
          <?php if ($comms): ?><td><?= $v->partial('admins::kind', ['kind' => $p->kind]) ?></td><?php endif ?>
          <?php if (!$single): ?><td><?= $v->partial('admins::who', ['p' => $p]) ?></td><?php endif ?>
          <td>
            <a class="admins-reason text-reset" href="<?= $link ?>"><?= $e($p->reason) ?: '—' ?></a><?php if ($p->isByIp()): ?> <span class="sp-badge tone-caution">IP</span><?php endif ?>
          </td>
          <td class="opt-3 mono fs-7"><?= $p->isPermanent() ? $t('admins.permanent') : $fmt->span($p->length) ?></td>
          <td class="opt-1 fs-7 text-muted2 text-nowrap" title="<?= $fmt->date($p->createdAt) ?>">
            <?= $t('admins.ago', ['span' => $fmt->since($p->createdAt)]) ?>
          </td>
          <td class="opt-3 admins-ends fs-7">
            <?= $t($p->timeline(), ['span' => $p->timelineSpan()]) ?><?php if ($served !== null): ?><?= $v->partial('partials/meter', ['value' => $served, 'class' => 'tone-danger']) ?><?php endif ?>
          </td>
          <td class="opt-2 fs-7">
            <?php if ($p->adminSteamId === '0'): ?>
              <span class="text-faint"><?= $t('admins.console') ?></span>
            <?php else: ?>
              <a href="<?= $e($url('player', ['steamid' => $p->adminSteamId])) ?>"><?= $e($p->adminName) ?></a>
            <?php endif ?>
          </td>
          <td class="opt-2"><?= $v->partial('admins::scope', ['p' => $p, 'servers' => $servers]) ?></td>
          <?php if ($seesIps): ?><td class="opt-1 mono fs-8 text-muted2"><?= $e($p->ip) ?: '—' ?></td><?php endif ?>
          <td><?= $v->partial('admins::status', ['p' => $p]) ?></td>
        </tr>
      <?php endforeach ?>
    </tbody>
  </table>
</div>
<?php if ($rows === []): ?>
  <div class="sp-empty"><i class="bi bi-shield-check"></i><?= $t('admins.none') ?></div>
<?php endif ?>
