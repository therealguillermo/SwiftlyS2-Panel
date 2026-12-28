<?php

declare(strict_types=1);

namespace App\Core\Http;

use RuntimeException;

defined('SP_ROOT') || exit;

/** Ends the request with a status page. The message is shown to the visitor: a translation key, or plain text. */
final class HttpException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message, public readonly ?string $permission = null)
    {
        parent::__construct($message);
    }

    public static function notFound(string $message = 'error.notfound'): self
    {
        return new self(404, $message);
    }

    public static function forbidden(string $permission): self
    {
        return new self(403, 'error.forbidden', $permission);
    }
}
