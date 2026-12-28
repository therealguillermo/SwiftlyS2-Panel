<?php defined('SP_ROOT') || exit ?>
<?php if ($site['logo'] !== ''): ?>
<img class="sp-brand-mark" src="<?= $e($asset($site['logo'])) ?>" alt="">
<?php else: ?>
<svg class="sp-brand-mark" viewBox="0 0 32 32" aria-hidden="true">
  <rect x="1" y="1" width="30" height="30" rx="9" fill="var(--sp-accent)" opacity=".16"/>
  <circle cx="16" cy="16" r="7" fill="none" stroke="var(--sp-accent)" stroke-width="2.4"/>
  <path d="M16 4.5v5M16 22.5v5M4.5 16h5M22.5 16h5" stroke="var(--sp-accent)" stroke-width="2.4" stroke-linecap="round"/>
  <circle cx="16" cy="16" r="1.7" fill="var(--sp-accent)"/>
</svg>
<?php endif ?>
