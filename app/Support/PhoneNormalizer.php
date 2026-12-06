<?php

namespace App\Support;

class PhoneNormalizer
{
    /**
     * Normalize a raw Philippine mobile number into E.164 format (+639XXXXXXXXX).
     *
     * @throws \InvalidArgumentException
     */
    public static function normalize(string $raw): string
    {
        $cleaned = preg_replace('/[\s\-\(\)\.]+/', '', trim($raw));

        if (preg_match('/^09\d{9}$/', $cleaned) === 1) {
            return '+63'.substr($cleaned, 1);
        }

        if (preg_match('/^639\d{9}$/', $cleaned) === 1) {
            return '+'.$cleaned;
        }

        if (preg_match('/^\+639\d{9}$/', $cleaned) === 1) {
            return $cleaned;
        }

        throw new \InvalidArgumentException('Invalid Philippine mobile number.');
    }
}
