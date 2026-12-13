<?php

namespace App\Support;

/**
 * Merapikan nomor WhatsApp Indonesia ke format internasional tanpa "+", mis. 6281295031000.
 */
final class PhoneNumber
{
    public static function normalize(string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        $length = strlen($digits);

        if (! str_starts_with($digits, '628') || $length < 10 || $length > 15) {
            return null;
        }

        return $digits;
    }
}
