<?php

declare(strict_types=1);

namespace App\Core\Support;

use Closure;

defined('SP_ROOT') || exit;

/** Files in storage/cache (POC §14). Never the basis of a decision to write: read that fresh. */
final readonly class Cache
{
    /** Nothing here is worth keeping longer: what lives on is written again, and the rest is pages that nobody reads. */
    private const int KEEP_SECONDS = 86_400;

    /** One write in this many clears what is older, as PHP does with sessions. */
    private const int SWEEP_ONE_IN = 200;

    public function __construct(private string $folder)
    {
    }

    /**
     * The stored value while it is younger than $seconds, otherwise a new one. While one request makes it, others get
     * the old value, so an expired leaderboard is not computed by every visitor at once. A failure is not stored.
     *
     * @template T of array<array-key, mixed>|scalar
     * @param Closure(): T $make
     * @return T
     */
    public function remember(string $key, int $seconds, Closure $make): mixed
    {
        $old = $this->read($key);
        if ($old !== null && time() - $old['at'] < $seconds) {
            /** @var T */
            return $old['value'];
        }
        $lock = @fopen($this->file($key) . '.lock', 'c');
        $mine = $lock !== false && flock($lock, LOCK_EX | LOCK_NB);
        try {
            if (!$mine && $old !== null && time() - $old['at'] < $seconds + 60) {
                /** @var T */
                return $old['value'];
            }
            $value = $make();
            $this->put($key, $value);

            return $value;
        } finally {
            if ($lock !== false) {
                fclose($lock);
            }
        }
    }

    /** The last value however old, or null. */
    public function last(string $key): mixed
    {
        return $this->read($key)['value'] ?? null;
    }

    public function put(string $key, mixed $value): void
    {
        $file = $this->file($key);
        $temporary = $file . '.' . bin2hex(random_bytes(4));
        // JSON and not serialize(): reading it back can never build an object.
        if (@file_put_contents($temporary, json_encode(['at' => time(), 'value' => $value], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION | JSON_INVALID_UTF8_SUBSTITUTE)) !== false) {
            @rename($temporary, $file);
        }
        if (random_int(1, self::SWEEP_ONE_IN) === 1) {
            $this->sweep();
        }
    }

    public function sweep(): void
    {
        foreach (glob("$this->folder/*.json*") ?: [] as $file) {
            if ((int) @filemtime($file) < time() - self::KEEP_SECONDS) {
                @unlink($file);
            }
        }
    }

    /** @return array{at: int, value: mixed}|null */
    private function read(string $key): ?array
    {
        $json = @file_get_contents($this->file($key));
        $data = $json === false ? null : json_decode($json, true);

        return is_array($data) && is_int($data['at'] ?? null) && array_key_exists('value', $data) ? ['at' => $data['at'], 'value' => $data['value']] : null;
    }

    private function file(string $key): string
    {
        return "$this->folder/" . hash('sha256', $key) . '.json';
    }
}
