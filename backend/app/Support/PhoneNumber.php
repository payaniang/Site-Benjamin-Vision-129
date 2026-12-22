<?php

namespace App\Support;

final class PhoneNumber
{
    public static function normalize(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '00221')) {
            return substr($digits, 5);
        }

        if (strlen($digits) > 9 && str_starts_with($digits, '221')) {
            return substr($digits, 3);
        }

        return $digits;
    }

    public static function isValidSenegalese(string $phone): bool
    {
        return preg_match('/^\d{9}$/', self::normalize($phone)) === 1;
    }
}
