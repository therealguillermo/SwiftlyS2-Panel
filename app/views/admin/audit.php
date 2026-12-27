<?php defined('SP_ROOT') || exit; $v->extend('layouts/admin', ['title' => $t('admin.audit'), 'active' => 'admin.audit']) ?>
<div class="sp-table-wrap"><table class="sp-table compact"><thead><tr><th><?= $t('audit.when') ?></th><th><?= $t('audit.who') ?></th><th><?= $t('audit.action') ?></th><th><?= $t('audit.target') ?></th><th><?= $t('audit.detail') ?></th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr>
  <td class="fs-7 text-muted2 text-nowrap"><?= $e(App\Core\Support\Time::fromUtc((string) $row['created_at'])->setTimezone($zone)->format('Y-m-d H:i')) ?></td>
  <td><?= $e(($row['persona_name'] ?? '') ?: ($row['steam_id'] ?? '—')) ?></td><td><span class="sp-chip code"><?= $e($row['action']) ?></span></td>
  <td><?= $e(trim($row['target_type'] . ' ' . $row['target_id'])) ?></td>
  <td><details class="fs-8"><summary><?= $t('audit.show') ?></summary><pre class="sp-json"><?= $e(json_encode(json_decode((string) $row['details']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre></details></td>
</tr><?php endforeach ?>
</tbody></table></div>
<?php if ($rows === []): ?><div class="sp-empty"><i class="bi bi-journal-text"></i><?= $t('audit.empty') ?></div><?php endif ?>
<?php if ($pages > 1): ?><nav class="d-flex justify-content-between align-items-center mt-3">
  <?= $page > 1 ? '<a class="btn btn-sp btn-sm" href="' . $e($url('admin.audit', [], ['page' => $page - 1])) . '">' . $t('page.newer') . '</a>' : '<span></span>' ?>
  <span class="fs-8 text-faint"><?= $page ?> / <?= $pages ?></span>
  <?= $page < $pages ? '<a class="btn btn-sp btn-sm" href="' . $e($url('admin.audit', [], ['page' => $page + 1])) . '">' . $t('page.older') . '</a>' : '<span></span>' ?>
</nav><?php endif ?>
