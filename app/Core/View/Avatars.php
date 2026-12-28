<?php

declare(strict_types=1);

namespace App\Core\View;

use App\Core\Steam\SteamProfiles;
use App\Core\Support\SteamId;

defined('SP_ROOT') || exit;

/**
 * Puts the Steam pictures into a finished page. partials/avatar marks its places, whichever module draws them, and one
 * query then answers for all. A player's name cannot make such a mark: everything a template prints is escaped.
 */
final readonly class Avatars
{
    public function __construct(private SteamProfiles $profiles)
    {
    }

    public static function mark(string $steamId, string $initial, bool $isLarge): string
    {
        return SteamId::isValid($steamId) ? "<!--avatar:$steamId:" . ($isLarge ? 'full' : 'medium') . "-->$initial<!--/avatar-->" : $initial;
    }

    public function fill(string $html): string
    {
        $pattern = '#<!--avatar:(\d+):(full|medium)-->(.*?)<!--/avatar-->#su';
        if (!preg_match_all($pattern, $html, $found)) {
            return $html;
        }
        $hashes = $this->profiles->avatars($found[1]);

        return (string) preg_replace_callback($pattern, static fn (array $m): string => isset($hashes[$m[1]])
            ? "<img src=\"https://avatars.steamstatic.com/{$hashes[$m[1]]}_$m[2].jpg\" alt=\"\" loading=\"lazy\" referrerpolicy=\"no-referrer\">"
            : $m[3], $html);
    }
}
