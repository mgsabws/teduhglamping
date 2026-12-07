<?php

namespace Tests\Feature;

use App\Models\PosShift;
use App\Models\PosTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminShiftHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $prefix): User
    {
        return User::create([
            'name' => 'User '.ucfirst($prefix),
            'email' => $prefix.'-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => $role,
            'two_factor_secret' => $role === User::ROLE_ADMIN ? 'JBSWY3DPEHPK3PXP' : null,
            'two_factor_confirmed_at' => $role === User::ROLE_ADMIN ? now() : null,
        ]);
    }

    public function test_admin_sees_shift_history_with_variances(): void
    {
        $this->actingAs($this->user(User::ROLE_ADMIN, 'admin'));
        $kasir = $this->user(User::ROLE_KASIR, 'kasir');

        PosShift::create([
            'user_id' => $kasir->id,
            'opening_cash' => 200000,
            'opened_at' => now()->subDay(),
            'closing_cash_actual' => 340000,
            'expected_cash' => 350000,
            'cash_sales' => 150000,
            'variance' => -10000,
            'notes' => 'Serah terima shift sore',
            'closed_at' => now()->subDay()->addHours(8),
        ]);

        PosShift::create([
            'user_id' => $kasir->id,
            'opening_cash' => 100000,
            'opened_at' => now(),
        ]);

        $response = $this->get('/admin/shifts');

        $response->assertOk();
        $response->assertSee('Riwayat Shift Kas');
        $response->assertSee('User Kasir');
        $response->assertSee('Kurang Rp 10.000');
        $response->assertSee('Aktif');
        $response->assertSee('Serah terima shift sore');

        $summary = $response->viewData('summary');
        $this->assertSame(2, (int) $summary->total);
        $this->assertSame(1, (int) $summary->active);
        $this->assertSame(1, (int) $summary->mismatched);
        $this->assertSame(-10000.0, (float) $summary->variance_sum);
    }

    public function test_empty_history_renders_invitation(): void
    {
        $this->actingAs($this->user(User::ROLE_ADMIN, 'admin2'));

        $this->get('/admin/shifts')->assertOk()->assertSee('Belum ada shift tercatat');
    }

    public function test_kasir_cannot_access_shift_history(): void
    {
        $this->actingAs($this->user(User::ROLE_KASIR, 'kasir2'));

        $this->get('/admin/shifts')->assertRedirect();
    }

    public function test_filters_narrow_history_by_period_cashier_and_status(): void
    {
        $this->actingAs($this->user(User::ROLE_ADMIN, 'admin3'));
        $kasir = $this->user(User::ROLE_KASIR, 'kasirf');

        // Shift lama (di luar rentang filter).
        PosShift::create([
            'user_id' => $kasir->id,
            'opening_cash' => 50000,
            'opened_at' => now()->subDays(10),
            'closed_at' => now()->subDays(10)->addHours(8),
            'cash_sales' => 0, 'expected_cash' => 50000,
            'closing_cash_actual' => 50000, 'variance' => 0,
        ]);

        // Shift baru yang berselisih.
        PosShift::create([
            'user_id' => $kasir->id,
            'opening_cash' => 100000,
            'opened_at' => now()->subDay(),
            'closed_at' => now()->subDay()->addHours(8),
            'cash_sales' => 100000, 'expected_cash' => 200000,
            'closing_cash_actual' => 180000, 'variance' => -20000,
        ]);

        // Filter: hanya periode 2 hari terakhir + berselisih.
        $from = now()->subDays(2)->toDateString();
        $response = $this->get('/admin/shifts?from='.$from.'&status=mismatched');

        $response->assertOk();
        $shifts = $response->viewData('shifts');
        $this->assertCount(1, $shifts);
        $this->assertSame(-20000.0, (float) $shifts->first()->variance);
        $this->assertSame(1, (int) $response->viewData('summary')->total);
        $this->assertSame(1, (int) $response->viewData('summary')->mismatched);
        $this->assertSame(-20000.0, (float) $response->viewData('summary')->variance_sum);

        // Filter kasir lain → kosong.
        $other = $this->user(User::ROLE_KASIR, 'kasirg');
        $empty = $this->get('/admin/shifts?user_id='.$other->id);
        $this->assertCount(0, $empty->viewData('shifts'));
    }

    public function test_detail_lists_only_transactions_inside_shift_window(): void
    {
        $this->actingAs($this->user(User::ROLE_ADMIN, 'admin4'));
        $kasir = $this->user(User::ROLE_KASIR, 'kasird');

        $openedAt = now()->subDay()->setTime(8, 0);
        $closedAt = now()->subDay()->setTime(16, 0);

        $shift = PosShift::create([
            'user_id' => $kasir->id,
            'opening_cash' => 100000,
            'opened_at' => $openedAt,
            'closed_at' => $closedAt,
            'cash_sales' => 70000, 'expected_cash' => 170000,
            'closing_cash_actual' => 170000, 'variance' => 0,
        ]);

        // Transaksi DALAM shift (seharusnya tampil). created_at non-fillable
        // → forceCreate agar rentang audit presisi.
        PosTransaction::forceCreate([
            'user_id' => $kasir->id,
            'total_amount' => 70000,
            'payment_method' => 'cash',
            'created_at' => $openedAt->copy()->addHours(2),
        ]);

        // Transaksi SETELAH shift ditutup (shift berikutnya — harus dikecualikan).
        PosTransaction::forceCreate([
            'user_id' => $kasir->id,
            'total_amount' => 999000,
            'payment_method' => 'cash',
            'created_at' => $closedAt->copy()->addHours(2),
        ]);

        $response = $this->get('/admin/shifts/'.$shift->id);

        $response->assertOk()
            ->assertSee('Telusur Audit Shift')
            ->assertSee('Rp 70.000')
            ->assertSee('COCOK ✓');

        $transactions = $response->viewData('transactions');
        $this->assertCount(1, $transactions);
        $this->assertSame(70000.0, (float) $transactions->first()->total_amount);
        // Audit presisi: nominal shift berikutnya tidak bocor ke kalkulasi.
        $response->assertDontSee('999.000');
    }

    public function test_export_csv_respects_filters(): void
    {
        $this->actingAs($this->user(User::ROLE_ADMIN, 'admin5'));
        $kasir = $this->user(User::ROLE_KASIR, 'kasire');

        PosShift::create([
            'user_id' => $kasir->id,
            'opening_cash' => 100000,
            'opened_at' => now()->subDay(),
            'closed_at' => now()->subDay()->addHours(8),
            'cash_sales' => 50000, 'expected_cash' => 150000,
            'closing_cash_actual' => 140000, 'variance' => -10000,
            'notes' => '=x serah terima',
        ]);

        $response = $this->get('/admin/shifts/export?status=mismatched');

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

        $body = $response->streamedContent();
        $this->assertStringContainsString('Dibuka,Ditutup,Kasir,Status', $body);
        $this->assertStringContainsString('TUTUP', $body);
        $this->assertStringContainsString('-10000', $body);
        // Formula-injection sanitization untuk catatan.
        $this->assertStringContainsString("'=x serah terima", $body);
    }
}
