<?php

declare(strict_types=1);

namespace Modules\Shop;

use App\Core\Settings;
use App\Core\Site\Uploads;

defined('SP_ROOT') || exit;

/** Icons and colours of the categories, and pictures of items: ShopCore has none, so the owner may choose their own. */
final readonly class Look
{
    public const array TONES = ['accent', 'gold', 'info', 'success', 'caution', 'danger', 'ct', 't', 'legend', 'muted'];

    /** For the categories the shipped modules use. */
    private const array CATEGORIES = [
        'Abilities' => ['magic', 'caution'], 'Healings' => ['heart-pulse-fill', 'success'], 'Movement' => ['wind', 'info'], 'Permissions' => ['key-fill', 'accent'],
        'Sounds' => ['volume-up-fill', 'ct'], 'VIP' => ['gem', 'gold'], 'Visuals' => ['palette-fill', 'legend'], 'Weapons' => ['crosshair', 'danger'],
    ];

    private const array MODULES = [
        'Shop_Bhop' => 'wind', 'Shop_CustomWeapon' => 'crosshair', 'Shop_DecoyTeleport' => 'magic', 'Shop_Flags' => 'key-fill', 'Shop_Healthshot' => 'heart-pulse-fill',
        'Shop_HitSounds' => 'volume-up-fill', 'Shop_Killscreen' => 'display-fill', 'Shop_Parachute' => 'umbrella-fill', 'Shop_PlayerColor' => 'person-fill',
        'Shop_PlayerModels' => 'person-standing', 'Shop_SmokeColor' => 'cloud-fill', 'Shop_Tracers' => 'slash-lg', 'Shop_VIP' => 'gem',
    ];

    public function __construct(private Settings $settings)
    {
    }

    /** @return array{icon: string, tone: string} */
    public function category(string $name): array
    {
        $own = $this->saved('categories')[$name] ?? null;
        [$icon, $tone] = self::CATEGORIES[$name] ?? ['tag-fill', 'muted'];

        return [
            'icon' => is_array($own) && is_string($own['icon'] ?? null) && self::isIcon($own['icon']) ? $own['icon'] : $icon,
            'tone' => is_array($own) && in_array($own['tone'] ?? null, self::TONES, true) ? $own['tone'] : $tone,
        ];
    }

    /** Its module's, where the panel knows that; otherwise its category's. */
    public function icon(Item $item): string
    {
        return self::MODULES[$item->module] ?? $this->category($item->category)['icon'];
    }

    public function picture(string $itemId): string
    {
        return $this->pictures()[$itemId] ?? '';
    }

    /** @return array<string, string> item id => path */
    public function pictures(): array
    {
        $pictures = [];
        foreach ($this->saved('pictures') as $id => $path) {
            if (is_string($path) && Uploads::isOurs($path)) {
                $pictures[(string) $id] = $path;
            }
        }

        return $pictures;
    }

    /** @param array<string, array{icon: string, tone: string}> $categories */
    public function saveCategories(array $categories): void
    {
        $this->settings->set('shop', 'look', ['categories' => $categories + $this->saved('categories'), 'pictures' => $this->pictures()]);
    }

    /** @param array<string, string> $pictures */
    public function savePictures(array $pictures): void
    {
        $this->settings->set('shop', 'look', ['categories' => $this->saved('categories'), 'pictures' => $pictures]);
    }

    public static function isIcon(string $name): bool
    {
        return preg_match('/^[a-z0-9-]{1,48}$/D', $name) === 1;
    }

    /** @return array<array-key, mixed> */
    private function saved(string $part): array
    {
        $look = $this->settings->get('shop', 'look');

        return is_array($look) && is_array($look[$part] ?? null) ? $look[$part] : [];
    }
}
