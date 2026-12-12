<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\PosTransaction;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportReconciliationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Laporan',
            'email' => 'admin-recon-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function reservation(string $status, float $price): Reservation
    {
        $visitor = Visitor::create([
            'name' => 'Tamu Recon',
            // Nomor unik per visitor — kolom whatsapp kini UNIQUE di level DB.
            'whatsapp_number' => '0812'.random_int(1000000, 9999999),
        ]);

        return Reservation::create([
            'order_code' => 'SIRES-RC-'.uniqid(),
            'visitor_id' => $visitor->id,
            'check_in_date' => now()->addDay()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'total_price' => $price,
            'status' => $status,
        ]);
    }

    public function test_checked_out_reservations_remain_in_revenue_report(): void
    {
        $this->actingAs($this->admin());
        $this->reservation('checked_out', 175000);

        $today = now('Asia/Jakarta')->toDateString();
        $response = $this->getJson("/api/admin/reports?from={$today}&to={$today}");

        $response->assertOk();
        $this->assertSame(175000.0, (float) $response->json('summary.online_revenue'));
        $this->assertSame(175000.0, (float) $response->json('summary.total_revenue'));
        $this->assertSame(1, $response->json('summary.online_transactions'));
    }

    public function test_reconciliation_breaks_down_channels_with_estimated_mdr(): void
    {
        $this->actingAs($this->admin());

        $midtransReservation = $this->reservation('paid', 200000);
        Payment::create([
            'reservation_id' => $midtransReservation->id,
            'method' => 'gateway',
            'provider' => 'midtrans',
            'status' => 'verified',
            'verified_at' => now(),
        ]);

        $manualReservation = $this->reservation('confirmed', 150000);
        Payment::create([
            'reservation_id' => $manualReservation->id,
            'method' => 'manual_transfer',
            'provider' => null,
            'status' => 'verified',
            'verified_at' => now(),
        ]);

        $this->reservation('pending', 999000)->loadMissing('payment');

        $cashier = User::create([
            'name' => 'Kasir Recon',
            'email' => 'kasir-recon-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);
        foreach ([['cash', 60000], ['qris', 40000]] as [$method, $amount]) {
            PosTransaction::create([
                'user_id' => $cashier->id,
                'total_amount' => $amount,
                'payment_method' => $method,
            ]);
        }

        $today = now('Asia/Jakarta')->toDateString();
        $response = $this->getJson("/api/admin/reports?from={$today}&to={$today}");

        $response->assertOk();
        $recon = $response->json('reconciliation');

        $this->assertSame(1, $recon['online']['midtrans']['transactions']);
        $this->assertSame(200000.0, (float) $recon['online']['midtrans']['total_amount']);
        $this->assertSame(0.7, (float) $recon['online']['midtrans']['estimated_fee_rate']);
        $this->assertSame(1400.0, (float) $recon['online']['midtrans']['estimated_fee']);
        $this->assertSame(198600.0, (float) $recon['online']['midtrans']['estimated_net']);

        $this->assertSame(150000.0, (float) $recon['online']['manual']['total_amount']);

        $this->assertSame(100000.0, (float) $recon['pos']['total_amount']);
        $this->assertSame(2, $recon['pos']['transactions']);

        $this->assertSame(450000.0, (float) $recon['grand_total']);
    }

    public function test_mdr_rate_is_configurable(): void
    {
        $this->actingAs($this->admin());
        Setting::set('midtrans_mdr_rate', '2');

        $reservation = $this->reservation('paid', 100000);
        Payment::create([
            'reservation_id' => $reservation->id,
            'method' => 'gateway',
            'provider' => 'midtrans',
            'status' => 'verified',
            'verified_at' => now(),
        ]);

        $today = now('Asia/Jakarta')->toDateString();
        $response = $this->getJson("/api/admin/reports?from={$today}&to={$today}");

        $this->assertSame(2000.0, (float) $response->json('reconciliation.online.midtrans.estimated_fee'));
    }
}
