<?php defined('SP_ROOT') || exit; $v->extend('layouts/public', ['title' => $t("admins.$list"), 'active' => 'admins.bans']);
$query = static fn (array $change): array => array_filter($change + $filter, static fn ($x): bool => $x !== '');
$chip = static fn (string $key, string $value, string $label, ?int $count = null): string => '<a class="sp-chip' . (($filter[$key] ?? '') === $value ? ' active" aria-current="true' : '') . '" href="' . $e($url("admins.$list", [], $query([$key => $value]))) . '">' . $t($label) . ($count === null ? '' : ' <span class="text-faint">' . $count . '</span>') . '</a>' ?>
<section class="sp-shell"><div class="sp-shell-head"><div><span class="sp-eyebrow"><?= $t('admins.punishments') ?></span><h1 class="sp-title"><?= $t("admins.$list") ?></h1></div><span class="sp-pill lg tone-danger"><span class="sp-dot"></span><?= $t('admins.active', ['count' => $counts['active']]) ?></span></div><div class="sp-rule"></div>
<div class="sp-shell-body"><div class="sp-locker">
  <aside class="sp-side"><?php foreach (['bans' => 'hammer', 'comms' => 'chat-left-text-fill'] as $id => $icon): ?><a class="sp-side-item<?= $id === $list ? ' active" aria-current="page' : '' ?>" href="<?= $e($url("admins.$id")) ?>"><i class="bi bi-<?= $icon ?>"></i><?= $t("admins.$id") ?></a><?php endforeach ?></aside>
  <div class="min-w-0">
    <?= $getForm("admins.$list", [], 'd-flex flex-wrap gap-2 align-items-center mb-2') ?>
      <?php foreach (['status', 'kind'] as $key): if (isset($filter[$key])): ?><input type="hidden" name="<?= $key ?>" value="<?= $e($filter[$key]) ?>"><?php endif; endforeach ?>
      <div class="sp-search"><i class="bi bi-search"></i><input class="form-control" name="q" maxlength="64" value="<?= $e($filter['q'] ?? '') ?>" placeholder="<?= $t('admins.search') ?>" aria-label="<?= $t('admins.search') ?>"></div>
      <select class="form-select w-auto admins-scope" name="scope" aria-label="<?= $t('admins.scope') ?>"><option value=""><?= $t('admins.scope.all') ?></option><option value="global"<?= ($filter['scope'] ?? '') === 'global' ? ' selected' : '' ?>><?= $t('admins.scope.global') ?></option><?php foreach ($servers as $guid => $name): ?><option value="<?= $e($guid) ?>"<?= ($filter['scope'] ?? '') === (string) $guid ? ' selected' : '' ?>><?= $e($name) ?></option><?php endforeach ?></select>
      <button class="btn btn-sp btn-sm"><?= $t('admins.filter') ?></button></form>
    <div class="d-flex flex-wrap gap-2 mb-3"><?= $chip('status', '', 'admins.status.all', $counts['all']) ?><?php foreach (Modules\Admins\Punishments::STATUSES as $status) { echo $chip('status', $status, 'admins.status.' . ($status === 'lifted' && $list === 'bans' ? 'unbanned' : $status), $counts[$status]); } ?>
      <?php if ($list === 'comms'): ?><span class="vr"></span><?= $chip('kind', '', 'admins.kind.all') ?><?php foreach (Modules\Admins\Punishments::KINDS as $kind) { echo $chip('kind', $kind, "admins.kind.$kind"); } endif ?></div>
    <?= $v->partial('admins::table', ['rows' => $rows, 'servers' => $servers, 'comms' => $list === 'comms']) ?>
    <?= $v->partial('partials/pager', ['route' => "admins.$list", 'params' => [], 'query' => $filter, 'page' => $page, 'pages' => (int) ceil($total / Modules\Admins\Punishments::PER_PAGE)]) ?>
    <p class="fs-8 text-faint mt-3 mb-0"><i class="bi bi-info-circle me-1 text-info2"></i><?= $t("admins.$list.note") ?></p>
  </div></div></div>
<div class="sp-shell-foot"><div class="fs-8 text-faint"><?= $t('admins.foot', ['total' => $total, 'zone' => $fmt->zone()]) ?></div><div class="fs-8 text-faint"><?= $t('admins.foot.ip') ?></div></div></section>
