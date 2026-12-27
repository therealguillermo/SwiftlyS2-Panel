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

    public function __construct(private Settings $settings)
    {
    }

    /** @return array{nav: string, width: string, order: array<string, list<string>>} */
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
     * @return array{nav: string, width: string, order: array<string, list<string>>}
     */
    public static function clean(array $layout): array
    {
        $order = [];
        foreach (is_array($layout['order'] ?? null) ? $layout['order'] : [] as $group => $ids) {
            if (is_string($group) && preg_match('/^[a-z.]{1,40}$/D', $group) && is_array($ids)) {
                $order[$group] = array_values(array_unique(array_filter($ids, static fn (mixed $id): bool => is_string($id) && preg_match('/^[a-z0-9._-]{1,64}$/D', $id) === 1)));
            }
        }
        $nav = $layout['nav'] ?? null;
        $width = $layout['width'] ?? null;

        return [
            'nav' => is_string($nav) && in_array($nav, self::NAV, true) ? $nav : 'top',
            'width' => is_string($width) && in_array($width, self::WIDTH, true) ? $width : 'fixed',
            'order' => $order,
        ];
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
