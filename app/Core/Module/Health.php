<?php

declare(strict_types=1);

namespace App\Core\Module;

defined('SP_ROOT') || exit;

/** The result of a module's checks. A failure keeps the module from being enabled; a warning does not. */
final class Health
{
    /** @var list<array{level: 'ok'|'warn'|'fail', message: string}> */
    private array $checks = [];

    public function ok(string $message): void
    {
        $this->checks[] = ['level' => 'ok', 'message' => $message];
    }

    public function warn(string $message): void
    {
        $this->checks[] = ['level' => 'warn', 'message' => $message];
    }

    public function fail(string $message): void
    {
        $this->checks[] = ['level' => 'fail', 'message' => $message];
    }

    /** @return list<array{level: 'ok'|'warn'|'fail', message: string}> */
    public function checks(): array
    {
        return $this->checks;
    }

    /** @return 'ok'|'warn'|'fail' */
    public function status(): string
    {
        $levels = array_column($this->checks, 'level');

        return match (true) {
            in_array('fail', $levels, true) => 'fail',
            in_array('warn', $levels, true) => 'warn',
            default => 'ok',
        };
    }

    /** @return list<string> */
    public function problems(): array
    {
        return array_values(array_map(
            static fn (array $c): string => $c['message'],
            array_filter($this->checks, static fn (array $c): bool => $c['level'] !== 'ok'),
        ));
    }
}
