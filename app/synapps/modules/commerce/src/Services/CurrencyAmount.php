<?php

declare(strict_types=1);

namespace SynApps\Modules\Commerce\Services;

class CurrencyAmount
{
    public static function idr(int $minor): string
    {
        $whole = number_format(intdiv($minor, 100), 0, ',', '.');
        $fraction = $minor % 100;

        return 'Rp '.$whole.($fraction === 0 ? '' : ','.str_pad((string) $fraction, 2, '0', STR_PAD_LEFT));
    }
}
