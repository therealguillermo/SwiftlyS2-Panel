<?php

declare(strict_types=1);

namespace App\Core\Module;

use Closure;
use Throwable;

defined('SP_ROOT') || exit;

/**
 * Where modules add to the panel (POC §6.3). Core never names a module: it asks a hook and uses what comes back.
 *
 * nav.public, nav.admin   () => NavEntry
 * landing.widgets         () => Panel
 * landing.figures, admin.figures  () => Figure
 * profile.tabs, .overview (string $steamId) => Panel
 * profile.header          (string $steamId) => Raw
 * player.search           (string $query) => list of [steamId, name]
 * player.name             (list<string> $steamIds) => array steamId => name; the first module to know wins
 * player.online           (string $steamId) => ?bool; true until half a minute after they left, when plugins have saved
 *                         them; null when unknown. Whoever needs them gone asks Access\Presence
 * role.sources            () => RoleSource
 * game.permissions        (string $steamId) => list<string>
 * game.servers            () => list<GameServer>; whoever needs them asks GameServers
 * admin.dashboard         () => Panel
 * changed                 (Change $change) => nothing; after the page is sent, for whoever wants to pass it on
 * cron                    () => Schedule\Task, work that repeats by itself
 *
 * A module can ask a hook of its own in the same way, named after its id, for others to add to its pages.
 */
final class Hooks
{
    /** @var array<string, list<array{int, int, string, Closure}>> */
    private array $listeners = [];

    private string $module = 'core';

    private int $count = 0;

    /** @param Closure(string, string, Throwable): void $onError module, hook, error */
    public function __construct(private readonly Closure $onError)
    {
    }

    /** Set by the module manager, so that a failure is reported against the right module. */
    public function actAs(string $module): void
    {
        $this->module = $module;
    }

    /** Lower weights come first. */
    public function on(string $hook, callable $listener, int $weight = 100): void
    {
        $this->listeners[$hook][] = [$weight, $this->count++, $this->module, $listener(...)];
    }

    /**
     * Asks every listener. One that fails is logged and left out; the page goes on without it.
     *
     * @return list<mixed> in weight order, without nulls
     */
    public function collect(string $hook, mixed ...$args): array
    {
        return $this->ask($hook, $args)[0];
    }

    /**
     * As collect(), for callers that must know when an answer is missing.
     *
     * @param array<array-key, mixed> $args
     * @return array{list<mixed>, bool} the answers, and whether every listener gave one without failing
     */
    public function ask(string $hook, array $args = []): array
    {
        $listeners = $this->listeners[$hook] ?? [];
        usort($listeners, static fn (array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        $answers = [];
        $complete = true;
        foreach ($listeners as [, , $module, $listener]) {
            try {
                $answer = $listener(...$args);
                if ($answer !== null) {
                    $answers[] = $answer;
                }
            } catch (Throwable $e) {
                $complete = false;
                ($this->onError)($module, $hook, $e);
            }
        }

        return [$answers, $complete];
    }
}
