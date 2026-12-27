<?php

declare(strict_types=1);

namespace Modules\Ranks;

use App\Core\Support\Jsonc;
use InvalidArgumentException;

defined('SP_ROOT') || exit;

/** Levels of Ranks_Prestige. It has no table: a level follows from all the points a player has stored. */
final readonly class Prestige
{
    /** @param list<array{level: int, points: int}> $levels lowest first */
    private function __construct(public array $levels)
    {
    }

    /**
     * @param array<array-key, mixed> $config the module's file, or only its Levels; empty when the servers do not run it
     * @throws InvalidArgumentException saying what is wrong with it
     */
    public static function fromConfig(array $config): self
    {
        $given = Jsonc::at($config, 'Main', 'Levels') ?? Jsonc::at($config, 'Levels') ?? $config;
        $levels = [];
        foreach (is_array($given) ? $given : [] as $l) {
            [$level, $points] = [Jsonc::at($l, 'Level'), Jsonc::at($l, 'MinimumPoints')];
            if (!is_int($level) || !is_int($points)) {
                throw new InvalidArgumentException('Every prestige level needs a whole "Level" and "MinimumPoints".');
            }
            $levels[] = ['level' => $level, 'points' => $points];
        }
        usort($levels, static fn (array $a, array $b): int => $a['points'] <=> $b['points']);

        return new self($levels);
    }

    public function level(int $points): int
    {
        $reached = array_filter($this->levels, static fn (array $l): bool => $points >= $l['points']);

        return $reached === [] ? 0 : $reached[array_key_last($reached)]['level'];
    }

    /** @return int|null what the next level needs; null at the top */
    public function next(int $points): ?int
    {
        foreach ($this->levels as $level) {
            if ($points < $level['points']) {
                return $level['points'];
            }
        }

        return null;
    }
}
