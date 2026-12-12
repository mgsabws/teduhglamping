<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Reservation;
use App\Models\ReservationAddon;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerificationItemsTest extends TestCase
{
    use RefreshDatabase;

    private function pendingTicket(): Reservation
    {
        $visitor = Visitor::create([
            'name' => 'Tamu Verifikasi',
            'whatsapp_number' => '0812'.random_int(1000000, 9999999),
        ]);

        $reservation = Reservation::create([
            'order_code' => 'SIRES-VERITEM',
            'visitor_id' => $visitor->id,
            'check_in_date' => now('Asia/Jakarta')->toDateString(),
            'check_out_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'total_price' => 100000,
            'status' => 'waiting_verification',
        ]);

        $product = Product::create([
            'name' => 'Kopi Verifikasi',
            'category' => 'makanan',
            'price' => 25000,
            'type' => 'addon',
            'stock' => 20,
        ]);
        ReservationAddon::create([
            'reservation_id' => $reservation->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 25000,
        ]);

        $reservation->payment()->create([
            'method' => 'manual_transfer',
            'status' => 'pending',
            'proof_image' => 'reservations/proofs/SIRES-VERITEM/bukti.jpg',
        ]);

        return $reservation;
    }

    public function test_admin_pending_api_includes_addon_purchases(): void
    {
        $this->pendingTicket();
        $admin = User::create([
            'name' => 'Admin Verifikasi',
            'email' => 'admin-veritem-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this->actingAs($admin)->getJson('/api/admin/reservations/pending');

        $response->assertOk()
            ->assertJsonPath('data.0.unit_name', null)
            ->assertJsonPath('data.0.addons.0.name', 'Kopi Verifikasi')
            ->assertJsonPath('data.0.addons.0.quantity', 2);
    }

    public function test_kasir_verification_page_shows_addon_purchases(): void
    {
        $this->pendingTicket();
        $kasir = User::create([
            'name' => 'Kasir Verifikasi',
            'email' => 'kasir-veritem-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);

        $this->actingAs($kasir)
            ->get('/verifikasi')
            ->assertOk()
            ->assertSee('Kopi Verifikasi')
            ->assertSee('×2');
    }
}
