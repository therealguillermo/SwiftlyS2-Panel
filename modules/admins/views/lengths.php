<?php defined('SP_ROOT') || exit ?>
<datalist id="admins-lengths">
  <?php foreach (['30m', '1h', '6h', '1d', '7d', '30d'] as $length): ?><option value="<?= $length ?>"></option><?php endforeach ?>
  <option value="0"><?= $t('admins.permanent') ?></option>
</datalist>
