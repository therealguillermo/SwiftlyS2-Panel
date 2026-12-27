<?php defined('SP_ROOT') || exit; $v->extend('install/base', ['title' => 'Installed']) ?>
<p>The panel is ready. Now delete the <span class="mono">install/</span> folder over SFTP, then sign in through Steam with the owner's account.</p><a class="btn btn-solid" href="<?= $e("$base/") ?>">Open the panel</a>
