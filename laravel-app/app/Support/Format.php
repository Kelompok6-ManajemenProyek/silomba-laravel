<?php

namespace App\Support;

use Carbon\CarbonInterface;

class Format
{
    public static function tgl(?CarbonInterface $tanggal, bool $denganJam = false): string
    {
        if (! $tanggal) {
            return '-';
        }

        return $tanggal->translatedFormat($denganJam ? 'd M Y, H:i' : 'd M Y');
    }

    public static function waLink(?string $nomor): ?string
    {
        $digit = preg_replace('/\D+/', '', (string) $nomor);
        if ($digit === '') {
            return null;
        }
        if (str_starts_with($digit, '0')) {
            $digit = '62'.substr($digit, 1);
        }

        return 'https://wa.me/'.$digit;
    }

    public static function aman(?string $url): ?string
    {
        $skema = strtolower((string) parse_url((string) $url, PHP_URL_SCHEME));

        return in_array($skema, ['http', 'https'], true) ? $url : null;
    }
}
