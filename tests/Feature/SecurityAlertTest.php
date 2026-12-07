<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\PosTransaction;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\User;
use App\Models\Visitor;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SecurityAlertTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.telegram.bot_token' => 'test-bot-token',
            'services.telegram.chat_id' => '12345',
        ]);
    }

    private function logAs(
        ?User $actor,
        string $event,
        array $properties = [],
        ?Model $subject = null,
        ?string $description = null,
    ): void {
        $request = Request::create('/test', 'GET');
        $request->setUserResolver(fn () => $actor);

        AuditLogger::log($event, $description, $subject, $properties, $request);
    }

    private function user(string $role): User
    {
        return User::create([
            'name' => 'User '.ucfirst($role),
            'email' => $role.'-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => $role,
        ]);
    }

    public function test_admin_login_triggers_alert_with_device_mode(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);
        $admin = $this->user(User::ROLE_ADMIN);

        $this->logAs($admin, 'auth.login.success', [
            'email' => $admin->email,
            'role' => 'admin',
            'two_factor' => true,
            'trusted_device' => true,
        ], $admin, 'Login berhasil: Admin (admin).');

        Http::assertSent(fn ($request) => str_contains($request['text'], 'LOGIN ADMIN')
            && str_contains($request['text'], 'perangkat terpercaya'));
    }

    public function test_non_admin_login_does_not_alert(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);
        $kasir = $this->user(User::ROLE_KASIR);

        $this->logAs($kasir, 'auth.login.success', ['email' => $kasir->email, 'role' => 'kasir'], $kasir, 'Login berhasil.');

        Http::assertNothingSent();
    }

    public function test_two_factor_disabled_alerts(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);
        $admin = $this->user(User::ROLE_ADMIN);

        $this->logAs($admin, 'auth.2fa.disabled', ['email' => $admin->email, 'role' => 'admin'], $admin, '2FA dinonaktifkan.');

        Http::assertSent(fn ($request) => str_contains($request['text'], '2FA DIMATIKAN')
            && str_contains($request['text'], $admin->email));
    }

    public function test_2fa_reset_and_password_reset_by_admin_alert(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);
        $admin = $this->user(User::ROLE_ADMIN);
        $target = $this->user(User::ROLE_KASIR);

        $this->logAs($admin, 'user.2fa_reset', ['email' => $target->email], $target, '2FA direset.');
        $this->logAs($admin, 'user.password_reset', ['email' => $target->email], $target, 'Password direset.');

        Http::assertSent(fn ($request) => str_contains($request['text'], 'RESET 2FA OLEH ADMIN'));
        Http::assertSent(fn ($request) => str_contains($request['text'], 'RESET PASSWORD OLEH ADMIN'));
    }

    public function test_large_pos_void_alerts_but_small_does_not(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);
        $admin = $this->user(User::ROLE_ADMIN);

        $small = PosTransaction::create(['user_id' => $admin->id, 'total_amount' => 50000, 'payment_method' => 'cash']);
        $this->logAs($admin, 'pos.transaction_voided', ['reason' => 'salah input'], $small, 'Void kecil.');

        Http::assertNothingSent();

        $large = PosTransaction::create(['user_id' => $admin->id, 'total_amount' => 750000, 'payment_method' => 'cash']);
        $this->logAs($admin, 'pos.transaction_voided', ['reason' => 'kecurigaan'], $large, 'Void besar.');

        Http::assertSent(fn ($request) => str_contains($request['text'], 'VOID TRANSAKSI NILAI BESAR')
            && str_contains($request['text'], 'POS-')
            && str_contains($request['text'], '750.000'));
    }

    public function test_large_payment_void_alerts_with_order_code(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);
        $admin = $this->user(User::ROLE_ADMIN);
        $visitor = Visitor::create(['name' => 'Tamu Void', 'whatsapp_number' => '081200000050']);

        $reservation = Reservation::create([
            'order_code' => 'SIRES-VOID1',
            'visitor_id' => $visitor->id,
            'check_in_date' => now()->addDay()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'total_price' => 1500000,
            'status' => 'cancelled',
        ]);

        $this->logAs($admin, 'payment.transaction_voided', ['reason' => 'bukti palsu'], $reservation, 'Void pembayaran.');

        Http::assertSent(fn ($request) => str_contains($request['text'], 'VOID TRANSAKSI NILAI BESAR')
            && str_contains($request['text'], 'SIRES-VOID1')
            && str_contains($request['text'], 'bukti palsu'));
    }

    public function test_void_alert_threshold_is_configurable(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);
        Setting::set('void_alert_threshold', '1000000');
        $admin = $this->user(User::ROLE_ADMIN);

        $transaction = PosTransaction::create(['user_id' => $admin->id, 'total_amount' => 500000, 'payment_method' => 'cash']);
        $this->logAs($admin, 'pos.transaction_voided', ['reason' => 'x'], $transaction, 'Void menengah.');

        Http::assertNothingSent();
    }

    public function test_brute_force_alert_fires_on_repeated_failures_from_same_ip(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);
        Setting::set('login_failure_alert_threshold', '3');

        $request = \Illuminate\Http\Request::create('/login', 'POST', [], [], [], ['REMOTE_ADDR' => '203.0.113.7']);

        // Di bawah ambang → senyap.
        for ($i = 0; $i < 2; $i++) {
            $this->logWithRequest('auth.login.failed', ['email' => 'penyerang@x.test'], $request);
        }
        Http::assertNothingSent();

        // Ambang tercapai → alert.
        $this->logWithRequest('auth.login.failed', ['email' => 'penyerang@x.test'], $request);
        Http::assertSent(fn ($r) => str_contains($r['text'], 'BRUTE-FORCE LOGIN')
            && str_contains($r['text'], '203.0.113.7'));

        // Anti-spam: burst kedua dalam 1 jam → tidak mengirim ulang.
        for ($i = 0; $i < 5; $i++) {
            $this->logWithRequest('auth.login.failed', ['email' => 'penyerang@x.test'], $request);
        }
        Http::assertSentCount(1);
    }

    public function test_brute_force_ignores_other_ips(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);
        Setting::set('login_failure_alert_threshold', '3');

        $requestA = \Illuminate\Http\Request::create('/login', 'POST', [], [], [], ['REMOTE_ADDR' => '198.51.100.1']);
        $requestB = \Illuminate\Http\Request::create('/login', 'POST', [], [], [], ['REMOTE_ADDR' => '198.51.100.2']);

        // IP A: 3 kegagalan (capai ambang 3) → alert HANYA untuk IP A.
        for ($i = 0; $i < 3; $i++) {
            $this->logWithRequest('auth.login.failed', [], $requestA);
        }
        // IP B: 2 kegagalan (di bawah ambang) → senyap.
        for ($i = 0; $i < 2; $i++) {
            $this->logWithRequest('auth.login.failed', [], $requestB);
        }

        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => str_contains($r['text'], '198.51.100.1'));
    }

    private function logWithRequest(string $event, array $properties, \Illuminate\Http\Request $request): void
    {
        \App\Services\AuditLogger::log($event, 'test', null, $properties, $request);
    }

    public function test_unconfigured_telegram_never_breaks_audit_flow(): void
    {
        config(['services.telegram.bot_token' => '', 'services.telegram.chat_id' => '']);
        Http::fake();

        $admin = $this->user(User::ROLE_ADMIN);
        $this->logAs($admin, 'auth.login.success', ['two_factor' => true], $admin, 'Login berhasil.');

        Http::assertNothingSent();
        $this->assertNotNull(ActivityLog::where('event', 'auth.login.success')->first());
    }
}
