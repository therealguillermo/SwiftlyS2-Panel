<?php defined('SP_ROOT') || exit ?>
<?= $getForm('players', [], 'sp-search') ?>
  <i class="bi bi-search"></i>
  <input class="form-control" name="q" maxlength="64" placeholder="<?= $t('players.search') ?>" aria-label="<?= $t('players.search') ?>">
</form>
