<?php

namespace Tests\Feature;

use App\Models\GlampingPackage;
use App\Models\Unit;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Alur booking via chatbot Teduh: wizard frontend memanggil endpoint publik
 * yang SAMA dengan checkout web (/api/availability lalu /api/reservations).
 * Test ini mengunci kontrak payload wizard agar refactor endpoint tidak
 * diam-diam merusak booking chat.
 */
class ChatbotBookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private function seedGlamping(): array
    {
        $unit = Unit::create([
            'name' => 'Tenda Teduh',
            'type' => 'glamping',
            'price' => 300000,
            'capacity' => 2,
            'stock' => 2,
        ]);

        $package = GlampingPackage::create([
            'code' => 'GLT-TEST',
            'name' => 'Paket Romantic',
            'duration_hours' => 12,
            'price' => 350000,
            'includes' => ['Air mineral'],
            'facilities' => ['Kasur', 'Selimut'],
            'is_active' => true,
            'sort_order' => 1,
        ]);

        return [$unit, $package];
    }

    public function test_availability_endpoint_powers_wizard_package_step(): void
    {
        [$unit] = $this->seedGlamping();
        $date = Carbon::tomorrow('Asia/Jakarta')->toDateString();

        $response = $this->getJson("/api/availability?check_in={$date}&type=glamping");

        $response->assertOk()
            ->assertJsonPath('glamping_remaining_slots', 2);

        $packages = $response->json('glamping_packages');
        $this->assertNotEmpty($packages);
        $this->assertArrayHasKey('id', $packages[0]);
        $this->assertArrayHasKey('price', $packages[0]);

        // Wizard mengambil unit pertama bertipe glamping untuk payload unit_id.
        $glampingUnit = collect($response->json('data'))->firstWhere('type', 'glamping');
        $this->assertNotNull($glampingUnit);
        $this->assertSame($unit->id, $glampingUnit['id']);
    }

    public function test_wizard_payload_creates_pending_reservation_with_package_price(): void
    {
        [$unit, $package] = $this->seedGlamping();
        $date = Carbon::tomorrow('Asia/Jakarta')->toDateString();

        // Payload persis seperti submitBooking() di widget chat.
        $response = $this->postJson('/api/reservations', [
            'visitor_name' => 'Tamu Chatbot',
            'visitor_whatsapp' => '081267890123',
            'unit_id' => $unit->id,
            'package_id' => $package->code,
            'check_in_date' => $date,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('total_price', 350000);

        $this->assertMatchesRegularExpression('/^SIRES-/', $response->json('order_code'));

        // Halaman pembayaran publik (CTA "Bayar Sekarang" di chat) diarahkan
        // ke checkout dengan order code terisi.
        $this->get('/pembayaran/'.$response->json('order_code'))
            ->assertRedirect('/checkout?order_code='.$response->json('order_code'));
    }

    public function test_wizard_cannot_book_past_date(): void
    {
        [$unit, $package] = $this->seedGlamping();

        $response = $this->postJson('/api/reservations', [
            'visitor_name' => 'Tamu Chatbot',
            'visitor_whatsapp' => '081267890124',
            'unit_id' => $unit->id,
            'package_id' => $package->code,
            'check_in_date' => Carbon::yesterday('Asia/Jakarta')->toDateString(),
        ]);

        $response->assertStatus(422);
    }

    public function test_guest_with_same_whatsapp_reuses_visitor_record(): void
    {
        [$unit, $package] = $this->seedGlamping();
        $date = Carbon::tomorrow('Asia/Jakarta')->toDateString();

        // Dedupe visitor by WhatsApp (logika checkout yang sama dipakai chat).
        $this->postJson('/api/reservations', [
            'visitor_name' => 'Nama Lama',
            'visitor_whatsapp' => '081267890125',
            'unit_id' => $unit->id,
            'package_id' => $package->code,
            'check_in_date' => $date,
        ])->assertStatus(201);

        // Booking kedua (tanggal berbeda, anti-spam hanya menahan duplikat identik).
        $second = $this->postJson('/api/reservations', [
            'visitor_name' => 'Nama Baru',
            'visitor_whatsapp' => '6281267890125',
            'unit_id' => $unit->id,
            'package_id' => $package->code,
            'check_in_date' => Carbon::today('Asia/Jakarta')->addDays(3)->toDateString(),
        ]);

        $second->assertStatus(201);

        $this->assertSame(1, Visitor::where('whatsapp_number', '6281267890125')->count());
        $this->assertSame('Nama Baru', Visitor::where('whatsapp_number', '6281267890125')->value('name'));
    }
}
