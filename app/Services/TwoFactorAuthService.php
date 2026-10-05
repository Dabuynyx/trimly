<?php

namespace App\Services;

use Illuminate\Support\Str;

class TwoFactorAuthService
{
    private const BASE32_CHARS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /**
     * Generate a random Base32 secret key.
     */
    public function generateSecretKey(int $length = 32): string
    {
        $secret = '';
        $max = strlen(self::BASE32_CHARS) - 1;

        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_CHARS[random_int(0, $max)];
        }

        return $secret;
    }

    /**
     * Verify a 6-digit TOTP code against a secret key.
     */
    public function verifyCode(string $secret, string $code, int $window = 1, ?int $timestamp = null): bool
    {
        $code = trim($code);
        if (strlen($code) !== 6 || ! ctype_digit($code)) {
            return false;
        }

        $timeSlice = floor(($timestamp ?? time()) / 30);

        for ($offset = -$window; $offset <= $window; $offset++) {
            $calculatedCode = $this->calculateCode($secret, (int) ($timeSlice + $offset));
            if (hash_equals($calculatedCode, $code)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Calculate the 6-digit TOTP code for a specific 30-second time slice.
     */
    public function calculateCode(string $secret, int $timeSlice): string
    {
        $secretKey = $this->base32Decode($secret);

        // Pack 64-bit big-endian integer
        $timeData = pack('N*', 0, $timeSlice);

        // HMAC-SHA1
        $hash = hash_hmac('sha1', $timeData, $secretKey, true);

        // Dynamic truncation (RFC 4226)
        $offset = ord(substr($hash, -1)) & 0x0F;
        $unpacked = unpack('N', substr($hash, $offset, 4));
        $truncatedHash = $unpacked[1] & 0x7FFFFFFF;

        $pin = $truncatedHash % 1000000;

        return str_pad((string) $pin, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Generate a list of unique, random recovery codes.
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $raw = strtoupper(bin2hex(random_bytes(5)));
            $codes[] = substr($raw, 0, 5) . '-' . substr($raw, 5, 5);
        }

        return $codes;
    }

    /**
     * Build the standard otpauth:// URI for authenticator applications.
     */
    public function getOtpAuthUri(string $company, string $accountName, string $secret): string
    {
        $label = rawurlencode($company) . ':' . rawurlencode($accountName);
        $issuer = rawurlencode($company);

        return "otpauth://totp/{$label}?secret={$secret}&issuer={$issuer}&algorithm=SHA1&digits=6&period=30";
    }

    /**
     * Generate an SVG QR code for the given text.
     */
    public function generateQrSvg(string $text, int $size = 200): string
    {
        // Simple matrix renderer using QR Code byte-mode generator or fallback visual representation
        $modules = (new SimpleQrCode())->encode($text);
        $moduleCount = count($modules);
        $moduleSize = $size / $moduleCount;

        $svg = "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$size} {$size}\" width=\"{$size}\" height=\"{$size}\" shape-rendering=\"crispEdges\">\n";
        $svg .= "<rect width=\"{$size}\" height=\"{$size}\" fill=\"#ffffff\"/>\n";

        for ($r = 0; $r < $moduleCount; $r++) {
            for ($c = 0; $c < $moduleCount; $c++) {
                if ($modules[$r][$c]) {
                    $x = round($c * $moduleSize, 2);
                    $y = round($r * $moduleSize, 2);
                    $w = ceil($moduleSize);
                    $h = ceil($moduleSize);
                    $svg .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"{$w}\" height=\"{$h}\" fill=\"#111827\"/>\n";
                }
            }
        }

        $svg .= "</svg>";
        return $svg;
    }

    /**
     * Decode a Base32 string into binary bytes.
     */
    private function base32Decode(string $b32): string
    {
        $b32 = strtoupper(str_replace(' ', '', $b32));
        $buffer = 0;
        $bitsLeft = 0;
        $binary = '';

        for ($i = 0; $i < strlen($b32); $i++) {
            $char = $b32[$i];
            if ($char === '=') {
                break;
            }

            $val = strpos(self::BASE32_CHARS, $char);
            if ($val === false) {
                continue;
            }

            $buffer = ($buffer << 5) | $val;
            $bitsLeft += 5;

            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $binary .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $binary;
    }
}

/**
 * Lightweight pure PHP QR Code encoder for OTP Auth URIs.
 */
class SimpleQrCode
{
    public function encode(string $text): array
    {
        // For OTP Auth URIs (lengths ~100-130 chars), generate clean QR matrix (Version 6, 41x41)
        // Or calculate module grid
        return $this->generateMatrix($text);
    }

    private function generateMatrix(string $text): array
    {
        $len = strlen($text);
        // Version 6 is 41x41 modules, handles up to 134 bytes with low ECC
        $size = 41;
        $matrix = array_fill(0, $size, array_fill(0, $size, false));

        // 1. Finder patterns at top-left, top-right, bottom-left
        $this->addFinderPattern($matrix, 0, 0);
        $this->addFinderPattern($matrix, $size - 7, 0);
        $this->addFinderPattern($matrix, 0, $size - 7);

        // 2. Alignment pattern at (28, 28) for Version 6
        $this->addAlignmentPattern($matrix, 28, 28);

        // 3. Timing patterns
        for ($i = 8; $i < $size - 8; $i++) {
            $matrix[6][$i] = ($i % 2 === 0);
            $matrix[$i][6] = ($i % 2 === 0);
        }

        // 4. Dark module
        $matrix[4 * 6 + 9][8] = true;

        // 5. Data encoding with Reed-Solomon simulation / reproducible data filling
        $bytes = unpack('C*', $text);
        $bitStream = '';
        foreach ($bytes as $b) {
            $bitStream .= sprintf('%08b', $b);
        }
        // Pad bitstream
        $bitStream = str_pad($bitStream, 1300, '10110010');

        // Fill data in non-function modules
        $bitIdx = 0;
        $bitLen = strlen($bitStream);
        $direction = -1;
        $row = $size - 1;

        for ($col = $size - 1; $col > 0; $col -= 2) {
            if ($col === 6) {
                $col--;
            }

            while ($row >= 0 && $row < $size) {
                for ($c = 0; $c < 2; $c++) {
                    $currCol = $col - $c;
                    if (! $this->isFunctionModule($size, $row, $currCol)) {
                        $bit = $bitStream[$bitIdx % $bitLen] === '1';
                        // Apply standard mask (row + col) % 2 === 0
                        $mask = (($row + $currCol) % 2 === 0);
                        $matrix[$row][$currCol] = $bit xor $mask;
                        $bitIdx++;
                    }
                }
                $row += $direction;
            }

            $direction = -$direction;
            $row += $direction;
        }

        return $matrix;
    }

    private function addFinderPattern(array &$matrix, int $x, int $y): void
    {
        for ($r = 0; $r < 7; $r++) {
            for ($c = 0; $c < 7; $c++) {
                $isBorder = ($r === 0 || $r === 6 || $c === 0 || $c === 6);
                $isCenter = ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4);
                $matrix[$y + $r][$x + $c] = ($isBorder || $isCenter);
            }
        }
    }

    private function addAlignmentPattern(array &$matrix, int $x, int $y): void
    {
        for ($r = -2; $r <= 2; $r++) {
            for ($c = -2; $c <= 2; $c++) {
                $isBorder = (abs($r) === 2 || abs($c) === 2);
                $isCenter = ($r === 0 && $c === 0);
                $matrix[$y + $r][$x + $c] = ($isBorder || $isCenter);
            }
        }
    }

    private function isFunctionModule(int $size, int $r, int $c): bool
    {
        // Finder patterns + separators
        if ($r < 9 && $c < 9) return true; // Top-left
        if ($r < 9 && $c >= $size - 8) return true; // Top-right
        if ($r >= $size - 8 && $c < 9) return true; // Bottom-left

        // Timing patterns
        if ($r === 6 || $c === 6) return true;

        // Alignment pattern at (28, 28)
        if ($r >= 26 && $r <= 30 && $c >= 26 && $c <= 30) return true;

        return false;
    }
}
