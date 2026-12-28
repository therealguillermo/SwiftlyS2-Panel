<?php

declare(strict_types=1);

namespace Modules\Ranks;

use App\Core\I18n\Refusal;
use InvalidArgumentException;

defined('SP_ROOT') || exit;

/** A rank ladder: the plugin's ranks.jsonc, or what it ships with. The database does not hold it. */
final readonly class Tiers
{
    /** The Premier bands of ranks.jsonc. */
    private const array PREMIER = [
        ['Grey', '#B0C3D9', 0], ['Light Blue', '#5E98D9', 5000], ['Blue', '#4B69FF', 10000], ['Purple', '#8847FF', 15000],
        ['Pink', '#D32CE6', 20000], ['Red', '#EB4B4B', 25000], ['Gold', '#CAAB05', 30000],
    ];

    /** ranks-elo.jsonc of Ranks_EloPoints. */
    private const array ELO = [
        ['Level 1', '#B0C3D9', 0], ['Level 2', '#B0C3D9', 750], ['Level 3', '#5E98D9', 900], ['Level 4', '#5E98D9', 1000], ['Level 5', '#4B69FF', 1100],
        ['Level 6', '#4B69FF', 1250], ['Level 7', '#8847FF', 1400], ['Level 8', '#8847FF', 1550], ['Level 9', '#D32CE6', 1750], ['Level 10', '#FFD700', 2000],
    ];

    /**
     * @param non-empty-list<array{name: string, hex: string, points: int}> $all lowest first
     * @param bool $isPremier the shipped bands, which the theme has its own colours for
     */
    private function __construct(public array $all, public bool $isPremier = false)
    {
    }

    public static function premier(): self
    {
        return new self(self::shipped(self::PREMIER), true);
    }

    public static function elo(): self
    {
        return new self(self::shipped(self::ELO));
    }

    /**
     * @param array<array-key, mixed> $config ranks.jsonc, decoded
     * @throws InvalidArgumentException saying what is wrong with it
     */
    public static function fromConfig(array $config): self
    {
        $given = $config['Ladder']['Tiers'] ?? $config['Tiers'] ?? $config;
        $tiers = [];
        foreach (is_array($given) ? $given : [] as $t) {
            if (!is_array($t) || !is_string($t['Name'] ?? null) || !is_int($t['Points'] ?? null)) {
                throw new Refusal('ranks.no.tier');
            }
            $hex = $t['Hex'] ?? null;
            $tiers[] = [
                'name' => $t['Name'],
                'hex' => is_string($hex) && preg_match('/^#[0-9a-f]{6}$/iD', $hex) ? $hex : '#FFFFFF',
                'points' => $t['Points'],
            ];
        }
        usort($tiers, static fn (array $a, array $b): int => $a['points'] <=> $b['points']);

        return $tiers === [] ? throw new Refusal('ranks.no.tiers') : new self($tiers);
    }

    /** Which tier these points are in; those below the lowest are in the lowest. */
    public function indexOf(int|float $points): int
    {
        $index = 0;
        foreach ($this->all as $i => $tier) {
            if ($points >= $tier['points']) {
                $index = $i;
            }
        }

        return $index;
    }

    /** @return array{name: string, hex: string, points: int} */
    public function of(int|float $points): array
    {
        return $this->all[$this->indexOf($points)];
    }

    /** @return array{name: string, hex: string, points: int}|null null at the top */
    public function after(int|float $points): ?array
    {
        return $this->all[$this->indexOf($points) + 1] ?? null;
    }

    /** Percent of the way from this tier to the next. */
    public function progress(int|float $points): float
    {
        $next = $this->after($points);

        return $next === null ? 100 : max(0, ($points - $this->of($points)['points']) * 100 / max(1, $next['points'] - $this->of($points)['points']));
    }

    /**
     * @param non-empty-list<array{string, string, int}> $tiers
     * @return non-empty-list<array{name: string, hex: string, points: int}>
     */
    private static function shipped(array $tiers): array
    {
        return array_map(static fn (array $t): array => ['name' => $t[0], 'hex' => $t[1], 'points' => $t[2]], $tiers);
    }
}
