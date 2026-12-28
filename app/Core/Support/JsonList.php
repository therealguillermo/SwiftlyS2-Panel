<?php

declare(strict_types=1);

namespace App\Core\Support;

use App\Core\I18n\Refusal;
use Generator;
use InvalidArgumentException;

defined('SP_ROOT') || exit;

/**
 * Decodes a JSON list of objects one at a time. Decoded at once, a list of 19 MB takes more memory than the 128 MB many
 * hosts allow.
 */
final class JsonList
{
    /**
     * @return Generator<int, array<string, mixed>>
     * @throws InvalidArgumentException when it is anything else, or ends early
     */
    public static function each(string $json): Generator
    {
        $space = " \t\r\n";
        $at = strspn($json, $space);
        if (($json[$at] ?? '') !== '[') {
            throw new Refusal('list.none');
        }
        $at++;
        while (true) {
            $at += strspn($json, $space . ',', $at);
            if (($json[$at] ?? '') === ']') {
                return;
            }
            $end = self::end($json, $at);
            $item = json_decode(substr($json, $at, $end - $at), true);
            if (!is_array($item)) {
                throw new Refusal('list.object', ['why' => json_last_error_msg()]);
            }
            /** @var array<string, mixed> $item */
            yield $item;
            $at = $end;
        }
    }

    /** Where the object that starts at $at ends. Brackets inside strings do not count. */
    private static function end(string $json, int $at): int
    {
        if (($json[$at] ?? '') !== '{') {
            throw new Refusal('list.other');
        }
        $depth = 0;
        do {
            $at += strcspn($json, '"{}', $at);
            switch ($json[$at] ?? '') {
                case '{':
                    $depth++;
                    break;
                case '}':
                    $depth--;
                    break;
                case '"':
                    $at++;
                    while (($json[$at += strcspn($json, '"\\', $at)] ?? '') === '\\') {
                        $at += 2;
                    }
                    break;
                default:
                    throw new Refusal('list.early');
            }
            $at++;
        } while ($depth > 0);

        return $at;
    }
}
