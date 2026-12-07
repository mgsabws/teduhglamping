<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = User::ROLE_ADMIN, string $emailPrefix = '2fa'): User
    {
        return User::create([
            'name' => 'User '.$role,
            'email' => $emailPrefix.'-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => $role,
        ]);
    }

    private function wrongCodeFor(string $secret): string
    {
        $real = app(TotpService::class)->codeAt($secret);

        return str_pad((string) ((int) $real + 1), 6, '0', STR_PAD_LEFT);
    }

    public function test_login_without_two_factor_goes_straight_to_role_home(): void
    {
        $user = $this->makeUser(User::ROLE_KASIR, 'plain');

        $this->post('/login', ['email' => $user->email, 'password' => 'secret'])
            ->assertRedirect('/pos');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_two_factor_redirects_to_challenge_and_stays_guest(): void
    {
        $user = $this->makeUser();
        $this->enableTwoFactor($user);

        $response = $this->post('/login', ['email' => $user->email, 'password' => 'secret']);

        $response->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();
    }

    public function test_challenge_page_without_pending_session_redirects_to_login(): void
    {
        $this->get('/two-factor-challenge')->assertRedirect(route('login'));
    }

    public function test_challenge_with_wrong_code_is_rejected(): void
    {
        $user = $this->makeUser();
        $secret = $this->enableTwoFactor($user);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret']);

        $this->post('/two-factor-challenge', ['code' => $this->wrongCodeFor($secret)])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_challenge_with_valid_totp_code_authenticates_admin(): void
    {
        $user = $this->makeUser();
        $secret = $this->enableTwoFactor($user);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret'])
            ->assertRedirect(route('two-factor.challenge'));

        $this->post('/two-factor-challenge', ['code' => app(TotpService::class)->codeAt($secret)])
            ->assertRedirect('/admin')
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('activity_logs', ['event' => 'auth.login.success']);
    }

    public function test_recovery_code_works_once_and_is_consumed(): void
    {
        $user = $this->makeUser(User::ROLE_KASIR, 'rec');
        $this->actingAs($user);

        $this->get('/two-factor/setup')->assertOk();
        $secret = session('2fa.setup_secret');
        $this->assertNotNull($secret);

        $this->post('/two-factor/setup', ['code' => app(TotpService::class)->codeAt($secret)])
            ->assertRedirect(route('two-factor.setup'));

        $recoveryCodes = session('recoveryCodes');
        $this->assertIsArray($recoveryCodes);
        $this->assertCount(8, $recoveryCodes);

        // Login ulang dan pakai kode pemulihan — input huruf kecil dengan dash
        // harus tetap diterima (normalisasi di server).
        $this->post('/logout');

        $code = $recoveryCodes[0];

        $this->post('/login', ['email' => $user->email, 'password' => 'secret'])
            ->assertRedirect(route('two-factor.challenge'));

        $this->post('/two-factor-challenge', ['code' => strtolower($code)])
            ->assertRedirect('/pos')
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user->fresh());

        // Kode sudah terkonsumsi — pemakaian ulang ditolak.
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'secret']);
        $this->post('/two-factor-challenge', ['code' => $code])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
        $this->assertSame(7, count($user->fresh()->two_factor_recovery_codes ?? []));
    }

    public function test_admin_without_two_factor_is_redirected_to_setup(): void
    {
        $admin = $this->makeUser();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertRedirect(route('two-factor.setup'));
    }

    public function test_enabled_setup_page_offers_dashboard_button(): void
    {
        $admin = $this->makeUser();
        $this->enableTwoFactor($admin);
        $this->actingAs($admin);

        // Setelah 2FA aktif, halaman setup menampilkan tombol masuk dashboard
        // (role admin → /admin) beserta pengingat menyimpan kode pemulihan.
        $this->get('/two-factor/setup')
            ->assertOk()
            ->assertSee('Masuk ke Dashboard')
            ->assertSee('href="/admin"', false);
    }

    public function test_admin_with_two_factor_reaches_admin_panel(): void
    {
        $admin = $this->makeUser();
        $this->enableTwoFactor($admin);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk();
    }

    public function test_setup_page_shows_qr_and_secret_before_confirmation(): void
    {
        $user = $this->makeUser(User::ROLE_KASIR, 'setup');

        // URI otpauth tidak tampil sebagai teks — ter-encode di dalam QR PNG
        // (data URI) beserta kunci manual untuk input tanpa pemindai.
        $this->actingAs($user)
            ->get('/two-factor/setup')
            ->assertOk()
            ->assertSee('data:image/png;base64', false)
            ->assertSee('totp-secret', false)
            ->assertSee('Aktifkan Verifikasi 2 Langkah');
    }

    public function test_setup_stores_encrypted_secret_and_confirms_with_valid_code(): void
    {
        $user = $this->makeUser(User::ROLE_CHECKIN, 'enable');
        $this->actingAs($user);

        $this->get('/two-factor/setup')->assertOk();
        $secret = session('2fa.setup_secret');
        $this->assertNotNull($secret);

        $this->post('/two-factor/setup', ['code' => $this->wrongCodeFor($secret)])
            ->assertSessionHasErrors('code');
        $this->assertNull($user->fresh()->two_factor_confirmed_at);

        $this->post('/two-factor/setup', ['code' => app(TotpService::class)->codeAt($secret)])
            ->assertRedirect(route('two-factor.setup'));

        $fresh = $user->fresh();
        $this->assertTrue($fresh->hasTwoFactor());
        $this->assertSame($secret, $fresh->two_factor_secret);

        // Secret tersimpan TERENKRIPSI di database — baca raw lewat query
        // builder (Eloquent value()/_first() menerapkan cast & mendekripsi).
        $raw = DB::table('users')->where('id', $user->id)->value('two_factor_secret');
        $this->assertNotSame($secret, $raw);
        $this->assertNotEmpty($raw);
        $this->assertStringStartsWith('eyJ', $raw); // base64 JSON payload encrypter
    }

    public function test_disable_requires_password_and_restores_plain_login(): void
    {
        $user = $this->makeUser();
        $this->enableTwoFactor($user);
        $this->actingAs($user);

        $this->post('/two-factor/disable', ['password' => 'salah'])
            ->assertSessionHasErrors('password');
        $this->assertTrue($user->fresh()->hasTwoFactor());

        $this->post('/two-factor/disable', ['password' => 'secret'])
            ->assertRedirect(route('two-factor.setup'));

        $fresh = $user->fresh();
        $this->assertFalse($fresh->hasTwoFactor());
        $this->assertNull($fresh->two_factor_secret);
        $this->assertNull($fresh->two_factor_confirmed_at);

        // Login kembali tanpa tantangan.
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'secret'])
            ->assertRedirect('/admin');
    }

    public function test_two_factor_user_never_gets_remember_cookie(): void
    {
        $user = $this->makeUser();
        $this->enableTwoFactor($user);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('two-factor.challenge'));

        foreach ($response->headers->getCookies() ?? [] as $cookie) {
            $this->assertStringNotContainsString('remember', strtolower($cookie->getName()));
        }
    }

    public function test_expired_pending_session_redirects_to_login(): void
    {
        $user = $this->makeUser();
        $this->enableTwoFactor($user);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret']);

        $this->travel(6)->minutes();

        $this->get('/two-factor-challenge')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_recovery_codes_are_stored_as_bcrypt_hashes(): void
    {
        $user = $this->makeUser(User::ROLE_KASIR, 'hashrec');
        $this->actingAs($user);

        $this->get('/two-factor/setup');
        $secret = session('2fa.setup_secret');
        $this->post('/two-factor/setup', ['code' => app(TotpService::class)->codeAt($secret)]);

        $codes = $user->fresh()->two_factor_recovery_codes ?? [];
        $this->assertCount(8, $codes);

        foreach ($codes as $hash) {
            $this->assertStringStartsWith('$2y$', $hash);
        }
    }
}
