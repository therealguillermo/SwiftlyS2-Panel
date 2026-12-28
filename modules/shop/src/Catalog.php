<?php

declare(strict_types=1);

namespace Modules\Shop;

use App\Core\I18n\{Phrase, Refusal};
use App\Core\Module\ModuleSettings;
use App\Core\Support\Jsonc;
use InvalidArgumentException;

defined('SP_ROOT') || exit;

/**
 * What the shop sells (POC §8.6). ShopCore keeps no list of it: each module registers its items from its own config
 * file, so staff paste those files here and the panel reads them as the modules do.
 *
 * @phpstan-type Source array{config: array<array-key, mixed>, web: bool}
 */
final class Catalog
{
    /**
     * The modules that come with ShopCore: where their items go by default, and their English names for items.
     * {c} is the colour or the model, {d} the duration. One with no category sells nothing.
     */
    public const array KNOWN = [
        'Shop_Bhop' => ['Movement/Bhop', ['item.fullspeed.name' => 'Bhop (Full Speed) ({d})', 'item.limited350.name' => 'Bhop (Max 350) ({d})']],
        'Shop_CustomWeapon' => ['Weapons/Custom', []],
        'Shop_DecoyTeleport' => ['Abilities', ['item.name' => 'Decoy Teleport']],
        'Shop_Flags' => ['Permissions/Flags', ['item.slot.name' => 'Slot Flag ({d})']],
        'Shop_Healthshot' => ['Healings', ['item.instant.name' => 'Healthshot (Instant)', 'item.hourly.name' => 'Healthshot (1 Hour)']],
        'Shop_HitSounds' => ['Sounds/Hit Sounds', ['item.bell.name' => 'Bell Hit Sound ({d})', 'item.crate.name' => 'Crate Hit Sound ({d})']],
        'Shop_Killscreen' => ['Visuals/Kill Screens', ['item.permanent.name' => 'Killscreen (Perm)', 'item.temporary.name' => 'Killscreen ({d})']],
        'Shop_Parachute' => [
            'Movement/Parachute',
            [
                'item.basic.name' => 'Basic Parachute ({d})',
                'item.premium.name' => 'Premium Parachute ({d})',
                'item.permanent.name' => 'Permanent Parachute',
            ],
        ],
        'Shop_PlayerColor' => [
            'Visuals/Player Colors',
            [
                'item.color.name' => '{c} Player Color ({d})',
                'item.rainbow.name' => 'Rainbow Player Color ({d})',
                'item.permanent.name' => '{c} Player Color (Perm)',
            ],
        ],
        'Shop_PlayerModels' => ['Visuals/Player Models', ['item.temporary.name' => '{c} ({d})', 'item.permanent.name' => '{c} (Perm)']],
        'Shop_Rewards' => [null, []],
        'Shop_SmokeColor' => ['Visuals/Smoke Colors', ['item.permanent.name' => '{c} Smoke (Perm)', 'item.temporary.name' => '{c} Smoke ({d})']],
        'Shop_Tracers' => ['Visuals/Tracers', ['item.temporary.name' => '{c} Tracer ({d})', 'item.permanent.name' => '{c} Tracer (Perm)']],
        'Shop_VIP' => ['VIP/Memberships', []],
    ];

    /** @var array<string, Item>|null */
    private ?array $items = null;

    /** @var list<Phrase> */
    private array $problems = [];

    public function __construct(private readonly ModuleSettings $settings)
    {
    }

    /** @return array<string, Item> by id, in the order of the in-game menus: category, price, name */
    public function items(): array
    {
        if ($this->items === null) {
            $this->items = [];
            $this->problems = [];
            foreach ($this->sources() as $module => $source) {
                foreach ($this->read($module, $source) as $item) {
                    if (isset($this->items[$item->id])) {
                        $this->problems[] = new Phrase(
                            'shop.import.taken',
                            ['module' => $module, 'item' => $item->id, 'other' => $this->items[$item->id]->module],
                        );
                        continue;
                    }
                    $this->items[$item->id] = $item;
                }
            }
            uasort($this->items, static fn (Item $a, Item $b): int => strcasecmp($a->category, $b->category)
                ?: strcasecmp($a->subcategory, $b->subcategory)
                ?: $a->price <=> $b->price
                ?: strcasecmp($a->name, $b->name));
        }

        return $this->items;
    }

    /** @return list<Item> one of each kind, so that a few of them show what there is: every category once, then their subcategories */
    public function samples(): array
    {
        $first = $more = [];
        foreach ($this->items() as $item) {
            $kind = "$item->category/$item->subcategory";
            if (!$item->isEnabled || isset($more[$kind])) {
                continue;
            }
            isset($first[$item->category]) ? $more[$kind] = $item : [$first[$item->category], $more[$kind]] = [$item, null];
        }

        return [...array_values($first), ...array_values(array_filter($more))];
    }

    public function item(string $id): ?Item
    {
        return $this->items()[self::id($id)] ?? null;
    }

    /** @return list<Phrase> what the modules would skip, and why */
    public function problems(): array
    {
        $this->items();

        return $this->problems;
    }

    /** @return array<string, Source> module => its file */
    public function sources(): array
    {
        $sources = [];
        foreach ((array) $this->settings->get('modules') as $module => $source) {
            if (is_array($source) && is_array($source['config'] ?? null)) {
                $sources[(string) $module] = ['config' => $source['config'], 'web' => ($source['web'] ?? false) === true];
            }
        }
        ksort($sources, SORT_FLAG_CASE | SORT_STRING);

        return $sources;
    }

    /** @throws InvalidArgumentException with what is wrong with the file */
    public function import(string $module, string $jsonc): void
    {
        if (preg_match('/^[A-Za-z][A-Za-z0-9_.-]{0,63}$/D', $module) !== 1) {
            throw new Refusal('shop.import.noname');
        }
        $sources = $this->sources();
        $config = Jsonc::decode($jsonc);
        // A module the panel does not know may have rules of its own for who can buy, so staff turn it on themselves.
        $source = ['config' => $config, 'web' => $sources[$module]['web'] ?? isset(self::KNOWN[$module])];
        if ($module !== 'Shop_Rewards' && $this->read($module, $source) === []) {
            throw new Refusal('shop.import.noitems', ['module' => $module]);
        }
        $this->store([$module => $source] + $sources);
    }

    public function sellOnWeb(string $module, bool $isOn): void
    {
        $sources = $this->sources();
        if (isset($sources[$module])) {
            $sources[$module]['web'] = $isOn;
            $this->store($sources);
        }
    }

    public function remove(string $module): void
    {
        $this->store(array_diff_key($this->sources(), [$module => true]));
    }

    /** @return array<string, int> what Shop_Rewards pays for, or nothing when it is not known */
    public function rewards(): array
    {
        $config = $this->sources()['Shop_Rewards']['config'] ?? null;
        $amounts = [];
        foreach ($config === null ? [] : ['Kill' => 2, 'Headshot' => 5, 'Assist' => 1, 'RoundWon' => 5, 'MatchWon' => 10, 'MVP' => 15] as $for => $default) {
            $amount = Jsonc::at($config, 'Main', $for) ?? $default;
            $amounts[$for] = is_numeric($amount) ? (int) $amount : 0;
        }

        return array_filter($amounts, static fn (int $n): bool => $n > 0);
    }

    /** ShopCore's NormalizeItemId. */
    public static function id(string $id): string
    {
        return mb_strtolower(trim($id));
    }

    /** @param array<string, Source> $sources */
    private function store(array $sources): void
    {
        $this->settings->save(['modules' => $sources]);
        $this->items = null;
    }

    /**
     * @param Source $source
     * @return list<Item>
     */
    private function read(string $module, array $source): array
    {
        $main = Jsonc::at($source['config'], 'Main');
        $decoy = $module === 'Shop_DecoyTeleport' ? Jsonc::at($main, 'Decoy') : null;
        $templates = is_array($decoy)
            ? [['DisplayNameKey' => 'item.name', 'Type' => 'Consumable', 'CanBeSold' => false, 'IsEquipable' => false] + $decoy]
            : Jsonc::at($main, 'Items');
        $root = trim(self::text($main, 'Settings', 'Category'));
        $default = self::KNOWN[$module][0] ?? '';
        $items = [];
        foreach (is_array($templates) ? $templates : [] as $n => $x) {
            $id = self::id(self::text($x, 'Id'));
            $price = Jsonc::at($x, 'Price');
            $duration = Jsonc::at($x, 'DurationSeconds');
            $hours = Jsonc::at($x, 'ShopDurationHours');
            $isVip = $module === 'Shop_VIP';
            $seconds = $isVip ? (is_numeric($hours) ? (int) round((float) $hours * 3600) : 0) : (is_numeric($duration) ? (int) $duration : 0);
            $type = $isVip ? 'Temporary' : self::oneOf(['Passive', 'Consumable', 'Temporary', 'Permanent'], self::text($x, 'Type') ?: 'Temporary');
            $problem = match (true) {
                $id === '' => 'id',
                !is_numeric($price) || (float) $price != (int) $price || $price < ($isVip || $module === 'Shop_CustomWeapon' ? 0 : 1) || $price > 2_147_483_647 => 'price',
                $type === null => 'type',
                $type === 'Temporary' && $seconds <= 0 && !$isVip && $module !== 'Shop_CustomWeapon' => 'duration',
                default => null,
            };
            if ($problem !== null) {
                $this->problems[] = new Phrase("shop.import.no.$problem", ['module' => $module, 'item' => $id === '' ? '#' . ((int) $n + 1) : $id]);
                continue;
            }
            $sell = Jsonc::at($x, 'SellPrice');
            $own = $module === 'Shop_CustomWeapon' ? trim(self::text($x, 'Category'), " \t/") : '';
            [$category, $subcategory] = self::path($own === '' ? ($root ?: $default) : ($root === '' ? $own : trim($root, '/') . "/$own"));
            $items[] = new Item(
                $id,
                $this->name($module, $x, (string) $type, $seconds),
                $module,
                $category,
                $subcategory,
                (int) $price,
                is_numeric($sell) && $sell >= 0 ? (int) $sell : null,
                max(0, $seconds),
                (string) $type,
                self::oneOf(['Any', 'T', 'CT'], self::text($x, 'Team')) ?? 'Any',
                self::bool($x, 'Enabled', true),
                self::bool($x, 'CanBeSold', !$isVip),
                self::bool($x, 'IsEquipable', !$isVip) && !$isVip,
                trim(self::text($x, 'RequiredPermission')),
                self::color(Jsonc::at($x, 'Color')),
                $source['web'],
            );
        }

        return $items;
    }

    /** As the modules name their items: the translation of DisplayNameKey, else DisplayName, else the id. */
    private function name(string $module, mixed $x, string $type, int $seconds): string
    {
        $template = self::KNOWN[$module][1][trim(self::text($x, 'DisplayNameKey'))] ?? null;
        $subject = trim(self::text($x, 'ColorDisplayName') ?: self::text($x, 'ColorName') ?: self::text($x, 'ModelName') ?: self::text($x, 'Color'));
        if ($template !== null) {
            return strtr($template, ['{c}' => $subject, '{d}' => self::duration($seconds, $module === 'Shop_Flags')]);
        }

        return trim(self::text($x, 'DisplayName')) ?: trim(self::text($x, 'ModelName')) ?: trim(self::text($x, 'Group')) ?: trim(self::text($x, 'Id'));
    }

    /** The modules' FormatDuration: the largest unit and the next. */
    private static function duration(int $seconds, bool $isShort): string
    {
        [$hours, $minutes, $left] = [intdiv($seconds, 3600), intdiv($seconds, 60) % 60, $seconds % 60];
        $say = static fn (int $n, string $unit): string => $isShort ? $n . strtolower($unit[0]) : "$n $unit" . ($n === 1 ? '' : 's');

        return match (true) {
            $hours > 0 => $say($hours, 'Hour') . ($minutes > 0 ? ' ' . $say($minutes, 'Minute') : ''),
            $minutes > 0 => $say($minutes, 'Minute') . ($left > 0 && !$isShort ? ' ' . $say($left, 'Second') : ''),
            default => $say($left, 'Second'),
        };
    }

    /**
     * ShopCore's ParseCategoryPath.
     *
     * @return array{string, string}
     */
    private static function path(string $path): array
    {
        $parts = array_values(array_filter(array_map(trim(...), preg_split('#[/>]#', $path) ?: []), static fn (string $p): bool => $p !== ''));

        return [$parts[0] ?? 'Misc', implode(' / ', array_slice($parts, 1))];
    }

    private static function color(mixed $color): string
    {
        if (is_array($color)) {
            $rgb = array_map(static fn (mixed $c): int => is_numeric($c) ? max(0, min(255, (int) $c)) : 0, array_slice(array_values($color), 0, 3));

            return count($rgb) === 3 ? vsprintf('#%02x%02x%02x', $rgb) : '';
        }

        return is_string($color) && preg_match('/^(#[0-9a-f]{6}|[a-z]{3,24})$/Di', trim($color)) === 1 ? strtolower(trim($color)) : '';
    }

    /** @param list<string> $values */
    private static function oneOf(array $values, string $text): ?string
    {
        foreach ($values as $value) {
            if (strcasecmp($value, trim($text)) === 0) {
                return $value;
            }
        }

        return null;
    }

    private static function bool(mixed $node, string $key, bool $default): bool
    {
        return ($value = Jsonc::at($node, $key)) === null ? $default : filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? $default;
    }

    private static function text(mixed $node, string ...$path): string
    {
        $value = Jsonc::at($node, ...$path);

        return is_scalar($value) ? (string) $value : '';
    }
}
