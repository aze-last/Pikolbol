<?php

namespace Tests\Unit;

use App\Support\PhoneNormalizer;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneNormalizerTest extends TestCase
{
    #[DataProvider('validPhoneProvider')]
    public function test_normalize_converts_valid_philippine_mobile_numbers_to_e164(string $raw, string $expected): void
    {
        $this->assertSame($expected, PhoneNormalizer::normalize($raw));
    }

    public static function validPhoneProvider(): array
    {
        return [
            'local 0-prefixed mobile' => ['09171234567', '+639171234567'],
            'country code without plus' => ['639171234567', '+639171234567'],
            'e164 with plus' => ['+639171234567', '+639171234567'],
            'formatted with plus, spaces and dashes' => ['+63 917-123-4567', '+639171234567'],
            'parenthesized local format' => ['(0917) 123 4567', '+639171234567'],
        ];
    }

    #[DataProvider('invalidPhoneProvider')]
    public function test_normalize_rejects_invalid_input_with_invalid_argument_exception(string $raw): void
    {
        $this->expectException(InvalidArgumentException::class);

        PhoneNormalizer::normalize($raw);
    }

    public static function invalidPhoneProvider(): array
    {
        return [
            'empty string' => [''],
            'whitespace only' => ['   '],
            'too few digits' => ['12345'],
            'letters only' => ['abcdefghijk'],
            'invalid local prefix' => ['08171234567'],
            'country code missing a digit' => ['63917123456'],
            'e164 too long' => ['+6391712345678'],
        ];
    }
}
