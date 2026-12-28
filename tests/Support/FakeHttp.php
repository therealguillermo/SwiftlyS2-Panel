<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Support\HttpClient;
use Closure;
use RuntimeException;

/** Answers from the test; an address it does not know fails as a real one would. */
final class FakeHttp extends HttpClient
{
    /** @var list<string> */
    public array $asked = [];

    /** @param Closure(string): ?string $answer */
    public function __construct(public Closure $answer)
    {
    }

    public function fetch(string $url, array $form = [], int $timeout = 10): string
    {
        $this->asked[] = $url;

        return ($this->answer)($url) ?? throw new RuntimeException('no answer', 404);
    }

    public function download(string $url, string $file, int $mostBytes): string
    {
        $content = $this->fetch($url);
        file_put_contents($file, $content);

        return substr($content, 0, 1000);
    }
}
