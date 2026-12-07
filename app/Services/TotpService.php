<?php

namespace App\Services;

use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use RuntimeException;

/**
 * TOTP (RFC 6238) tanpa dependensi eksternal — HMAC-SHA1, langkah 30 detik,
 * kode 6 digit. Secret dikodekan Base32 (RFC 4648, tanpa padding) agar kompatibel
 * dengan aplikasi authenticator umum (Google Authenticator, Aegis, FreeOTP, Authy).
 *
 * Verifikasi toleran drift ±1 langkah (clock skew ponsel vs server).
 */
class TotpService
{
    public const PERIOD_SECONDS = 30;

    public const DIGITS = 6;

    public const DRIFT_STEPS = 1;

    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /**
     * Rahasia acak 160-bit (20 byte), encoded Base32 — standar Google Authenticator.
     */
    public function generateSecret(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    /**
     * URI provisioning untuk QR code (otpauth://totp/...).
     */
    public function provisioningUri(string $issuer, string $accountName, string $secret): string
    {
        $label = rawurlencode($issuer.':'.$accountName);
        $issuerParam = rawurlencode($issuer);

        return sprintf(
            'otpauth://totp/%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d',
            $label,
            $secret,
            $issuerParam,
            self::DIGITS,
            self::PERIOD_SECONDS,
        );
    }

    /**
     * QR code sebagai data URI PNG (untuk <img src> inline tanpa file storage).
     */
    public function qrDataUrl(string $uri): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'scale' => 4,
            'outputBase64' => true,
            'eccLevel' => 'M',
        ]);

        return (new QRCode($options))->render($uri);
    }

    /**
     * Kode TOTP untuk timestamp Unix tertentu (deterministik — dipakai test vektor RFC).
     */
    public function codeAt(string $secret, ?int $timestamp = null): string
    {
        $timestamp ??= time();
        $counter = intdiv($timestamp, self::PERIOD_SECONDS);

        $digest = hash_hmac('sha1', pack('J', $counter), self::base32Decode($secret), true);

        $offset = ord($digest[19]) & 0x0F;
        $truncated = ((ord($digest[$offset]) & 0x7F) << 24)
            | ((ord($digest[$offset + 1]) & 0xFF) << 16)
            | ((ord($digest[$offset + 2]) & 0xFF) << 8)
            | (ord($digest[$offset + 3]) & 0xFF);

        return str_pad((string) ($truncated % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    /**
     * Validasi kode 6 digit dengan toleransi drift ±1 langkah waktu (clock skew).
     */
    public function isValidCode(string $secret, string $code, ?int $timestamp = null): bool
    {
        $timestamp ??= time();
        $code = trim($code);

        if (preg_match('/^\d{'.self::DIGITS.'}$/', $code) !== 1) {
            return false;
        }

        for ($drift = -self::DRIFT_STEPS; $drift <= self::DRIFT_STEPS; $drift++) {
            $expected = $this->codeAt($secret, $timestamp + ($drift * self::PERIOD_SECONDS));

            if (hash_equals($expected, $code)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Base32 encode (RFC 4648, tanpa padding).
     */
    public static function base32Encode(string $bytes): string
    {
        $result = '';
        $buffer = 0;
        $bits = 0;

        foreach (unpack('C*', $bytes) ?: [] as $byte) {
            $buffer = ($buffer << 8) | $byte;
            $bits += 8;

            while ($bits >= 5) {
                $bits -= 5;
                $result .= self::BASE32_ALPHABET[($buffer >> $bits) & 31];
            }
        }

        if ($bits > 0) {
            $result .= self::BASE32_ALPHABET[($buffer << (5 - $bits)) & 31];
        }

        return $result;
    }

    /**
     * Base32 decode (RFC 4648; padding '=' dan spasi diabaikan).
     *
     * @throws RuntimeException Bila karakter bukan Base32 valid
     */
    public static function base32Decode(string $base32): string
    {
        $base32 = strtoupper(rtrim(trim($base32), '='));
        $base32 = str_replace(' ', '', $base32);

        $result = '';
        $buffer = 0;
        $bits = 0;

        for ($i = 0, $len = strlen($base32); $i < $len; $i++) {
            $value = strpos(self::BASE32_ALPHABET, $base32[$i]);

            if ($value === false) {
                throw new RuntimeException('Base32 tidak valid pada karakter "'.substr($base32, $i, 1).'".');
            }

            $buffer = ($buffer << 5) | $value;
            $bits += 5;

            if ($bits >= 8) {
                $bits -= 8;
                $result .= chr(($buffer >> $bits) & 0xFF);
            }
        }

        return $result;
    }
}
