<?php

declare(strict_types=1);

namespace App\Core\Update;

defined('SP_ROOT') || exit;

final readonly class Release
{
    /**
     * @param non-empty-string $zip
     * @param non-empty-string $checksum the address of the archive's .sha256 file
     */
    public function __construct(public string $version, public string $zip, public string $checksum, public string $page)
    {
    }
}
