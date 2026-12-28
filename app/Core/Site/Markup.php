<?php

declare(strict_types=1);

namespace App\Core\Site;

use App\Core\Http\Router;
use App\Core\View\Raw;

defined('SP_ROOT') || exit;

/** The few marks an owner's page needs, as in Markdown. Everything is escaped first, so no HTML gets through. */
final readonly class Markup
{
    public function __construct(private Router $router)
    {
    }

    public function render(string $text): Raw
    {
        $html = '';
        foreach (preg_split('/\n\s*\n/', trim(str_replace("\r", '', $text))) ?: [] as $block) {
            // A heading ends with its line, so no empty line is needed after it.
            while (preg_match('/^(#{1,3}) +([^\n]+)\n?/', $block, $m)) {
                $level = strlen($m[1]) + 1;
                $html .= "<h$level>{$this->line($m[2])}</h$level>";
                $block = substr($block, strlen($m[0]));
            }
            $html .= trim($block) === '' ? '' : $this->block(explode("\n", trim($block, "\n")));
        }

        return new Raw($html);
    }

    /** @param list<string> $lines */
    private function block(array $lines): string
    {
        foreach (['ul' => '/^\s*[-*] +/', 'ol' => '/^\s*\d+[.)] +/'] as $list => $mark) {
            $marked = preg_grep($mark, $lines) ?: [];
            $first = array_key_first($marked);
            if ($first !== null && count($marked) === count($lines) - $first) {
                $items = array_map(
                    fn (string $l): string => '<li>' . $this->line((string) preg_replace($mark, '', $l)) . '</li>',
                    array_slice($lines, $first),
                );

                return ($first === 0 ? '' : $this->paragraph(array_slice($lines, 0, $first))) . "<$list>" . implode('', $items) . "</$list>";
            }
        }

        return $this->paragraph($lines);
    }

    /** @param list<string> $lines */
    private function paragraph(array $lines): string
    {
        return '<p>' . implode('<br>', array_map($this->line(...), $lines)) . '</p>';
    }

    /** One pass over the raw text, so that marks inside an address stay part of it. */
    private function line(string $text): string
    {
        $html = '';
        $at = 0;
        preg_match_all('/\[([^\]]+)\]\(([^\s)]+)\)|\*\*(.+?)\*\*|\*(\S(?:.*?\S)?)\*|`([^`]+)`/', $text, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($found as $m) {
            $html .= self::escape(substr($text, $at, $m[0][1] - $at));
            $html .= match (true) {
                ($m[1][0] ?? '') !== '' => $this->link($m[1][0], $m[2][0] ?? '', $m[0][0]),
                ($m[3][0] ?? '') !== '' => '<strong>' . self::escape($m[3][0]) . '</strong>',
                ($m[4][0] ?? '') !== '' => '<em>' . self::escape($m[4][0]) . '</em>',
                default => '<code>' . self::escape($m[5][0] ?? '') . '</code>',
            };
            $at = $m[0][1] + strlen($m[0][0]);
        }

        return $html . self::escape(substr($text, $at));
    }

    private function link(string $label, string $address, string $written): string
    {
        if (!Address::isAllowed($address)) {
            return self::escape($written);
        }

        return '<a href="' . self::escape(Address::url($address, $this->router)) . '"' . (Address::isElsewhere($address) ? ' target="_blank" rel="noopener"' : '') . '>' . self::escape($label) . '</a>';
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
