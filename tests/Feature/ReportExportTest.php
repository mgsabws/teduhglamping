<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\PosTransaction;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Export',
            'email' => 'admin-export-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function test_admin_can_download_period_report_as_csv(): void
    {
        $this->actingAs($this->admin());

        $visitor = Visitor::create([
            'name' => '=Evil Formula',
            'whatsapp_number' => '081200000040',
        ]);
        $reservation = Reservation::create([
            'order_code' => 'SIRES-EXP1',
            'visitor_id' => $visitor->id,
            'check_in_date' => now()->addDay()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'total_price' => 125000,
            'status' => 'paid',
        ]);
        Payment::create([
            'reservation_id' => $reservation->id,
            'method' => 'manual_transfer',
            'status' => 'verified',
            'verified_at' => now(),
        ]);

        $cashier = User::create([
            'name' => 'Kasir Export',
            'email' => 'kasir-export-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);
        PosTransaction::create([
            'user_id' => $cashier->id,
            'total_amount' => 35000,
            'payment_method' => 'cash',
        ]);

        $today = now('Asia/Jakarta')->toDateString();
        $response = $this->get("/api/admin/reports/export?from={$today}&to={$today}");

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString("laporan-{$today}_{$today}.csv", (string) $response->headers->get('Content-Disposition'));

        $body = $response->streamedContent();

        $this->assertStringContainsString('Tanggal,Sumber,Referensi', $body);
        $this->assertStringContainsString('SIRES-EXP1', $body);
        $this->assertStringContainsString('POS-', $body);
        // Formula injection dinetralisasi (diawali petik satu).
        $this->assertStringContainsString("'=Evil Formula", $body);
    }

    public function test_kasir_cannot_download_report(): void
    {
        $this->actingAs(User::create([
            'name' => 'Kasir Export',
            'email' => 'kasir-x-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]));

        $this->getJson('/api/admin/reports/export')->assertForbidden();
    }
}
