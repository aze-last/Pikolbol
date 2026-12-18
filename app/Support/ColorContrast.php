<?php

namespace App\Support;

class ColorContrast
{
    public static function luminance(string $hex): float
    {
        $hex = ltrim(trim($hex), '#');
        if (strlen($hex) !== 6) {
            return 0.0;
        }

        $channels = [
            hexdec(substr($hex, 0, 2)) / 255,
            hexdec(substr($hex, 2, 2)) / 255,
            hexdec(substr($hex, 4, 2)) / 255,
        ];

        $linear = array_map(static function (float $c): float {
            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, $channels);

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    }

    public static function ratio(string $hexA, string $hexB): float
    {
        $l1 = self::luminance($hexA);
        $l2 = self::luminance($hexB);
        $lighter = max($l1, $l2);
        $darker = min($l1, $l2);

        return round(($lighter + 0.05) / ($darker + 0.05), 2);
    }

    public static function meetsAA(string $hexA, string $hexB, float $min = 4.5): bool
    {
        return self::ratio($hexA, $hexB) >= $min;
    }
}
