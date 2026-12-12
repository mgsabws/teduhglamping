<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Reservation;
use App\Models\Ticket;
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

    // ── Tiket walk-in gerbang: jumlah agregat tanpa data pribadi ─────

    private function sellWalkinTickets(int $qty): Product
    {
        $product = Product::create([
            'name' => 'Tiket Walk-in '.uniqid(),
            'category' => 'tiket_masuk',
            'price' => 5000,
            'type' => 'addon',
            'stock' => 50,
        ]);

        $checkin = User::create([
            'name' => 'Petugas Walk-in',
            'email' => 'walkin-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_CHECKIN,
        ]);

        $this->actingAs($checkin)
            ->postJson('/api/pos/checkout', [
                'payment_method' => 'cash',
                'items' => [['product_id' => $product->id, 'quantity' => $qty]],
            ])
            ->assertStatus(201);

        return $product;
    }

    public function test_walkin_gate_tickets_counted_in_visitor_totals_without_personal_data(): void
    {
        $this->sellWalkinTickets(3);

        // Tiket walk-in otomatis ter-scan (check-in gerbang) & TANPA record
        // visitor — data tamu hanya JUMLAH agregat (permintaan owner).
        $this->assertSame(3, Ticket::query()->whereNull('reservation_id')->where('is_used', true)->count());
        $this->assertSame(0, Visitor::query()->count());

        $this->actingAs($this->admin());
        $response = $this->get('/admin/visitors');

        $response->assertOk()->assertSee('Tiket Walk-in');
        $totals = $response->viewData('totals');
        $this->assertSame(3, (int) $totals->walkin_ticket_count);
        $this->assertSame(3, (int) $totals->walkin_ticket_today);
        $this->assertSame(0, (int) $totals->visitor_count);
    }

    public function test_dashboard_analytics_includes_checked_out_reservation_revenue(): void
    {
        $visitor = Visitor::create(['name' => 'Tamu Checked Out', 'whatsapp_number' => '081200009999']);
        Reservation::create([
            'order_code' => 'SIRES-CHECKED-OUT',
            'visitor_id' => $visitor->id,
            'check_in_date' => now()->subDay()->toDateString(),
            'check_out_date' => now()->toDateString(),
            'total_price' => 25000,
            'status' => 'checked_out',
        ]);

        $res = $this->actingAs($this->admin())->getJson('/api/admin/dashboard-analytics?days=7');

        $res->assertOk();
        $this->assertTrue((float) array_sum($res->json('online_revenue')) === 25000.0);
        $this->assertTrue((float) $res->json('totals.online_revenue') === 25000.0);
        $this->assertSame(1, array_sum($res->json('sales')));
    }

    public function test_dashboard_analytics_counts_walkin_tickets_as_visitors(): void
    {
        $this->sellWalkinTickets(2);

        $res = $this->actingAs($this->admin())->getJson('/api/admin/dashboard-analytics?days=7');

        // Totals visitors = gabungan online + walk-in; walk-in punya seri
        // sendiri (grafik dashboard membedakan keduanya).
        $res->assertOk()
            ->assertJsonPath('totals.visitors', 2)
            ->assertJsonPath('totals.walkin', 2);
        $this->assertSame(0, array_sum($res->json('visitors')));
        $this->assertSame(2, array_sum($res->json('walkin')));
    }
}
