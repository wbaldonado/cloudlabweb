<?php

namespace App\Support;

class ExchangeRate
{
    public static function snapshot(?string $currency): ?float
    {
        $currency = strtoupper((string) $currency);
        if ($currency === 'USD') {
            return 1.0;
        }

        $rate = (float) config('crm.usd_cop_rate', 0);

        return $rate > 0 ? round($rate, 4) : null;
    }
}
