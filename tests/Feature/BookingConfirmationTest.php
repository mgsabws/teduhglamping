<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookingConfirmationTest extends TestCase
{
    use RefreshDatabase;

    private function bookTiket(): Reservation
    {
        $tiket = Product::create([
            'name' => 'Tiket Konfirmasi '.uniqid(),
            'category' => 'tiket_masuk',
            'price' => 5000,
            'type' => 'addon',
            'stock' => 50,
        ]);

        $response = $this->postJson('/api/reservations', [
            'visitor_name' => 'Tamu Konfirmasi',
            'visitor_whatsapp' => '0812'.random_int(1000000, 9999999),
            'check_in_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'addons' => [['product_id' => $tiket->id, 'quantity' => 1]],
        ]);

        $response->assertStatus(201);

        return Reservation::latest('id')->firstOrFail();
    }

    public function test_booking_sends_whatsapp_confirmation_with_order_code(): void
    {
        config(['services.fonnte.token' => 'test-token']);
        Http::fake(['api.fonnte.com/*' => Http::response(['status' => true], 200)]);

        $reservation = $this->bookTiket();

        // Queue sync di test → job konfirmasi berjalan inline.
        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'api.fonnte.com')
            && str_contains((string) $request['message'], $reservation->order_code)
            && str_contains((string) $request['message'], 'PESANAN DITERIMA')
            && str_contains((string) $request['message'], 'Langkah selanjutnya'));
    }

    public function test_confirmation_skipped_when_gateway_unconfigured(): void
    {
        config(['services.fonnte.token' => '']);
        Http::fake();

        $this->bookTiket();

        // Recorder Http bisa memuat sisa test sebelumnya dalam proses yang
        // sama — assert fonnte spesifik, bukan "nothing at all".
        Http::assertNotSent(fn ($request): bool => str_contains($request->url(), 'fonnte'));
    }
}
