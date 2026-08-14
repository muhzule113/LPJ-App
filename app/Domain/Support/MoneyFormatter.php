<?php

namespace App\Domain\Support;

final class MoneyFormatter
{
    public static function rupiah(string|int|float|null $amount): string
    {
        $amount = str_replace(',', '.', trim((string) ($amount ?? '0')));
        if (! preg_match('/^-?\d+(?:\.\d+)?$/', $amount)) {
            $amount = '0';
        }
        $parts = explode('.', bcadd($amount, '0', 2));
        $parts[1] = str_pad($parts[1] ?? '0', 2, '0');

        return 'Rp'.number_format((int) $parts[0], 0, ',', '.').','.$parts[1];
    }
}
