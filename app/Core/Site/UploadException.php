<?php

declare(strict_types=1);

namespace App\Core\Site;

use RuntimeException;

defined('SP_ROOT') || exit;

/** Its message is for whoever uploaded. */
final class UploadException extends RuntimeException
{
}
