<?php

declare(strict_types=1);

namespace App\Core\Access;

use Closure;

defined('SP_ROOT') || exit;

/**
 * A way to belong to a role automatically (POC §9.2). Modules add theirs through the role.sources hook,
 * such as admins.group and vipcore.group.
 */
final readonly class RoleSource
{
    /**
     * @param string $id as stored in sp_role_links.source
     * @param string $label a translation key
     * @param Closure(string): list<string> $valuesOf the values a SteamID64 holds; throw when they cannot be read
     * @param ?Closure(): list<string> $options every value there is, for the role editor
     */
    public function __construct(public string $id, public string $label, public Closure $valuesOf, public ?Closure $options = null)
    {
    }
}
