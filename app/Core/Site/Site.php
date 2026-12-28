<?php

declare(strict_types=1);

namespace App\Core\Site;

use App\Core\Settings;

defined('SP_ROOT') || exit;

/** The owner's words and pictures on the home page and around every page. What they leave empty is the translated text. */
final readonly class Site
{
    /** Text => its greatest length. */
    public const array TEXTS = [
        'tagline' => 32,
        'eyebrow' => 64,
        'title' => 64,
        'lead' => 300,
        'button' => 32,
        'address' => Address::LENGTH,
        'footer' => 120,
    ];
    /** Picture => the longest side it is kept at. */
    public const array IMAGES = ['logo' => 256, 'hero' => 1920, 'background' => 2560];

    public function __construct(private Settings $settings)
    {
    }

    /** '' where nothing is set. */
    public function get(string $key): string
    {
        $saved = $this->settings->get('core', 'site');
        $value = is_array($saved) ? $saved[$key] ?? '' : '';

        return is_string($value) && (!isset(self::IMAGES[$key]) || Uploads::isOurs($value)) ? $value : '';
    }

    /** @return array<string, string> */
    public function all(): array
    {
        $keys = array_keys(self::TEXTS + self::IMAGES);

        return array_combine($keys, array_map($this->get(...), $keys));
    }

    /** @param array<string, string> $values */
    public function save(array $values): void
    {
        $this->settings->set(
            'core',
            'site',
            array_filter(array_intersect_key($values, self::TEXTS + self::IMAGES), static fn (string $v): bool => $v !== ''),
        );
    }
}
