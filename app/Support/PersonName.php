<?php

namespace App\Support;

/**
 * Capitalization rules for personnel names (first, middle, last name and qualifier).
 *
 * Storage: title case ("dela cruz" -> "Dela Cruz", "o'neil" -> "O'Neil", "santos-reyes" -> "Santos-Reyes").
 * Display: title case, or UPPERCASE for officers (see User::usesUppercaseNames()).
 * Roman numerals ("II", "III", "IV") always stay uppercase.
 */
class PersonName
{
    /**
     * Normalizes a name for storage: trims, collapses repeated spaces and applies title case.
     */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim(preg_replace('/\s+/u', ' ', $value));
        if ($value === '') {
            return '';
        }

        // Capitalize the first letter of each component; components are split on spaces,
        // hyphens, apostrophes and periods, which are kept as-is.
        $parts = preg_split("/([\\s\\-'’.])/u", mb_strtolower($value), -1, PREG_SPLIT_DELIM_CAPTURE);

        return implode('', array_map(function (string $part) {
            if (self::isRomanNumeral($part)) {
                return mb_strtoupper($part);
            }

            return mb_strtoupper(mb_substr($part, 0, 1)) . mb_substr($part, 1);
        }, $parts));
    }

    /**
     * Formats a stored name for display.
     */
    public static function display(?string $value, bool $uppercase = false): string
    {
        $value = (string) $value;

        return $uppercase ? mb_strtoupper($value) : (string) self::normalize($value);
    }

    protected static function isRomanNumeral(string $part): bool
    {
        // Qualifiers such as II, III, IV, VI ... XX; single letters (I, V, X) are treated as initials.
        return mb_strlen($part) > 1 && (bool) preg_match('/^(x{0,2})(ix|iv|v?i{0,3})$/i', $part);
    }
}
