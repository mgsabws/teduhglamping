<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminVisitorPageTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Tamu',
            'email' => 'admin-tamu-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    private function kasir(): User
    {
        return User::create([
            'name' => 'Kasir Tamu',
            'email' => 'kasir-tamu-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);
    }

    public function test_admin_can_view_visitor_page_with_aggregates(): void
    {
        $this->actingAs($this->admin());

        $repeat = Visitor::create(['name' => 'Budi Langganan', 'whatsapp_number' => '081200000001']);
        $once = Visitor::create(['name' => 'Ani Sekali', 'whatsapp_number' => '081200000002']);
        $noBooking = Visitor::create(['name' => 'Cepat Absen', 'whatsapp_number' => '081200000003']);

        foreach (['paid' => 100000, 'confirmed' => 150000, 'cancelled' => 999000] as $status => $price) {
            Reservation::create([
                'order_code' => 'SIRES-VT-'.uniqid(),
                'visitor_id' => $repeat->id,
                'check_in_date' => '2026-12-01',
                'check_out_date' => '2026-12-02',
                'total_price' => $price,
                'status' => $status,
            ]);
        }
        Reservation::create([
            'order_code' => 'SIRES-VT2-'.uniqid(),
            'visitor_id' => $once->id,
            'check_in_date' => '2026-11-01',
            'check_out_date' => '2026-11-02',
            'total_price' => 50000,
            'status' => 'paid',
        ]);

        $response = $this->get('/admin/visitors');

        $response->assertOk();
        $response->assertSee('Budi Langganan');
        $response->assertSee('Ani Sekali');
        $response->assertSee('Cepat Absen');
        $response->assertSee('Langganan');

        // Pengeluaran Budi = paid 100rb + confirmed 150rb (cancelled 999rb diabaikan).
        $stats = $response->viewData('statsByVisitor');
        $this->assertSame(3, (int) $stats->get($repeat->id)->bookings);
        $this->assertSame(250000.0, (float) $stats->get($repeat->id)->spending);
        $this->assertNull($stats->get($noBooking->id)?->bookings ?? null);

        $totals = $response->viewData('totals');
        $this->assertSame(3, (int) $totals->visitor_count);
        $this->assertSame(300000.0, (float) $totals->spending);
        $this->assertSame(1, $response->viewData('repeatVisitorCount'));
    }

    public function test_kasir_cannot_access_visitor_page(): void
    {
        $this->actingAs($this->kasir());

        $this->get('/admin/visitors')->assertRedirect();
    }
}