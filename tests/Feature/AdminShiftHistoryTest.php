<?php

namespace Tests\Feature;

use App\Models\PosShift;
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
}