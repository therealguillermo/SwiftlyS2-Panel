<?php

declare(strict_types=1);

namespace App\Core\Support;

use App\Core\I18n\Refusal;
use InvalidArgumentException;

defined('SP_ROOT') || exit;

/** JSON with comments and trailing commas, as SwiftlyS2's config files allow. */
final class Jsonc
{
    /**
     * @return array<array-key, mixed>
     * @throws InvalidArgumentException
     */
    public static function decode(string $text): array
    {
        // Strings are matched first and kept, so the // in mysql:// is not taken for a comment.
        $string = '"(?:[^"\\\\]|\\\\.)*+"';
        $plain = preg_replace("~($string)|//[^\n]*|/\*.*?\*/~s", '$1', $text);
        $plain = preg_replace("~($string)|,(?=\s*[}\]])~s", '$1', (string) $plain);
        $data = json_decode((string) $plain, true);
        if (!is_array($data)) {
            throw new Refusal('error.json', ['why' => json_last_error_msg()]);
        }

        return $data;
    }

    /** A value by its path of names, regardless of their case, as .NET reads a configuration. Null when there is none. */
    public static function at(mixed $node, string ...$path): mixed
    {
        foreach ($path as $key) {
            $found = null;
            foreach (is_array($node) ? $node : [] as $name => $value) {
                if (strcasecmp((string) $name, $key) === 0) {
                    $found = $value;
                    break;
                }
            }
            $node = $found;
        }

        return $node;
    }
}
