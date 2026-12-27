<?php

declare(strict_types=1);

namespace Modules\Shop;

defined('SP_ROOT') || exit;

/** Who owns what, in the three keys per item that ShopCore keeps in Cookies (POC §8.6). */
final readonly class Inventory
{
    private const string PREFIX = 'shopcore:item:';
    private const array KEYS = ['owned', 'enabled', 'expireat'];

    public function __construct(private Cookies $cookies)
    {
    }

    /** @return array<array-key, Owned> by item id */
    public function of(string $steamId): array
    {
        $data = $this->cookies->read($steamId);
        $owned = [];
        foreach (array_keys($data) as $key) {
            if (preg_match('/^shopcore:item:(?:owned|enabled):(.+)$/Ds', (string) $key, $m) === 1) {
                $item = self::state($data, $m[1]);
                if ($item !== null) {
                    $owned[$m[1]] = $item;
                }
            }
        }

        return $owned;
    }

    /** Not equipped, and without an end: ShopCore starts the time when the player equips it. False when they have it. */
    public function give(string $steamId, string $id): bool
    {
        $isNew = false;
        $this->cookies->change($steamId, static function (array $data) use ($id, &$isNew): array {
            $isNew = self::state($data, $id) === null;

            return $isNew ? [self::key('owned', $id) => true] + self::without($data, $id) : $data;
        });

        return $isNew;
    }

    /** @return array<array-key, mixed>|null the keys that were there, for putBack(); null when they do not have it */
    public function take(string $steamId, string $id): ?array
    {
        $taken = null;
        $this->cookies->change($steamId, static function (array $data) use ($id, &$taken): array {
            $taken = self::state($data, $id) === null ? null : array_diff_key($data, self::without($data, $id));

            return $taken === null ? $data : self::without($data, $id);
        });

        return $taken;
    }

    /** @param array<array-key, mixed> $keys */
    public function putBack(string $steamId, array $keys): void
    {
        $this->cookies->change($steamId, static fn (array $data): array => $keys + $data);
    }

    /**
     * ShopCore's GetItemState. "owned": false means nothing, "enabled" alone is from an old version and counts, and
     * what has run out stays until ShopCore next looks.
     *
     * @param array<array-key, mixed> $data
     */
    private static function state(array $data, string $id): ?Owned
    {
        $isEquipped = ($data[self::key('enabled', $id)] ?? false) === true;
        $expires = $data[self::key('expireat', $id)] ?? 0;
        $expires = is_int($expires) ? $expires : 0;
        if ((!$isEquipped && ($data[self::key('owned', $id)] ?? false) !== true) || ($expires > 0 && $expires <= time())) {
            return null;
        }

        return new Owned($id, $isEquipped, max(0, $expires));
    }

    /**
     * @param array<array-key, mixed> $data
     * @return array<array-key, mixed>
     */
    private static function without(array $data, string $id): array
    {
        return array_diff_key($data, array_flip(array_map(static fn (string $key): string => self::key($key, $id), self::KEYS)));
    }

    private static function key(string $what, string $id): string
    {
        return self::PREFIX . "$what:$id";
    }
}
