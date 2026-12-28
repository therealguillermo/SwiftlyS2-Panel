<?php

declare(strict_types=1);

namespace App\Core\Module;

defined('SP_ROOT') || exit;

/** Something that was changed on the website, as the audit log has it. Modules hear of it through the hook "changed". */
final readonly class Change
{
    /**
     * @param string $action such as 'admins.bans.create'; it starts with the id of the module that did it, or with 'panel'
     * @param ?string $by the SteamID of who did it
     * @param string $targetType such as 'player', 'item' or 'server'
     * @param string $targetId for a player their SteamID, or an IP address when only that was banned
     * @param array<string, mixed> $details differ per action
     */
    public function __construct(
        public string $action,
        public ?string $by,
        public string $targetType,
        public string $targetId,
        public array $details = [],
    ) {
    }
}
