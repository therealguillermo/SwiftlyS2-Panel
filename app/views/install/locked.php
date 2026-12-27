<?php defined('SP_ROOT') || exit; $v->extend('install/base', ['title' => 'Already installed']) ?>
<p>config/config.php exists, so the installer is locked. Delete the <span class="mono">install/</span> folder over SFTP.</p><a class="btn btn-primary" href="<?= $e("$base/") ?>">Open the panel</a>
