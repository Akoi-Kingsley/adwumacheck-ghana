<?php

namespace App\Support;

use InvalidArgumentException;

class GhanaPhone
{
    /**
     * Normalize a Ghanaian phone number to +233XXXXXXXXX format.
     *
     * Accepts inputs such as:
     * - 024 123 4567
     * - 055-123-4567
     * - 233241234567
     * - +233241234567
     */
    public static function normalize(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', trim($phone)) ?? '';

        if (str_starts_with($digits, '00233') && strlen($digits) === 14) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            return '+233'.substr($digits, 1);
        }

        if (str_starts_with($digits, '233') && strlen($digits) === 12) {
            return '+'.$digits;
        }

        throw new InvalidArgumentException('Please enter a valid Ghanaian phone number (e.g. 024 123 4567 or +233241234567).');
    }

    /**
     * Check whether a string can be normalized as a valid Ghanaian phone number.
     */
    public static function isValid(string $phone): bool
    {
        try {
            $normalized = self::normalize($phone);

            return (bool) preg_match('/^\+233[235]\d{8}$/', $normalized);
        } catch (InvalidArgumentException) {
            return false;
        }
    }
}
