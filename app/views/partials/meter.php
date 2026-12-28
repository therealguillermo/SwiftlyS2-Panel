<?php defined('SP_ROOT') || exit ?>
<svg class="sp-meter <?= $e($class ?? '') ?>" viewBox="0 0 100 1" preserveAspectRatio="none" aria-hidden="true">
  <rect width="<?= round(max(0, min(100, $value)), 1) ?>" height="1"<?= isset($colour) ? ' fill="' . $e($colour) . '"' : '' ?>/>
</svg>
