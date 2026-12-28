<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\I18n\{Phrase, Translator};
use App\Core\Support\Log;
use Throwable;

/** What a visitor reads, in English. */
final class Texts
{
    public static function of(Phrase|Throwable|string $what): string
    {
        return (new Translator(SP_ROOT . '/app/lang', new Log(sys_get_temp_dir())))->get($what instanceof Throwable ? Phrase::of($what) : $what);
    }
}
