<?php

namespace App\Support;

class QrCodeSvg
{
    private const VERSION = 3;
    private const SIZE = 29;
    private const DATA_CODEWORDS = 44;
    private const EC_CODEWORDS = 26;

    public static function render(string $text, int $scale = 8, int $margin = 4): string
    {
        if (strlen($text) > 42) {
            throw new \InvalidArgumentException('QR content is too long for the local attendance QR generator.');
        }

        $matrix = array_fill(0, self::SIZE, array_fill(0, self::SIZE, false));
        $reserved = array_fill(0, self::SIZE, array_fill(0, self::SIZE, false));

        self::drawFunctionPatterns($matrix, $reserved);
        $bits = self::codewordsToBits(self::encodeData($text));
        self::drawDataBits($matrix, $reserved, $bits);
        self::applyMask($matrix, $reserved);
        self::drawFormatBits($matrix, $reserved);

        return self::toSvg($matrix, $scale, $margin);
    }

    private static function encodeData(string $text): array
    {
        $bits = [0, 1, 0, 0];
        self::appendBits($bits, strlen($text), 8);

        foreach (str_split($text) as $character) {
            self::appendBits($bits, ord($character), 8);
        }

        $maxBits = self::DATA_CODEWORDS * 8;
        $terminator = min(4, $maxBits - count($bits));
        for ($i = 0; $i < $terminator; $i++) {
            $bits[] = 0;
        }

        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $data = [];
        foreach (array_chunk($bits, 8) as $chunk) {
            $value = 0;
            foreach ($chunk as $bit) {
                $value = ($value << 1) | $bit;
            }
            $data[] = $value;
        }

        for ($pad = 0; count($data) < self::DATA_CODEWORDS; $pad++) {
            $data[] = $pad % 2 === 0 ? 0xEC : 0x11;
        }

        return array_merge($data, self::reedSolomon($data, self::EC_CODEWORDS));
    }

    private static function appendBits(array &$bits, int $value, int $length): void
    {
        for ($i = $length - 1; $i >= 0; $i--) {
            $bits[] = ($value >> $i) & 1;
        }
    }

    private static function codewordsToBits(array $codewords): array
    {
        $bits = [];
        foreach ($codewords as $codeword) {
            self::appendBits($bits, $codeword, 8);
        }

        return $bits;
    }

    private static function reedSolomon(array $data, int $degree): array
    {
        $generator = [1];
        for ($i = 0; $i < $degree; $i++) {
            $next = array_fill(0, count($generator) + 1, 0);
            foreach ($generator as $j => $coefficient) {
                $next[$j] ^= self::gfMultiply($coefficient, 1);
                $next[$j + 1] ^= self::gfMultiply($coefficient, self::gfPow(2, $i));
            }
            $generator = $next;
        }

        $remainder = array_fill(0, $degree, 0);
        foreach ($data as $value) {
            $factor = $value ^ $remainder[0];
            array_shift($remainder);
            $remainder[] = 0;

            foreach ($generator as $i => $coefficient) {
                if ($i === 0) {
                    continue;
                }
                $remainder[$i - 1] ^= self::gfMultiply($coefficient, $factor);
            }
        }

        return $remainder;
    }

    private static function gfPow(int $base, int $exponent): int
    {
        $result = 1;
        for ($i = 0; $i < $exponent; $i++) {
            $result = self::gfMultiply($result, $base);
        }

        return $result;
    }

    private static function gfMultiply(int $x, int $y): int
    {
        $result = 0;
        while ($y > 0) {
            if (($y & 1) !== 0) {
                $result ^= $x;
            }

            $x <<= 1;
            if (($x & 0x100) !== 0) {
                $x ^= 0x11D;
            }

            $y >>= 1;
        }

        return $result & 0xFF;
    }

    private static function drawFunctionPatterns(array &$matrix, array &$reserved): void
    {
        self::drawFinder($matrix, $reserved, 0, 0);
        self::drawFinder($matrix, $reserved, self::SIZE - 7, 0);
        self::drawFinder($matrix, $reserved, 0, self::SIZE - 7);

        for ($i = 8; $i < self::SIZE - 8; $i++) {
            self::setFunction($matrix, $reserved, $i, 6, $i % 2 === 0);
            self::setFunction($matrix, $reserved, 6, $i, $i % 2 === 0);
        }

        self::drawAlignment($matrix, $reserved, 22, 22);
        self::setFunction($matrix, $reserved, 8, 4 * self::VERSION + 9, true);
        self::reserveFormatAreas($matrix, $reserved);
    }

    private static function drawFinder(array &$matrix, array &$reserved, int $left, int $top): void
    {
        for ($dy = -1; $dy <= 7; $dy++) {
            for ($dx = -1; $dx <= 7; $dx++) {
                $x = $left + $dx;
                $y = $top + $dy;
                if ($x < 0 || $x >= self::SIZE || $y < 0 || $y >= self::SIZE) {
                    continue;
                }

                $dark = $dx >= 0 && $dx <= 6 && $dy >= 0 && $dy <= 6
                    && ($dx === 0 || $dx === 6 || $dy === 0 || $dy === 6 || ($dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4));
                self::setFunction($matrix, $reserved, $x, $y, $dark);
            }
        }
    }

    private static function drawAlignment(array &$matrix, array &$reserved, int $centerX, int $centerY): void
    {
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $distance = max(abs($dx), abs($dy));
                self::setFunction($matrix, $reserved, $centerX + $dx, $centerY + $dy, $distance !== 1);
            }
        }
    }

    private static function reserveFormatAreas(array &$matrix, array &$reserved): void
    {
        for ($i = 0; $i <= 8; $i++) {
            if ($i !== 6) {
                self::setFunction($matrix, $reserved, 8, $i, false);
                self::setFunction($matrix, $reserved, $i, 8, false);
            }
        }

        for ($i = 0; $i < 8; $i++) {
            self::setFunction($matrix, $reserved, self::SIZE - 1 - $i, 8, false);
        }

        for ($i = 8; $i < 15; $i++) {
            self::setFunction($matrix, $reserved, 8, self::SIZE - 15 + $i, false);
        }
    }

    private static function drawDataBits(array &$matrix, array $reserved, array $bits): void
    {
        $index = 0;
        $upward = true;

        for ($right = self::SIZE - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right--;
            }

            for ($vertical = 0; $vertical < self::SIZE; $vertical++) {
                $y = $upward ? self::SIZE - 1 - $vertical : $vertical;

                for ($column = 0; $column < 2; $column++) {
                    $x = $right - $column;
                    if ($reserved[$y][$x]) {
                        continue;
                    }

                    $matrix[$y][$x] = $bits[$index] ?? 0;
                    $index++;
                }
            }

            $upward = ! $upward;
        }
    }

    private static function applyMask(array &$matrix, array $reserved): void
    {
        for ($y = 0; $y < self::SIZE; $y++) {
            for ($x = 0; $x < self::SIZE; $x++) {
                if (! $reserved[$y][$x] && (($x + $y) % 2 === 0)) {
                    $matrix[$y][$x] = ! $matrix[$y][$x];
                }
            }
        }
    }

    private static function drawFormatBits(array &$matrix, array &$reserved): void
    {
        $formatBits = self::formatBits();

        for ($i = 0; $i <= 5; $i++) {
            self::setFunction($matrix, $reserved, 8, $i, (($formatBits >> $i) & 1) === 1);
        }

        self::setFunction($matrix, $reserved, 8, 7, (($formatBits >> 6) & 1) === 1);
        self::setFunction($matrix, $reserved, 8, 8, (($formatBits >> 7) & 1) === 1);
        self::setFunction($matrix, $reserved, 7, 8, (($formatBits >> 8) & 1) === 1);

        for ($i = 9; $i < 15; $i++) {
            self::setFunction($matrix, $reserved, 14 - $i, 8, (($formatBits >> $i) & 1) === 1);
        }

        for ($i = 0; $i < 8; $i++) {
            self::setFunction($matrix, $reserved, self::SIZE - 1 - $i, 8, (($formatBits >> $i) & 1) === 1);
        }

        for ($i = 8; $i < 15; $i++) {
            self::setFunction($matrix, $reserved, 8, self::SIZE - 15 + $i, (($formatBits >> $i) & 1) === 1);
        }

        self::setFunction($matrix, $reserved, 8, self::SIZE - 8, true);
    }

    private static function formatBits(): int
    {
        $data = 0;
        $remainder = $data << 10;
        $generator = 0x537;

        for ($i = 14; $i >= 10; $i--) {
            if ((($remainder >> $i) & 1) !== 0) {
                $remainder ^= $generator << ($i - 10);
            }
        }

        return (($data << 10) | $remainder) ^ 0x5412;
    }

    private static function setFunction(array &$matrix, array &$reserved, int $x, int $y, bool $dark): void
    {
        if ($x < 0 || $x >= self::SIZE || $y < 0 || $y >= self::SIZE) {
            return;
        }

        $matrix[$y][$x] = $dark;
        $reserved[$y][$x] = true;
    }

    private static function toSvg(array $matrix, int $scale, int $margin): string
    {
        $size = self::SIZE + ($margin * 2);
        $dimension = $size * $scale;
        $paths = [];

        foreach ($matrix as $y => $row) {
            foreach ($row as $x => $dark) {
                if ($dark) {
                    $paths[] = 'M' . ($x + $margin) . ' ' . ($y + $margin) . 'h1v1h-1z';
                }
            }
        }

        return '<svg class="qr-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $size . ' ' . $size . '" width="' . $dimension . '" height="' . $dimension . '" role="img" aria-label="Attendance QR code" shape-rendering="crispEdges"><rect width="100%" height="100%" fill="#fff"/><path d="' . implode('', $paths) . '" fill="#111827"/></svg>';
    }
}
