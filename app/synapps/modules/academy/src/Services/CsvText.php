<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

class CsvText
{
    public static function safe(string $value): string
    {
        return preg_match('/\A(?:[\p{Z}\x{FEFF}\x00-\x20]*[=+\-@＝＋－＠]|[\t\r\n])/u', $value) ? "'".$value : $value;
    }
}
