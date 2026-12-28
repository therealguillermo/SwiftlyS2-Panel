<?php

declare(strict_types=1);

namespace App\Core\Site;

use App\Core\I18n\Refusal;


defined('SP_ROOT') || exit;

/** Why a picture is not stored, for whoever uploaded it. */
final class UploadException extends Refusal
{
}
