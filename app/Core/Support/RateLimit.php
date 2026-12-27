<?php

declare(strict_types=1);

namespace App\Core\Support;

use App\Core\Http\HttpException;

defined('SP_ROOT') || exit;

/**
 * How often one visitor may do what costs the panel or somebody else something: a request to Steam, a search through
 * the plugins' tables (POC §15). Counted in storage/cache, whose sweep also clears these files.
 */
final readonly class RateLimit
{
    public function __construct(private string $folder)
    {
    }

    /** @throws HttpException 429 when this visitor has done it $most times within $seconds */
    public function check(string $what, string $who, int $most, int $seconds): void
    {
        $file = @fopen("$this->folder/" . hash('sha256', "limit.$what." . self::visitor($who)) . '.json', 'c+');
        if ($file === false) {
            return; // storage/ is not writable, which the dashboard says; the site stays usable
        }
        flock($file, LOCK_EX);
        [$since, $count] = array_map(intval(...), explode(' ', stream_get_contents($file) . ' 0 0'));
        $now = time();
        [$since, $count] = $since > $now - $seconds && $since <= $now ? [$since, $count + 1] : [$now, 1];
        ftruncate($file, 0);
        rewind($file);
        fwrite($file, "$since $count ");
        fclose($file);
        if ($count > $most) {
            throw new HttpException(429, 'That was a lot at once. Please try again in a few minutes.');
        }
    }

    /** One IPv6 visitor has a whole /64 to choose addresses from. */
    private static function visitor(string $who): string
    {
        $packed = filter_var($who, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false ? false : inet_pton($who);

        return $packed === false ? $who : bin2hex(substr($packed, 0, 8));
    }
}
