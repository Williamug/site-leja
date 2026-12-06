<?php

namespace App\Support;

/**
 * Ugandan phone numbers, stored in E.164 (+256 then nine digits) and shown
 * grouped: "+256 772 418 230" (PRD §9.5).
 *
 * People type them in many ways: 0772 418230, 772418230, 256772418230,
 * +256 772-418-230. All of these normalise to +256772418230.
 */
final class UgandaPhone
{
    /**
     * The number in E.164, or null when it is not a Ugandan number.
     */
    public static function normalise(?string $typed): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $typed);

        $national = match (true) {
            strlen($digits) === 12 && str_starts_with($digits, '256') => substr($digits, 3),
            strlen($digits) === 10 && str_starts_with($digits, '0') => substr($digits, 1),
            strlen($digits) === 9 => $digits,
            default => null,
        };

        if ($national === null || str_starts_with($national, '0')) {
            return null;
        }

        return "+256{$national}";
    }

    /**
     * A stored number as people read it: "+256 772 418 230".
     */
    public static function format(?string $stored): ?string
    {
        $normalised = self::normalise($stored);

        if ($normalised === null) {
            return $stored;
        }

        $national = substr($normalised, 4);

        return '+256 '.substr($national, 0, 3).' '.substr($national, 3, 3).' '.substr($national, 6);
    }
}
