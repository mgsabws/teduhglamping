<?php

namespace Tests;

use App\Models\User;
use App\Services\TotpService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Carbon;

abstract class TestCase extends BaseTestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Aktifkan 2FA TOTP untuk user — helper test agar admin lolos middleware
     * enforcement (EnsureTwoFactorConfigured) saat mengakses panel admin web.
     * Mengembalikan secret TOTP untuk menghasilkan kode pada request berikutnya.
     */
    protected function enableTwoFactor(User $user): string
    {
        $secret = app(TotpService::class)->generateSecret();

        $user->two_factor_secret = $secret;
        $user->two_factor_confirmed_at = now();
        $user->save();

        return $secret;
    }
}
