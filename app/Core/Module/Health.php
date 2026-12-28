<?php

declare(strict_types=1);

namespace App\Core\Module;

use App\Core\I18n\Phrase;
use LogicException;

defined('SP_ROOT') || exit;

/**
 * The result of a module's checks. A failure keeps the module from being enabled; a warning does not.
 * Each message is a translation key with its values, or plain text.
 *
 * @phpstan-import-type Value from Phrase
 */
final class Health
{
    /** @var list<array{level: 'ok'|'warn'|'fail', message: Phrase}> */
    private array $checks = [];

    public function __construct(private readonly ?ModuleSettings $settings = null)
    {
    }

    /** The module's own, for its health(), which also runs before register(): while the module is still off. */
    public function settings(): ModuleSettings
    {
        return $this->settings ?? throw new LogicException('There is no such module.');
    }

    /** @param array<string, Value> $values */
    public function ok(string|Phrase $message, array $values = []): void
    {
        $this->checks[] = ['level' => 'ok', 'message' => $message instanceof Phrase ? $message : new Phrase($message, $values)];
    }

    /** @param array<string, Value> $values */
    public function warn(string|Phrase $message, array $values = []): void
    {
        $this->checks[] = ['level' => 'warn', 'message' => $message instanceof Phrase ? $message : new Phrase($message, $values)];
    }

    /** @param array<string, Value> $values */
    public function fail(string|Phrase $message, array $values = []): void
    {
        $this->checks[] = ['level' => 'fail', 'message' => $message instanceof Phrase ? $message : new Phrase($message, $values)];
    }

    /** @return list<array{level: 'ok'|'warn'|'fail', message: Phrase}> */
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

    /** @return list<Phrase> */
    public function problems(): array
    {
        return array_values(array_map(
            static fn (array $c): Phrase => $c['message'],
            array_filter($this->checks, static fn (array $c): bool => $c['level'] !== 'ok'),
        ));
    }
}
