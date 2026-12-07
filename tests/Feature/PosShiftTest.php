<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\PosShift;
use App\Models\PosTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosShiftTest extends TestCase
{
    use RefreshDatabase;

    private function kasir(): User
    {
        return User::create([
            'name' => 'Kasir Shift',
            'email' => 'kasir-shift-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);
    }

    public function test_kasir_can_open_shift_and_second_open_is_rejected(): void
    {
        $this->actingAs($this->kasir());

        $this->postJson('/api/pos/shifts/open', ['opening_cash' => 100000])
            ->assertStatus(201)
            ->assertJsonPath('shift.opening_cash', 100000)
            ->assertJsonPath('shift.expected_cash', 100000);

        $this->postJson('/api/pos/shifts/open', ['opening_cash' => 50000])
            ->assertStatus(422);

        $this->assertSame(1, PosShift::query()->active()->count());
        $this->assertNotNull(ActivityLog::where('event', 'pos.shift.opened')->first());
    }

    public function test_close_shift_computes_expected_from_cash_sales_and_variance(): void
    {
        $kasir = $this->kasir();
        $this->actingAs($kasir);

        $this->postJson('/api/pos/shifts/open', ['opening_cash' => 200000])->assertStatus(201);

        // Penjualan tunai 150rb (masuk laci) + QRIS 75rb (tidak masuk laci).
        PosTransaction::create(['user_id' => $kasir->id, 'total_amount' => 150000, 'payment_method' => 'cash']);
        PosTransaction::create(['user_id' => $kasir->id, 'total_amount' => 75000, 'payment_method' => 'qris']);

        $current = $this->getJson('/api/pos/shifts/current')->assertOk();
        $this->assertSame(150000.0, (float) $current->json('shift.cash_sales'));
        $this->assertSame(350000.0, (float) $current->json('shift.expected_cash'));

        // Hitung fisik 340rb → kurang 10rb.
        $this->postJson('/api/pos/shifts/close', ['closing_cash_actual' => 340000, 'notes' => 'Serah terima shift'])
            ->assertOk()
            ->assertJsonPath('shift.variance', -10000)
            ->assertJsonPath('shift.expected_cash', 350000);

        $shift = PosShift::query()->first();
        $this->assertNotNull($shift->closed_at);
        $this->assertSame(0, PosShift::query()->active()->count());
        // Penjualan tunai disimpan saat tutup (dipakai riwayat tanpa hitung ulang).
        $this->assertSame(150000.0, (float) $shift->cash_sales);
        // Breakdown non-tunai ikut disimpan (QRIS 75rb, transfer nihil).
        $this->assertSame(75000.0, (float) $shift->qris_sales);
        $this->assertSame(0.0, (float) $shift->transfer_sales);

        $log = ActivityLog::where('event', 'pos.shift.closed')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame(-10000.0, (float) $log->properties['variance']);
    }

    public function test_close_without_open_shift_is_rejected(): void
    {
        $this->actingAs($this->kasir());

        $this->postJson('/api/pos/shifts/close', ['closing_cash_actual' => 0])
            ->assertStatus(422);
    }

    public function test_shift_is_per_kasir(): void
    {
        $first = $this->kasir();
        $second = $this->kasir();

        $this->actingAs($first);
        $this->postJson('/api/pos/shifts/open', ['opening_cash' => 100000])->assertStatus(201);

        $this->actingAs($second);
        $this->getJson('/api/pos/shifts/current')->assertOk()->assertJsonPath('shift', null);
        $this->postJson('/api/pos/shifts/open', ['opening_cash' => 100000])->assertStatus(201);

        $this->assertSame(2, PosShift::query()->active()->count());
    }

    public function test_shift_can_be_reopened_after_closing(): void
    {
        $kasir = $this->kasir();
        $this->actingAs($kasir);

        // Buka → tutup → buka lagi (shift baru, modal baru).
        $this->postJson('/api/pos/shifts/open', ['opening_cash' => 100000])->assertStatus(201);
        $this->postJson('/api/pos/shifts/close', ['closing_cash_actual' => 100000])->assertOk();
        $this->postJson('/api/pos/shifts/open', ['opening_cash' => 150000])
            ->assertStatus(201)
            ->assertJsonPath('shift.opening_cash', 150000);

        $this->assertSame(1, PosShift::query()->active()->count());
        $this->assertSame(2, PosShift::query()->count());
    }

    public function test_non_cash_sales_do_not_affect_expected_cash(): void
    {
        $kasir = $this->kasir();
        $this->actingAs($kasir);

        $this->postJson('/api/pos/shifts/open', ['opening_cash' => 50000])->assertStatus(201);
        PosTransaction::create(['user_id' => $kasir->id, 'total_amount' => 200000, 'payment_method' => 'transfer']);

        $this->postJson('/api/pos/shifts/close', ['closing_cash_actual' => 50000])
            ->assertOk()
            ->assertJsonPath('shift.variance', 0);
    }
}
