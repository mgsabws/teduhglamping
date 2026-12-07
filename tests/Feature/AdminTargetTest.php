<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\PosTransaction;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTargetTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Target',
            'email' => 'admin-target-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public function test_admin_can_set_and_update_monthly_target(): void
    {
        $this->actingAs($this->admin());

        $this->putJson('/admin/target', ['target' => 10000000])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('target', 10000000);

        $this->assertSame('10000000', Setting::get('monthly_revenue_target'));
        $this->assertNotNull(ActivityLog::where('event', 'setting.target_updated')->first());

        $this->putJson('/admin/target', ['target' => 15000000])->assertOk();
        $this->assertSame('15000000', Setting::get('monthly_revenue_target'));
    }

    public function test_empty_target_clears_it(): void
    {
        $this->actingAs($this->admin());
        Setting::set('monthly_revenue_target', '10000000');

        $this->putJson('/admin/target', ['target' => null])
            ->assertOk()
            ->assertJsonPath('target', 0);

        $this->assertSame('0', Setting::get('monthly_revenue_target'));
        $this->assertSame(0.0, Setting::monthlyRevenueTarget());
    }

    public function test_invalid_target_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $this->putJson('/admin/target', ['target' => 'abc'])->assertStatus(422);
        $this->putJson('/admin/target', ['target' => -5])->assertStatus(422);
    }

    public function test_dashboard_computes_monthly_revenue_and_progress(): void
    {
        $this->actingAs($this->admin());
        Setting::set('monthly_revenue_target', '10000000');

        $visitor = Visitor::create(['name' => 'Tamu Target', 'whatsapp_number' => '0812'.random_int(1000000, 9999999)]);
        $reservation = Reservation::create([
            'order_code' => 'SIRES-TARGET',
            'visitor_id' => $visitor->id,
            'check_in_date' => now()->addDay()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'total_price' => 5000000,
            'status' => 'paid',
        ]);
        Payment::create([
            'reservation_id' => $reservation->id,
            'method' => 'manual_transfer',
            'status' => 'verified',
            'verified_at' => now(),
        ]);

        $cashier = User::create([
            'name' => 'Kasir Target',
            'email' => 'kasir-target-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);
        PosTransaction::create(['user_id' => $cashier->id, 'total_amount' => 3000000, 'payment_method' => 'cash']);

        $response = $this->get('/admin');

        $response->assertOk();
        $this->assertSame(8000000.0, (float) $response->viewData('monthlyRevenue'));
        $this->assertSame(10000000.0, (float) $response->viewData('monthlyTarget'));
        $this->assertSame(80, $response->viewData('targetProgress'));
    }

    public function test_kasir_cannot_change_target(): void
    {
        $this->actingAs(User::create([
            'name' => 'Kasir Target',
            'email' => 'kasir-x-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]));

        $this->putJson('/admin/target', ['target' => 1000000])->assertForbidden();
    }
}
