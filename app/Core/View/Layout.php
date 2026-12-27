<?php

declare(strict_types=1);

namespace App\Core\View;

use App\Core\Module\Panel;
use App\Core\Settings;

defined('SP_ROOT') || exit;

/** The site layout set on Admin -> Layout, the same for every visitor (POC §10.2). */
final readonly class Layout
{
    public const array NAV = ['top', 'left', 'right'];
    public const array WIDTH = ['fixed', 'fluid'];
    public const int NAME_LENGTH = 32;

    public function __construct(private Settings $settings)
    {
    }

    /** @return array{nav: string, width: string, order: array<string, list<string>>, hidden: array<string, list<string>>, names: array<string, string>} */
    public function get(): array
    {
        $saved = $this->settings->get('core', 'layout');

        return self::clean(is_array($saved) ? $saved : []);
    }

    /** @param array<array-key, mixed> $layout */
    public function save(array $layout): void
    {
        $this->settings->set('core', 'layout', self::clean($layout));
    }

    /**
     * @param array<array-key, mixed> $layout
     * @return array{nav: string, width: string, order: array<string, list<string>>, hidden: array<string, list<string>>, names: array<string, string>}
     */
    public static function clean(array $layout): array
    {
        $names = [];
        foreach (is_array($layout['names'] ?? null) ? $layout['names'] : [] as $id => $name) {
            $name = is_string($name) ? mb_substr(trim($name), 0, self::NAME_LENGTH) : '';
            if ($name !== '' && self::isId($id)) {
                $names[$id] = $name;
            }
        }
        $nav = $layout['nav'] ?? null;
        $width = $layout['width'] ?? null;

        return [
            'nav' => is_string($nav) && in_array($nav, self::NAV, true) ? $nav : 'top',
            'width' => is_string($width) && in_array($width, self::WIDTH, true) ? $width : 'fixed',
            'order' => self::ids($layout['order'] ?? null),
            'hidden' => self::ids($layout['hidden'] ?? null),
            'names' => $names,
        ];
    }

    /** @return array<string, list<string>> group => ids */
    private static function ids(mixed $groups): array
    {
        $out = [];
        foreach (is_array($groups) ? $groups : [] as $group => $ids) {
            if (is_string($group) && preg_match('/^[a-z.]{1,40}$/D', $group) && is_array($ids)) {
                $out[$group] = array_values(array_unique(array_filter($ids, self::isId(...))));
            }
        }

        return $out;
    }

    /** @phpstan-assert-if-true string $id */
    private static function isId(mixed $id): bool
    {
        return is_string($id) && preg_match('/^[a-z0-9._-]{1,64}$/D', $id) === 1;
    }

    /** Classes for <html>, so the first paint is already in the right frame. */
    public function htmlClass(): string
    {
        $layout = $this->get();

        return trim(($layout['nav'] === 'top' ? '' : "sp-nav-{$layout['nav']}") . ($layout['width'] === 'fluid' ? ' sp-fluid' : ''));
    }

    /**
     * Items in the saved order. Those it does not name yet, from a module enabled later, follow in their own order.
     *
     * @template T of object{id: string}
     * @param list<T> $items
     * @return list<T>
     */
    public function arrange(string $group, array $items): array
    {
        $byId = array_column($items, null, 'id');
        $placed = [];
        foreach ($this->get()['order'][$group] ?? [] as $id) {
            if (isset($byId[$id])) {
                $placed[] = $byId[$id];
                unset($byId[$id]);
            }
        }

        return [...$placed, ...array_values($byId)];
    }

    public function isHidden(string $group, string $id): bool
    {
        return in_array($id, $this->get()['hidden'][$group] ?? [], true);
    }

    /**
     * As arrange(), without what the owner took off the site.
     *
     * @template T of object{id: string}
     * @param list<T> $items
     * @return list<T>
     */
    public function shown(string $group, array $items): array
    {
        return array_values(array_filter($this->arrange($group, $items), fn (object $item): bool => !$this->isHidden($group, $item->id)));
    }

    /**
     * The pairing rule: a wide and a narrow panel next to each other share a row, 7 + 5 of 12 columns, in either
     * order; anything else takes the whole row. So no order leaves a gap.
     *
     * @param list<string> $sizes
     * @return list<int>
     */
    public static function spans(array $sizes): array
    {
        $spans = [];
        for ($i = 0; $i < count($sizes); $i++) {
            $pair = [$sizes[$i], $sizes[$i + 1] ?? null];
            if ($pair === [Panel::WIDE, Panel::NARROW] || $pair === [Panel::NARROW, Panel::WIDE]) {
                array_push($spans, ...($pair[0] === Panel::WIDE ? [7, 5] : [5, 7]));
                $i++;
            } else {
                $spans[] = 12;
            }
        }

        return $spans;
    }
}
