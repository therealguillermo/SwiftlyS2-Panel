<?php defined('SP_ROOT') || exit ?>
<div class="modal fade" id="ws-picker" tabindex="-1" aria-labelledby="ws-picker-title"
  data-nothing="<?= $t('weaponskins.find.nothing') ?>" data-failed="<?= $t('weaponskins.find.failed') ?>">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="ws-picker-title"></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= $t('weaponskins.close') ?>"></button>
      </div>
      <div class="modal-body">
        <div class="d-flex gap-2 mb-3">
          <div class="sp-search flex-grow-1">
            <i class="bi bi-search"></i>
            <input class="form-control" type="search" maxlength="64" placeholder="<?= $t('weaponskins.find.search') ?>"
              aria-label="<?= $t('weaponskins.find.search') ?>">
          </div>
          <button type="button" class="btn btn-sp" data-ws-clear><?= $t('weaponskins.find.clear') ?></button>
        </div>
        <div class="sp-grid ws-found" aria-live="polite"></div>
      </div>
    </div>
  </div>
</div>
