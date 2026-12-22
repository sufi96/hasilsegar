<?php

namespace App\Support;

class Phone
{
    /** "012-345 6789" and "+60 12 345 6789" both become 60123456789. */
    public static function key(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if ($digits === '') {
            return null;
        }

        return str_starts_with($digits, '0') ? '6'.$digits : $digits;
    }
}
