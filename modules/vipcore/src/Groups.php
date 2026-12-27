<?php

declare(strict_types=1);

namespace Modules\Vipcore;

use App\Core\Module\ModuleSettings;

defined('SP_ROOT') || exit;

/**
 * The groups of the operator's vip_groups.jsonc: name, weight and features. Names match regardless of case, and a group
 * the file does not list weighs less than any that it does, as in VIPCore.
 */
final class Groups
{
    /** VIP_Flags gives a group's members permissions on the server. */
    private const string FLAGS = 'vip.flags';

    /** @var array<string, array{name: string, weight: int, features: list<string>, permissions: list<string>, text: string}>|null by folded name, highest weight first */
    private ?array $all = null;

    public function __construct(private readonly ModuleSettings $settings)
    {
    }

    /** @return array<string, array{name: string, weight: int, features: list<string>, permissions: list<string>, text: string}> */
    public function all(): array
    {
        if ($this->all === null) {
            $texts = [];
            foreach ((array) $this->settings->get('perks') as $name => $text) {
                $texts[self::fold((string) $name)] = is_string($text) ? $text : '';
            }
            $this->all = [];
            foreach (self::find($this->settings->get('groups')) as $name => $group) {
                $values = self::field($group, 'Values');
                $flags = is_array($values) ? self::field($values, self::FLAGS) : null;
                $permissions = is_array($flags) ? self::field($flags, 'Permissions') : null;
                $weight = self::field($group, 'Weight');
                $this->all[self::fold((string) $name)] ??= [
                    'name' => (string) $name,
                    'weight' => is_numeric($weight) ? (int) $weight : 0,
                    'features' => is_array($values) ? array_map(strval(...), array_keys($values)) : [],
                    'permissions' => is_string($permissions) ? array_values(array_filter(array_map(trim(...), explode(',', $permissions)), static fn (string $p): bool => $p !== '')) : [],
                    'text' => $texts[self::fold((string) $name)] ?? '',
                ];
            }
            uasort($this->all, static fn (array $a, array $b): int => $b['weight'] <=> $a['weight']);
        }

        return $this->all;
    }

    public function weight(string $group): int
    {
        return $this->all()[self::fold($group)]['weight'] ?? PHP_INT_MIN;
    }

    /** The colour of a group is its place: the highest stands out most. */
    public function tone(string $group): string
    {
        $place = array_search(self::fold($group), array_keys($this->all()), true);

        return $place === false ? 'muted' : ['legend', 'gold', 'info'][$place] ?? 'muted';
    }

    public static function fold(string $name): string
    {
        return mb_strtolower($name);
    }

    /**
     * Wherever "Groups" is in the file, as VIPCore looks for it.
     *
     * @return array<array-key, array<array-key, mixed>>
     */
    private static function find(mixed $node): array
    {
        if (!is_array($node)) {
            return [];
        }
        $here = self::field($node, 'Groups');
        $found = is_array($here) ? array_filter($here, is_array(...)) : [];
        foreach ($node as $child) {
            $found += self::find($child);
        }

        return $found;
    }

    /**
     * .NET reads configuration keys regardless of case.
     *
     * @param array<array-key, mixed> $node
     */
    private static function field(array $node, string $key): mixed
    {
        foreach ($node as $name => $value) {
            if (strcasecmp((string) $name, $key) === 0) {
                return $value;
            }
        }

        return null;
    }
}
