<?php

declare(strict_types=1);

namespace App\Core\View;

use InvalidArgumentException;
use Throwable;

defined('SP_ROOT') || exit;

/**
 * Native PHP templates. A template sees its data as variables and the engine as $v:
 *
 *   <?php $v->extend('layouts/public', ['title' => 'Servers']) ?>
 *   <h1><?= $v->e($name) ?></h1>
 *
 * Names are 'pages/home' for core and 'ranks::leaderboard' for a module.
 */
final class Engine
{
    /** @var array<string, string> namespace => folder; '' is core */
    private array $paths = [];

    /** @var array<string, mixed> */
    private array $shared = [];

    /** @var array{string, array<string, mixed>}|null */
    private ?array $layout = null;

    private string $content = '';

    public function __construct(string $corePath)
    {
        $this->paths[''] = $corePath;
    }

    public function addNamespace(string $namespace, string $path): void
    {
        $this->paths[$namespace] = $path;
    }

    /** Makes a value visible in every template. */
    public function share(string $name, mixed $value): void
    {
        $this->shared[$name] = $value;
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = [], bool $fragment = false): string
    {
        [$outerLayout, $outerContent] = [$this->layout, $this->content];
        $this->layout = null;
        try {
            $html = $this->capture($template, $data);
            while (!$fragment && ($layout = $this->takeLayout()) !== null) {
                $this->content = $html;
                $html = $this->capture(...$layout);
            }

            return $html;
        } finally {
            [$this->layout, $this->content] = [$outerLayout, $outerContent];
        }
    }

    /** @param array<string, mixed> $data */
    public function extend(string $layout, array $data = []): void
    {
        $this->layout = [$layout, $data];
    }

    /** Inside a layout: the page it wraps. */
    public function content(): Raw
    {
        return new Raw($this->content);
    }

    /** @param array<string, mixed> $data */
    public function partial(string $template, array $data = []): Raw
    {
        return new Raw($this->render($template, $data, true));
    }

    /** Escapes for text and quoted attributes. Player names are attacker-controlled. */
    public function e(mixed $value): string
    {
        if ($value instanceof Raw) {
            return (string) $value;
        }

        return htmlspecialchars(
            is_scalar($value) || $value instanceof \Stringable ? (string) $value : '',
            ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5,
            'UTF-8',
        );
    }

    /**
     * The layout the last template asked for, if any; asked once.
     *
     * @return array{string, array<string, mixed>}|null
     */
    private function takeLayout(): ?array
    {
        [$layout, $this->layout] = [$this->layout, null];

        return $layout;
    }

    /** @param array<string, mixed> $__data */
    private function capture(string $__template, array $__data): string
    {
        $__file = $this->find($__template);
        $__run = function () use ($__file, $__data): void {
            $v = $this;
            extract($this->shared, EXTR_SKIP);
            extract($__data, EXTR_OVERWRITE | EXTR_REFS);
            require $__file;
        };
        $level = ob_get_level();
        ob_start();
        try {
            $__run();

            return (string) ob_get_clean();
        } catch (Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean(); // never send half a page
            }
            throw $e;
        }
    }

    private function find(string $template): string
    {
        [$namespace, $name] = str_contains($template, '::') ? explode('::', $template, 2) : ['', $template];
        $path = $this->paths[$namespace] ?? throw new InvalidArgumentException("Unknown view namespace $namespace.");
        if (!preg_match('#^[a-z0-9_/-]+$#', $name) || !is_file($file = "$path/$name.php")) {
            throw new InvalidArgumentException("There is no template $template.");
        }

        return $file;
    }
}
