<?php

declare(strict_types=1);

namespace Modules\Ranks;

use App\Core\Module\ModuleSettings;
use InvalidArgumentException;

defined('SP_ROOT') || exit;

/** The ladders of the module settings. One that is not usable is left out, and the health check says why. */
final class Ladders
{
    public const string MAIN = 'main';

    /** @var list<string> */
    private array $problems = [];

    public readonly Prestige $prestige;

    /** @var non-empty-array<string, Ladder> */
    private readonly array $ladders;

    /** @var array<string, Leaderboard> */
    private array $boards = [];

    public function __construct(private readonly ModuleSettings $settings)
    {
        $ladders = [self::MAIN => new Ladder(
            self::MAIN,
            $settings->string('name'),
            $settings->connectionName('ranks'),
            $settings->string('tablePrefix'),
            $settings->string('tableSuffix'),
            $settings->int('startPoints'),
            $this->tiers($settings->get('tiers'), Tiers::premier(), 'The rank ladder'),
        )];
        $more = $settings->get('ladders');
        foreach (is_array($more) ? array_values($more) : [] as $i => $l) {
            $ladder = is_array($l) ? $this->read($l) : null;
            if ($ladder === null || isset($ladders[$ladder->id])) {
                $this->problems[] = 'Further ladder ' . ($i + 1) . ' is left out: it needs an "id" of its own in lowercase letters and digits, a "name", and affixes of letters, digits and underscores.';
            } else {
                $ladders[$ladder->id] = $ladder;
            }
        }
        $this->ladders = $ladders;
        $levels = $settings->get('prestige');
        try {
            $prestige = Prestige::fromConfig(is_array($levels) ? $levels : []);
        } catch (InvalidArgumentException $e) {
            $this->problems[] = "Prestige is not shown: {$e->getMessage()}";
            $prestige = Prestige::fromConfig([]);
        }
        $this->prestige = $prestige;
    }

    /** @return non-empty-array<string, Ladder> */
    public function all(): array
    {
        return $this->ladders;
    }

    /** @return list<string> */
    public function problems(): array
    {
        return $this->problems;
    }

    public function board(string $id = self::MAIN): ?Leaderboard
    {
        $ladder = $this->ladders[$id] ?? null;

        return $ladder === null ? null : $this->boards[$id] ??= new Leaderboard($this->settings->connectionNamed($ladder->connection), $ladder);
    }

    /** @param array<array-key, mixed> $l */
    private function read(array $l): ?Ladder
    {
        $text = static fn (string $key, string $default = ''): string => is_scalar($l[$key] ?? null) ? (string) $l[$key] : $default;
        [$id, $name, $prefix, $suffix] = [$text('id'), $text('name'), $text('tablePrefix'), $text('tableSuffix')];
        if (!preg_match('/^[a-z0-9]{1,32}$/D', $id) || $name === '' || !preg_match('/^[A-Za-z0-9_]{0,64}$/D', $prefix . $suffix)) {
            return null;
        }
        $isElo = $text('type') === 'elo';

        return new Ladder(
            $id,
            $name,
            $text('connection', $this->settings->connectionName('ranks')),
            $prefix,
            $suffix,
            (int) $text('startPoints', $isElo ? '1000' : '0'),
            $this->tiers($l['tiers'] ?? [], $isElo ? Tiers::elo() : Tiers::premier(), "The rank ladder of $name"),
            $isElo,
        );
    }

    private function tiers(mixed $config, Tiers $shipped, string $what): Tiers
    {
        if (!is_array($config) || $config === []) {
            return $shipped;
        }
        try {
            return Tiers::fromConfig($config);
        } catch (InvalidArgumentException $e) {
            $this->problems[] = "$what is not used, the shipped one is: {$e->getMessage()}";

            return $shipped;
        }
    }
}
