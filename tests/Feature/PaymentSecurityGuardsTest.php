<?php

namespace Tests\Feature;

use App\Jobs\SendETicketJob;
use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Unit;
use App\Models\User;
use App\Models\Visitor;
use App\Services\MidtransService;
use App\Services\ReservationCancellationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/**
 * Guard keamanan pada alur pembayaran & reservasi:
 * - reservasi cancelled tidak boleh diverifikasi/dibangkitkan (PaymentService whitelist)
 * - pembayaran terlambat Midtrans tidak dibangkitkan saat slot penuh (anti double booking)
 * - transaksi Snap ditolak untuk reservasi non-pembayaran
 * - callback Telegram hanya dari chat admin resmi
 * - upload bukti menolak SVG (anti XSS) & transaksi gateway aktif (anti penghapusan data)
 * - PII tamu (NIK/WA/email) tidak bocor ke activity log
 */
class PaymentSecurityGuardsTest extends TestCase
{
    use RefreshDatabase;

    private function makeUnit(string $name, int $stock = 2, string $type = 'glamping'): Unit
    {
        return Unit::create([
            'name' => $name,
            'type' => $type,
            'price' => 300000,
            'capacity' => 2,
            'stock' => $stock,
        ]);
    }

    private function makeVisitor(string $whatsapp): Visitor
    {
        return Visitor::create([
            'name' => 'Tamu Guard',
            'whatsapp_number' => $whatsapp,
        ]);
    }

    public function test_admin_cannot_verify_cancelled_reservation(): void
    {
        $admin = User::create([
            'name' => 'Admin Guard',
            'email' => 'guard-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => 'admin',
        ]);
        $this->enableTwoFactor($admin); // enforcement: verify lewat panel admin web

        $reservation = Reservation::create([
            'order_code' => 'SIRES-GUARD1',
            'visitor_id' => $this->makeVisitor('081200000001')->id,
            'unit_id' => $this->makeUnit('Tenda Guard')->id,
            'check_in_date' => '2027-05-01',
            'check_out_date' => '2027-05-02',
            'total_price' => 300000,
            'status' => 'cancelled',
        ]);

        $payment = Payment::create([
            'reservation_id' => $reservation->id,
            'method' => 'manual_transfer',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.reservations.verify', $reservation))
            ->assertRedirect()
            ->assertSessionHas('info');

        $this->assertSame('cancelled', $reservation->fresh()->status);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertDatabaseMissing('tickets', ['reservation_id' => $reservation->id]);
    }

    public function test_late_midtrans_settlement_is_not_revived_when_slot_is_full(): void
    {
        Bus::fake(SendETicketJob::class);

        $this->freezeTime(function (): void {
            config(['services.midtrans.server_key' => 'test-server-key']);

            $visitor = $this->makeVisitor('081200000002');
            $unit = $this->makeUnit('Tenda Slot Penuh', stock: 1);

            // Reservasi lain sudah menempati slot unit & jadwal yang sama.
            Reservation::create([
                'order_code' => 'SIRES-SLOTPENUH',
                'visitor_id' => $visitor->id,
                'unit_id' => $unit->id,
                'check_in_date' => '2027-03-01',
                'check_out_date' => '2027-03-02',
                'total_price' => 300000,
                'status' => 'paid',
            ]);

            $reservation = Reservation::create([
                'order_code' => 'SIRES-LATESET',
                'visitor_id' => $visitor->id,
                'unit_id' => $unit->id,
                'check_in_date' => '2027-03-01',
                'check_out_date' => '2027-03-02',
                'total_price' => 300000,
                'status' => 'pending',
            ]);

            $payment = Payment::create([
                'reservation_id' => $reservation->id,
                'method' => 'gateway',
                'provider' => 'midtrans',
                'provider_order_id' => $reservation->order_code.'-LATE1',
                'status' => 'pending',
                'expires_at' => now()->subHour(),
            ]);

            app(ReservationCancellationService::class)->cancel($reservation, ['pending'], 'expired');
            $this->assertSame('expired', $payment->fresh()->gateway_payload['cancellation_reason']);

            $payload = [
                'order_id' => $payment->provider_order_id,
                'status_code' => '200',
                'gross_amount' => '300000',
                'transaction_status' => 'settlement',
                'payment_type' => 'qris',
                'transaction_id' => 'midtrans-late-1',
            ];
            $payload['signature_key'] = hash(
                'sha512',
                $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'test-server-key',
            );

            app(MidtransService::class)->handleNotification($payload);

            // Slot penuh: reservasi TIDAK dibangkitkan, tidak ada e-ticket,
            // namun dana tercatat verified (perlu refund manual admin).
            $this->assertSame('cancelled', $reservation->fresh()->status);
            $this->assertSame('verified', $payment->fresh()->status);
            $this->assertDatabaseMissing('tickets', ['reservation_id' => $reservation->id]);
            Bus::assertNotDispatched(SendETicketJob::class);
            $this->assertDatabaseHas('activity_logs', ['event' => 'payment.gateway_paid_late_slot_full']);
        });
    }

    public function test_snap_transaction_is_blocked_for_cancelled_reservation(): void
    {
        config([
            'services.midtrans.enabled' => true,
            'services.midtrans.server_key' => 'test-server-key',
            'services.midtrans.client_key' => 'test-client-key',
        ]);

        $reservation = Reservation::create([
            'order_code' => 'SIRES-GUARD2',
            'visitor_id' => $this->makeVisitor('081200000003')->id,
            'unit_id' => $this->makeUnit('Tenda Guard 2')->id,
            'check_in_date' => '2027-05-01',
            'check_out_date' => '2027-05-02',
            'total_price' => 300000,
            'status' => 'cancelled',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Reservasi tidak dapat dibuatkan pembayaran otomatis pada status saat ini.');

        app(MidtransService::class)->createSnapTransaction($reservation);
    }

    public function test_snap_transaction_is_blocked_while_manual_proof_pending(): void
    {
        config([
            'services.midtrans.enabled' => true,
            'services.midtrans.server_key' => 'test-server-key',
            'services.midtrans.client_key' => 'test-client-key',
        ]);

        $reservation = Reservation::create([
            'order_code' => 'SIRES-GUARD3',
            'visitor_id' => $this->makeVisitor('081200000007')->id,
            'unit_id' => $this->makeUnit('Tenda Guard 3')->id,
            'check_in_date' => '2027-05-01',
            'check_out_date' => '2027-05-02',
            'total_price' => 300000,
            'status' => 'waiting_verification',
        ]);

        $payment = Payment::create([
            'reservation_id' => $reservation->id,
            'method' => 'manual_transfer',
            'provider' => null,
            'proof_image' => 'reservations/proofs/guard3/bukti.png',
            'status' => 'pending',
        ]);

        // Snap creation tidak boleh menimpa pembayaran manual yang sedang
        // menunggu verifikasi admin (proof_image & data payment tetap utuh).
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Bukti transfer manual sedang menunggu verifikasi admin.');

        try {
            app(MidtransService::class)->createSnapTransaction($reservation);
        } finally {
            $payment->refresh();
            $this->assertSame('reservations/proofs/guard3/bukti.png', $payment->proof_image);
            $this->assertSame('pending', $payment->status);
        }
    }

    public function test_telegram_callback_from_unauthorized_chat_is_ignored(): void
    {
        config([
            'services.telegram.bot_token' => 'test-bot-token',
            'services.telegram.chat_id' => '12345',
            'services.telegram.webhook_secret' => 'test-secret',
        ]);

        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true], 200)]);

        $reservation = Reservation::create([
            'order_code' => 'SIRES-TGUNAUTH',
            'visitor_id' => $this->makeVisitor('081200000004')->id,
            'unit_id' => $this->makeUnit('Tenda TG Guard')->id,
            'check_in_date' => '2027-05-01',
            'check_out_date' => '2027-05-02',
            'total_price' => 300000,
            'status' => 'waiting_verification',
        ]);

        Payment::create([
            'reservation_id' => $reservation->id,
            'proof_image' => 'reservations/proofs/tg/bukti.png',
            'status' => 'pending',
        ]);

        // Chat penyerang (pesan notifikasi diferuskan) bukan chat admin resmi.
        $this->postJson('/api/telegram/webhook', [
            'callback_query' => [
                'id' => 'cb-unauth',
                'data' => 'v:'.$reservation->id,
                'message' => [
                    'message_id' => 7,
                    'chat' => ['id' => 99999],
                ],
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'test-secret'])->assertOk();

        $this->assertSame('waiting_verification', $reservation->fresh()->status);
        $this->assertSame('pending', $reservation->payment->fresh()->status);
    }

    public function test_proof_upload_rejects_svg_file(): void
    {
        Storage::fake('private');

        $reservation = Reservation::create([
            'order_code' => 'SIRES-SVGXSS',
            'visitor_id' => $this->makeVisitor('081200000005')->id,
            'unit_id' => $this->makeUnit('Tenda SVG')->id,
            'check_in_date' => '2027-05-01',
            'check_out_date' => '2027-05-02',
            'total_price' => 300000,
            'status' => 'pending',
        ]);

        $this->post('/api/payments/upload', [
            'order_code' => $reservation->order_code,
            'proof_image' => UploadedFile::fake()->createWithContent(
                'bukti.svg',
                '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
            ),
        ], ['Accept' => 'application/json'])->assertStatus(422);

        $this->assertSame('pending', $reservation->fresh()->status);
        $this->assertDatabaseMissing('payments', ['reservation_id' => $reservation->id]);
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_proof_upload_returns_409_while_midtrans_transaction_is_active(): void
    {
        $this->freezeTime(function (): void {
            Storage::fake('private');

            $reservation = Reservation::create([
                'order_code' => 'SIRES-GWACT',
                'visitor_id' => $this->makeVisitor('081200000006')->id,
                'unit_id' => $this->makeUnit('Tenda Gateway')->id,
                'check_in_date' => '2027-05-01',
                'check_out_date' => '2027-05-02',
                'total_price' => 300000,
                'status' => 'pending',
            ]);

            $payment = Payment::create([
                'reservation_id' => $reservation->id,
                'method' => 'gateway',
                'provider' => 'midtrans',
                'provider_order_id' => $reservation->order_code.'-ACTIV1',
                'status' => 'pending',
                'snap_token' => 'snap-token-aktif',
                'expires_at' => now()->addHours(20),
            ]);

            $this->post('/api/payments/upload', [
                'order_code' => $reservation->order_code,
                'proof_image' => UploadedFile::fake()->image('bukti.png'),
            ], ['Accept' => 'application/json'])->assertStatus(409);

            // Data transaksi gateway tidak boleh tertimpa/dihapus.
            $payment->refresh();
            $this->assertSame('snap-token-aktif', $payment->snap_token);
            $this->assertSame($reservation->order_code.'-ACTIV1', $payment->provider_order_id);
            $this->assertSame('pending', $payment->status);
            $this->assertSame('pending', $reservation->fresh()->status);
            $this->assertSame([], Storage::disk('private')->allFiles());
        });
    }

    public function test_activity_log_redacts_guest_pii_from_reservation_input(): void
    {
        $this->postJson('/api/reservations', [
            'visitor_name' => 'Tamu Rahasia PII',
            'visitor_whatsapp' => '081234567890',
            'visitor_email' => 'rahasia-pii@example.com',
            'unit_id' => $this->makeUnit('Tenda PII', stock: 3, type: 'alat_wisata')->id,
            'check_in_date' => '2027-07-01',
            'check_out_date' => '2027-07-02',
            'ktp_number' => '3201234567890001',
            'ktp_name' => 'Tamu Rahasia PII',
        ])->assertStatus(201);

        $logged = ActivityLog::query()
            ->get()
            ->map(fn (ActivityLog $log): string => json_encode($log->properties))
            ->implode(' ');

        $this->assertStringNotContainsString('Tamu Rahasia PII', $logged);
        $this->assertStringNotContainsString('3201234567890001', $logged);
        $this->assertStringNotContainsString('6281234567890', $logged);
        $this->assertStringNotContainsString('rahasia-pii@example.com', $logged);
    }
}
