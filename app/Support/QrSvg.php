<?php

namespace App\Support;

/**
 * Dependency-free ISO/IEC 18004 Byte-mode QR Code (ECC Level L) SVG renderer.
 */
class QrSvg
{
    /** @var array<int, array{size: int, total_codewords: int, ec_codewords: int, alignment: list<int>}> */
    private const VERSIONS = [
        1 => ['size' => 21, 'total_codewords' => 19, 'ec_codewords' => 7, 'alignment' => []],
        2 => ['size' => 25, 'total_codewords' => 34, 'ec_codewords' => 10, 'alignment' => [6, 18]],
        3 => ['size' => 29, 'total_codewords' => 55, 'ec_codewords' => 15, 'alignment' => [6, 22]],
        4 => ['size' => 33, 'total_codewords' => 80, 'ec_codewords' => 20, 'alignment' => [6, 26]],
        5 => ['size' => 37, 'total_codewords' => 108, 'ec_codewords' => 26, 'alignment' => [6, 30]],
        6 => ['size' => 41, 'total_codewords' => 136, 'ec_codewords' => 18, 'alignment' => [6, 34]],
    ];

    public static function render(string $payload, int $pixelSize = 180): string
    {
        $bytes = array_values(unpack('C*', $payload) ?: []);
        $byteLen = count($bytes);

        $version = 1;
        foreach (self::VERSIONS as $v => $spec) {
            if ($byteLen <= ($spec['total_codewords'] - 2)) {
                $version = $v;
                break;
            }
            $version = $v;
        }

        $spec = self::VERSIONS[$version];
        $size = $spec['size'];
        $dataCap = $spec['total_codewords'];
        $ecLen = $spec['ec_codewords'];

        // Encode Byte mode (0100) + 8-bit length + payload + terminator + pad bytes
        $bits = '0100'.str_pad(decbin(min($byteLen, $dataCap - 2)), 8, '0', STR_PAD_LEFT);
        for ($i = 0; $i < min($byteLen, $dataCap - 2); $i++) {
            $bits .= str_pad(decbin($bytes[$i]), 8, '0', STR_PAD_LEFT);
        }

        $maxBits = $dataCap * 8;
        $bits .= str_repeat('0', min(4, $maxBits - strlen($bits)));
        while (strlen($bits) % 8 !== 0) {
            $bits .= '0';
        }

        $padBytes = ['11101100', '00010001'];
        $padIdx = 0;
        while (strlen($bits) < $maxBits) {
            $bits .= $padBytes[$padIdx % 2];
            $padIdx++;
        }

        $dataCodewords = [];
        for ($i = 0; $i < $dataCap; $i++) {
            $dataCodewords[] = (int) bindec(substr($bits, $i * 8, 8));
        }

        if ($version === 6) {
            // Version 6 Level L has 2 blocks of 68 codewords each
            $b1 = array_slice($dataCodewords, 0, 68);
            $b2 = array_slice($dataCodewords, 68, 68);
            $ec1 = self::reedSolomon($b1, $ecLen);
            $ec2 = self::reedSolomon($b2, $ecLen);
            $finalBytes = [];
            for ($i = 0; $i < 68; $i++) {
                $finalBytes[] = $b1[$i];
                $finalBytes[] = $b2[$i];
            }
            for ($i = 0; $i < $ecLen; $i++) {
                $finalBytes[] = $ec1[$i];
                $finalBytes[] = $ec2[$i];
            }
        } else {
            $ecCodewords = self::reedSolomon($dataCodewords, $ecLen);
            $finalBytes = array_merge($dataCodewords, $ecCodewords);
        }

        $matrix = array_fill(0, $size, array_fill(0, $size, null));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        self::placeFinder($matrix, $reserved, 0, 0);
        self::placeFinder($matrix, $reserved, $size - 7, 0);
        self::placeFinder($matrix, $reserved, 0, $size - 7);
        self::placeSeparators($matrix, $reserved, $size);
        self::placeTiming($matrix, $reserved, $size);

        $align = $spec['alignment'];
        if (count($align) >= 2) {
            self::placeAlignment($matrix, $reserved, $align[1], $align[1]);
        }

        // Dark module
        $matrix[4 * $version + 9][8] = true;
        $reserved[4 * $version + 9][8] = true;

        // Reserve format information areas
        for ($i = 0; $i < 9; $i++) {
            if ($i !== 6) {
                $reserved[8][$i] = true;
                $reserved[$i][8] = true;
            }
        }
        for ($i = $size - 8; $i < $size; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }

        $stream = '';
        foreach ($finalBytes as $byte) {
            $stream .= str_pad(decbin($byte), 8, '0', STR_PAD_LEFT);
        }

        // Place data bits in zigzag
        $bitIdx = 0;
        $streamLen = strlen($stream);
        $upward = true;
        for ($col = $size - 1; $col > 0; $col -= 2) {
            if ($col === 6) {
                $col--;
            }
            for ($rowStep = 0; $rowStep < $size; $rowStep++) {
                $row = $upward ? ($size - 1 - $rowStep) : $rowStep;
                for ($cOffset = 0; $cOffset < 2; $cOffset++) {
                    $c = $col - $cOffset;
                    if (! $reserved[$row][$c]) {
                        $val = $bitIdx < $streamLen ? ($stream[$bitIdx] === '1') : false;
                        // Apply mask pattern 0: (row + col) % 2 === 0
                        if ((($row + $c) % 2) === 0) {
                            $val = ! $val;
                        }
                        $matrix[$row][$c] = $val;
                        $bitIdx++;
                    }
                }
            }
            $upward = ! $upward;
        }

        // Format info for ECC L (01) + Mask 0 (000) -> 15-bit BCH: 111011111000100
        self::placeFormat($matrix, $size, '111011111000100');

        $quiet = 2;
        $vbSize = $size + ($quiet * 2);
        $rects = '';
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($matrix[$r][$c]) {
                    $x = $c + $quiet;
                    $y = $r + $quiet;
                    $rects .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"1\" height=\"1\" fill=\"#12211B\"/>";
                }
            }
        }

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$vbSize} {$vbSize}\" width=\"{$pixelSize}\" height=\"{$pixelSize}\" role=\"img\" aria-label=\"Check-in QR code\" shape-rendering=\"crispEdges\"><rect width=\"{$vbSize}\" height=\"{$vbSize}\" fill=\"#FFFFFF\"/>{$rects}</svg>";
    }

    /**
     * @param  array<int, array<int, bool|null>>  $matrix
     * @param  array<int, array<int, bool>>  $reserved
     */
    private static function placeFinder(array &$matrix, array &$reserved, int $top, int $left): void
    {
        for ($r = 0; $r < 7; $r++) {
            for ($c = 0; $c < 7; $c++) {
                $isDark = $r === 0 || $r === 6 || $c === 0 || $c === 6 || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4);
                $matrix[$top + $r][$left + $c] = $isDark;
                $reserved[$top + $r][$left + $c] = true;
            }
        }
    }

    /**
     * @param  array<int, array<int, bool|null>>  $matrix
     * @param  array<int, array<int, bool>>  $reserved
     */
    private static function placeSeparators(array &$matrix, array &$reserved, int $size): void
    {
        for ($i = 0; $i < 8; $i++) {
            $coords = [
                [7, $i], [$i, 7],
                [7, $size - 8 + $i], [$i, $size - 8],
                [$size - 8, $i], [$size - 8 + $i, 7],
            ];
            foreach ($coords as [$r, $c]) {
                $matrix[$r][$c] = false;
                $reserved[$r][$c] = true;
            }
        }
    }

    /**
     * @param  array<int, array<int, bool|null>>  $matrix
     * @param  array<int, array<int, bool>>  $reserved
     */
    private static function placeTiming(array &$matrix, array &$reserved, int $size): void
    {
        for ($i = 8; $i < $size - 8; $i++) {
            $dark = ($i % 2) === 0;
            $matrix[6][$i] = $dark;
            $reserved[6][$i] = true;
            $matrix[$i][6] = $dark;
            $reserved[$i][6] = true;
        }
    }

    /**
     * @param  array<int, array<int, bool|null>>  $matrix
     * @param  array<int, array<int, bool>>  $reserved
     */
    private static function placeAlignment(array &$matrix, array &$reserved, int $centerR, int $centerC): void
    {
        for ($dr = -2; $dr <= 2; $dr++) {
            for ($dc = -2; $dc <= 2; $dc++) {
                $isDark = abs($dr) === 2 || abs($dc) === 2 || ($dr === 0 && $dc === 0);
                $matrix[$centerR + $dr][$centerC + $dc] = $isDark;
                $reserved[$centerR + $dr][$centerC + $dc] = true;
            }
        }
    }

    /**
     * @param  array<int, array<int, bool|null>>  $matrix
     */
    private static function placeFormat(array &$matrix, int $size, string $bits): void
    {
        $topCols = [0, 1, 2, 3, 4, 5, 7, 8];
        for ($i = 0; $i < 8; $i++) {
            $matrix[8][$topCols[$i]] = $bits[$i] === '1';
        }
        $leftRows = [7, 5, 4, 3, 2, 1, 0];
        for ($i = 0; $i < 7; $i++) {
            $matrix[$leftRows[$i]][8] = $bits[8 + $i] === '1';
        }

        for ($i = 0; $i < 7; $i++) {
            $matrix[$size - 1 - $i][8] = $bits[$i] === '1';
        }
        for ($i = 0; $i < 8; $i++) {
            $matrix[8][$size - 8 + $i] = $bits[7 + $i] === '1';
        }
    }

    /**
     * @param  list<int>  $data
     * @return list<int>
     */
    private static function reedSolomon(array $data, int $ecLen): array
    {
        $exp = array_fill(0, 512, 0);
        $log = array_fill(0, 256, 0);
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $x;
            $exp[$i + 255] = $x;
            $log[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }

        $gen = [1];
        for ($i = 0; $i < $ecLen; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            $factor = $exp[$i];
            for ($j = 0; $j < count($gen); $j++) {
                $next[$j] ^= $gen[$j];
                if ($gen[$j] !== 0) {
                    $next[$j + 1] ^= $exp[$log[$gen[$j]] + $log[$factor]];
                }
            }
            $gen = $next;
        }

        $msg = array_merge($data, array_fill(0, $ecLen, 0));
        $dataLen = count($data);
        for ($i = 0; $i < $dataLen; $i++) {
            $coef = $msg[$i];
            if ($coef !== 0) {
                for ($j = 0; $j < count($gen); $j++) {
                    if ($gen[$j] !== 0) {
                        $msg[$i + $j] ^= $exp[$log[$gen[$j]] + $log[$coef]];
                    }
                }
            }
        }

        return array_slice($msg, $dataLen, $ecLen);
    }
}
