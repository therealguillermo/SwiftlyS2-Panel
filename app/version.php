<?php

declare(strict_types=1);

defined('SP_ROOT') || exit;

const SP_VERSION = '0.1.0';

/** The oldest PHP this version runs on. The updater of the version before reads it. */
const SP_PHP = '8.3.0';

/** Where updates come from. The release workflow writes the repository that it runs in; from a checkout there are none. */
const SP_REPOSITORY = '';
