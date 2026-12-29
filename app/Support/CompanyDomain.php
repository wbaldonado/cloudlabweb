<?php

namespace App\Support;

class CompanyDomain
{
    public static function normalize(?string $websiteOrEmail): ?string
    {
        $value = strtolower(trim((string) $websiteOrEmail));
        if ($value === '') {
            return null;
        }

        if (str_contains($value, '@')) {
            $value = substr(strrchr($value, '@') ?: '', 1);
        }

        if (! str_contains($value, '://')) {
            $value = 'https://'.$value;
        }

        $host = strtolower((string) parse_url($value, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host) ?: '';

        return $host !== '' ? $host : null;
    }
}
