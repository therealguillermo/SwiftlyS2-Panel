<?php

defined('SP_ROOT') || exit;

$seesIps = $user->can('admins.ip.view');
?>
<div class="sp-callout tone-caution mb-3">
  <i class="bi bi-incognito"></i>
  <div><?= $t('admins.sessions.note') ?></div>
</div>
<div class="sp-table-wrap fit">
  <table class="sp-table">
    <thead>
      <tr>
        <th><?= $t('admins.connected') ?></th>
        <th><?= $t('admins.server') ?></th>
        <th class="opt-2"><?= $t('admins.name') ?></th>
        <th class="opt-1">IP</th>
        <th class="r"><?= $t('admins.played') ?></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $s): ?>
        <tr>
          <td class="fs-7 text-nowrap"><?= $fmt->date($s['connected']) ?></td>
          <td class="fs-7"><?= isset($servers[$s['server']]) ? $e($servers[$s['server']]) : $t('admins.scope.unknown') ?></td>
          <td class="opt-2 fs-7"><?= $e($s['name']) ?></td>
          <td class="opt-1 mono fs-8 text-muted2"><?= $e($seesIps ? $s['ip'] : App\Core\Support\Ip::mask($s['ip'])) ?></td>
          <td class="r mono fs-7 text-nowrap">
            <?php if ($s['online']): ?>
              <span class="sp-dot live tone-success"></span> <?= $fmt->since($s['connected']) ?>
            <?php else: ?>
              <?= $fmt->span($s['ended'] - $s['connected']) ?>
            <?php endif ?>
          </td>
        </tr>
      <?php endforeach ?>
    </tbody>
  </table>
</div>
<?php if ($rows === []): ?>
  <div class="sp-empty"><i class="bi bi-clock-history"></i><?= $t('admins.sessions.none') ?></div>
<?php endif ?>
