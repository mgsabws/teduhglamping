<?php

namespace Tests\Unit\Services;

use App\Services\TotpService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class TotpServiceTest extends TestCase
{
    private TotpService $totp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->totp = new TotpService;
    }

    /**
     * Vektor uji resmi RFC 6238 (Lampiran B, tabel 1 — mode SHA1): key ASCII
     * "12345678901234567890", nilai 8 digit dipotong ke 6 digit terakhir.
     * Membuktikan implementasi HMAC-SHA1/dynamic-truncation benar dan
     * kompatibel dengan aplikasi authenticator mana pun.
     */
    public function test_it_matches_rfc_6238_test_vectors(): void
    {
        $secret = TotpService::base32Encode('12345678901234567890');

        $this->assertSame('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', $secret);

        // TOTP 8 digit resmi → 6 digit (6 digit terakhir):
        // 94287082→287082, 07081804→081804, 14050471→050471,
        // 89005924→005924, 69279037→279037
        $vectors = [
            59 => '287082',
            1111111109 => '081804',
            1111111111 => '050471',
            1234567890 => '005924',
            2000000000 => '279037',
        ];

        foreach ($vectors as $timestamp => $expected) {
            $this->assertSame($expected, $this->totp->codeAt($secret, $timestamp), "Kode untuk T={$timestamp}");
        }
    }

    public function test_generated_secret_is_32_char_base32(): void
    {
        $secret = $this->totp->generateSecret();

        $this->assertSame(32, strlen($secret));
        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', $secret);
    }

    public function test_base32_roundtrip(): void
    {
        foreach ([random_bytes(20), random_bytes(10), 'abc'] as $original) {
            $this->assertSame($original, TotpService::base32Decode(TotpService::base32Encode($original)));
        }
    }

    public function test_base32_decode_rejects_invalid_characters(): void
    {
        $this->expectException(RuntimeException::class);

        TotpService::base32Decode('INVALID!');
    }

    public function test_it_accepts_current_code_and_neighboring_drift_steps(): void
    {
        $secret = $this->totp->generateSecret();
        $now = 1_800_000_000;

        $this->assertTrue($this->totp->isValidCode($secret, $this->totp->codeAt($secret, $now), $now));
        $this->assertTrue($this->totp->isValidCode($secret, $this->totp->codeAt($secret, $now - 30), $now));
        $this->assertTrue($this->totp->isValidCode($secret, $this->totp->codeAt($secret, $now + 30), $now));

        // Di luar toleransi drift (±1 langkah) → ditolak.
        $this->assertFalse($this->totp->isValidCode($secret, $this->totp->codeAt($secret, $now - 60), $now));
        $this->assertFalse($this->totp->isValidCode($secret, $this->totp->codeAt($secret, $now + 60), $now));
    }

    public function test_it_rejects_malformed_codes(): void
    {
        $secret = $this->totp->generateSecret();

        foreach (['', '12345', '1234567', 'abcdef', '12 34 56'] as $malformed) {
            $this->assertFalse($this->totp->isValidCode($secret, $malformed), "Kode: '{$malformed}'");
        }
    }

    public function test_provisioning_uri_format(): void
    {
        $uri = $this->totp->provisioningUri('SIRESTEDUH', 'admin@simateduh.com', 'SECRET32CHARSAAAAAAAAAAAAAAAA');

        $this->assertStringStartsWith('otpauth://totp/SIRESTEDUH%3Aadmin%40simateduh.com?', $uri);
        $this->assertStringContainsString('secret=SECRET32CHARSAAAAAAAAAAAAAAAA', $uri);
        $this->assertStringContainsString('algorithm=SHA1', $uri);
        $this->assertStringContainsString('digits=6', $uri);
        $this->assertStringContainsString('period=30', $uri);
    }
}
