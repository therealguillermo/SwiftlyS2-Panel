<?php

declare(strict_types=1);

namespace App\Core\Support;

use App\Core\Db\DbException;
use Throwable;

defined('SP_ROOT') || exit;

/** storage/logs/panel-YYYY-MM-DD.log, which no visitor can read. */
final readonly class Log
{
    private const int KEEP_DAYS = 30;

    public function __construct(private string $folder)
    {
    }

    public function error(string $where, Throwable $e): void
    {
        $detail = $e instanceof DbException ? $e->getMessage() . ' ' . $e->driverMessage() : $e::class . ': ' . $e->getMessage();
        $this->write('error', $where, "$detail at {$e->getFile()}:{$e->getLine()}");
    }

    public function warning(string $where, string $message): void
    {
        $this->write('warning', $where, $message);
    }

    private function write(string $level, string $where, string $message): void
    {
        // One entry, one line: a player's name cannot forge another.
        $line = sprintf("%s %s [%s] %s\n", gmdate('Y-m-d\TH:i:s\Z'), $level, $where, preg_replace('/\s+/', ' ', $message));
        $file = "$this->folder/panel-" . gmdate('Y-m-d') . '.log';
        $isNew = !is_file($file);
        if (@file_put_contents($file, $line, FILE_APPEND | LOCK_EX) === false) {
            error_log("SwiftlyS2 Panel: $line");
        } elseif ($isNew) {
            $this->rotate();
        }
    }

    private function rotate(): void
    {
        $oldest = 'panel-' . gmdate('Y-m-d', time() - self::KEEP_DAYS * 86_400) . '.log';
        foreach (glob("$this->folder/panel-????-??-??.log") ?: [] as $file) {
            if (basename($file) < $oldest) {
                @unlink($file);
            }
        }
    }
}
