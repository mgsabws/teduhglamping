<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\PosShift;
use App\Models\PosTransaction;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashBookTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Kas',
            'email' => 'admin-kas-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    private function kasir(): User
    {
        return User::create([
            'name' => 'Kasir Harian',
            'email' => 'kasir-harian-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);
    }

    private function onlineReservation(?string $provider, float $price): Reservation
    {
        $visitor = Visitor::create(['name' => 'Tamu Kas', 'whatsapp_number' => '0812'.random_int(1000000, 9999999)]);

        $reservation = Reservation::create([
            'order_code' => 'SIRES-KAS-'.uniqid(),
            'visitor_id' => $visitor->id,
            'check_in_date' => now()->addDay()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'total_price' => $price,
            'status' => 'paid',
        ]);

        Payment::create([
            'reservation_id' => $reservation->id,
            'method' => $provider === 'midtrans' ? 'gateway' : 'manual_transfer',
            'provider' => $provider,
            'status' => 'verified',
            'verified_at' => now(),
        ]);

        return $reservation;
    }

    public function test_daily_cash_book_aggregates_all_channels(): void
    {
        $this->actingAs($this->admin());
        $kasir = $this->kasir();
        $today = now('Asia/Jakarta')->toDateString();

        // POS hari ini: tunai 50rb + QRIS 30rb.
        PosTransaction::forceCreate(['user_id' => $kasir->id, 'total_amount' => 50000, 'payment_method' => 'cash', 'created_at' => now()]);
        PosTransaction::forceCreate(['user_id' => $kasir->id, 'total_amount' => 30000, 'payment_method' => 'qris', 'created_at' => now()]);

        // POS KEMARI (dikecualikan filter tanggal).
        PosTransaction::forceCreate(['user_id' => $kasir->id, 'total_amount' => 999000, 'payment_method' => 'cash', 'created_at' => now()->subDay()]);

        // Online terverifikasi hari ini: manual 100rb + midtrans 200rb.
        $this->onlineReservation(null, 100000);
        $this->onlineReservation('midtrans', 200000);

        // Shift ditutup hari ini dengan selisih -5rb.
        PosShift::create([
            'user_id' => $kasir->id,
            'opening_cash' => 100000,
            'opened_at' => now()->subHours(8),
            'closing_cash_actual' => 145000,
            'expected_cash' => 150000,
            'cash_sales' => 50000,
            'variance' => -5000,
            'closed_at' => now(),
        ]);

        $response = $this->get('/admin/kas-harian?date='.$today);

        $response->assertOk()
            ->assertSee('Buku Kas Harian')
            ->assertSee('Kasir Harian');

        $this->assertSame(80000.0, (float) $response->viewData('posTotal'));
        $this->assertSame(50000.0, $response->viewData('posByMethod')['POS Tunai']);
        $this->assertSame(300000.0, (float) $response->viewData('onlineTotal'));
        $this->assertSame(-5000.0, (float) $response->viewData('shiftVarianceTotal'));
        $this->assertSame(380000.0, (float) $response->viewData('grandTotal'));
        $this->assertCount(2, $response->viewData('onlineRows'));
        $this->assertCount(1, $response->viewData('shiftRows'));

        // Nominal kemarin tidak bocor.
        $response->assertDontSee('999.000');
    }

    public function test_empty_day_renders_invitations(): void
    {
        $this->actingAs($this->admin());

        $empty = now('Asia/Jakarta')->subDays(40)->toDateString();
        $response = $this->get('/admin/kas-harian?date='.$empty);

        $response->assertOk()
            ->assertSee('Tidak ada shift yang ditutup')
            ->assertSee('Tidak ada pembayaran online terverifikasi');
        $this->assertSame(0.0, (float) $response->viewData('grandTotal'));
    }

    public function test_export_csv_contains_channels_and_total(): void
    {
        $this->actingAs($this->admin());
        $kasir = $this->kasir();

        PosTransaction::forceCreate(['user_id' => $kasir->id, 'total_amount' => 50000, 'payment_method' => 'cash', 'created_at' => now()]);
        $this->onlineReservation(null, 100000);

        $today = now('Asia/Jakarta')->toDateString();
        $response = $this->get('/admin/kas-harian/export?date='.$today);

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

        $body = $response->streamedContent();
        $this->assertStringContainsString('Buku Kas Harian', $body);
        $this->assertStringContainsString('POS Tunai', $body);
        $this->assertStringContainsString('Online · ', $body);
        $this->assertStringContainsString('TOTAL HARI INI', $body);
        $this->assertStringContainsString('150000,00', $body);
    }

    public function test_kasir_cannot_access_cash_book(): void
    {
        $this->actingAs($this->kasir());

        $this->get('/admin/kas-harian')->assertRedirect();
        $this->get('/admin/kas-harian/export')->assertRedirect();
    }
}