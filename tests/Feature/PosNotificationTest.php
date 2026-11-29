<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Reservation;
use App\Models\ReservationAddon;
use App\Models\Unit;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function kasirUser(): User
    {
        return User::create([
            'name' => 'Kasir Utama',
            'email' => 'kasir-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => 'kasir',
        ]);
    }

    private function kasirMakananUser(): User
    {
        return User::create([
            'name' => 'Kasir Makanan',
            'email' => 'makanan-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => 'kasir_makanan',
        ]);
    }

    private function paidUnitReservation(string $code = 'SIRES-NOTIF1'): Reservation
    {
        $visitor = Visitor::create([
            'name' => 'Notif Tamu',
            'whatsapp_number' => '081700000002',
            'email' => 'notif-'.uniqid().'@simateduh.test',
        ]);

        $unit = Unit::create([
            'name' => 'Glamping Ten',
            'type' => 'glamping',
            'price' => 250000,
            'capacity' => 2,
            'stock' => 5,
        ]);

        return Reservation::create([
            'order_code' => $code,
            'visitor_id' => $visitor->id,
            'unit_id' => $unit->id,
            'check_in_date' => '2027-03-10',
            'check_in_time' => '14:30:00',
            'check_out_date' => '2027-03-12',
            'total_price' => 250000,
            'status' => 'paid',
        ]);
    }

    private function paidAddonReservation(): Reservation
    {
        return $this->paidReservationWithProduct('makanan', 'SIRES-NOTIF2', 'Nasi Uduk');
    }

    private function paidReservationWithProduct(string $category, string $code, string $productName): Reservation
    {
        $visitor = Visitor::create([
            'name' => 'Notif Tamu 5',
            'whatsapp_number' => '081700000006',
            'email' => 'notif-prod-'.uniqid().'@simateduh.test',
        ]);

        $product = Product::create([
            'name' => $productName,
            'category' => $category,
            'price' => 15000,
            'type' => 'pos',
            'stock' => 50,
        ]);

        $reservation = Reservation::create([
            'order_code' => $code,
            'visitor_id' => $visitor->id,
            'check_in_date' => '2027-03-14',
            'check_in_time' => '19:30:00',
            'check_out_date' => '2027-03-15',
            'total_price' => 30000,
            'status' => 'confirmed',
        ]);

        ReservationAddon::create([
            'reservation_id' => $reservation->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 15000,
        ]);

        return $reservation;
    }

    public function test_kasir_gets_notifications_for_paid_unit_reservations(): void
    {
        $this->paidUnitReservation();
        $user = $this->kasirUser();

        $this->actingAs($user)
            ->getJson('/api/pos/notifications')
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('latest.0.order_code', 'SIRES-NOTIF1')
            ->assertJsonPath('latest.0.date', '2027-03-10')
            ->assertJsonPath('latest.0.time', '14:30')
            ->assertJsonPath('latest.0.unit_name', 'Glamping Ten')
            ->assertJsonPath('latest.0.products', []);
    }

    public function test_kasir_makanan_gets_notifications_for_addon_orders(): void
    {
        $this->paidAddonReservation();
        $user = $this->kasirMakananUser();

        $this->actingAs($user)
            ->getJson('/api/pos/notifications')
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('latest.0.order_code', 'SIRES-NOTIF2')
            ->assertJsonPath('latest.0.date', '2027-03-14')
            ->assertJsonPath('latest.0.time', '19:30')
            ->assertJsonPath('latest.0.products.0.name', 'Nasi Uduk')
            ->assertJsonPath('latest.0.products.0.quantity', 1);
    }

    public function test_kasir_makanan_gets_no_notifications_for_unit_orders(): void
    {
        $this->paidUnitReservation();
        $user = $this->kasirMakananUser();

        $this->actingAs($user)
            ->getJson('/api/pos/notifications')
            ->assertOk()
            ->assertJsonPath('count', 0);
    }

    public function test_kasir_gets_notifications_for_product_orders(): void
    {
        $this->paidReservationWithProduct('makanan', 'SIRES-NOTIF5', 'Es Jeruk');
        $user = $this->kasirUser();

        $this->actingAs($user)
            ->getJson('/api/pos/notifications')
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('latest.0.order_code', 'SIRES-NOTIF5')
            ->assertJsonPath('latest.0.products.0.name', 'Es Jeruk');
    }

    public function test_kasir_gets_no_notifications_for_ticket_product_orders(): void
    {
        // Tiket masuk — petugas chekin menjual tiket di luar, kasir utama tidak dipicu.
        $this->paidReservationWithProduct('tiket_masuk', 'SIRES-NOTIF6', 'Tiket Masuk');
        $user = $this->kasirUser();

        $this->actingAs($user)
            ->getJson('/api/pos/notifications')
            ->assertOk()
            ->assertJsonPath('count', 0);
    }

    public function test_kasir_makanan_gets_notifications_for_souvenir_orders(): void
    {
        $this->paidReservationWithProduct('souvenir', 'SIRES-NOTIF7', 'Kaos Teduh');
        $user = $this->kasirMakananUser();

        $this->actingAs($user)
            ->getJson('/api/pos/notifications')
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('latest.0.products.0.name', 'Kaos Teduh');
    }

    public function test_kasir_notification_hidden_when_prepared(): void
    {
        $reservation = $this->paidUnitReservation();
        $reservation->pos_prepared_at = now();
        $reservation->save();

        $user = $this->kasirUser();

        $this->actingAs($user)
            ->getJson('/api/pos/notifications')
            ->assertOk()
            ->assertJsonPath('count', 0);
    }

    public function test_kasir_notification_hidden_when_taken(): void
    {
        $reservation = $this->paidUnitReservation();
        $reservation->pos_taken_at = now();
        $reservation->save();

        $user = $this->kasirUser();

        $this->actingAs($user)
            ->getJson('/api/pos/notifications')
            ->assertOk()
            ->assertJsonPath('count', 0);
    }

    public function test_kasir_notification_auto_dismiss_when_consumer_at_checkin_date(): void
    {
        $visitor = Visitor::create([
            'name' => 'Notif Tamu 4',
            'whatsapp_number' => '081700000005',
            'email' => 'notif-auto-'.uniqid().'@simateduh.test',
        ]);

        $unit = Unit::create([
            'name' => 'Glamping Ten 3',
            'type' => 'glamping',
            'price' => 250000,
            'capacity' => 2,
            'stock' => 5,
        ]);

        // check_in_date = hari ini → konsumen sudah berada di tanggal yang sesuah
        Reservation::create([
            'order_code' => 'SIRES-NOTIF4',
            'visitor_id' => $visitor->id,
            'unit_id' => $unit->id,
            'check_in_date' => now()->toDateString(),
            'check_in_time' => '12:00:00',
            'check_out_date' => now()->addDay()->toDateString(),
            'total_price' => 250000,
            'status' => 'paid',
        ]);

        $user = $this->kasirUser();

        $this->actingAs($user)
            ->getJson('/api/pos/notifications')
            ->assertOk()
            ->assertJsonPath('count', 0);
    }

    public function test_done_endpoint_marks_reservation_prepared(): void
    {
        $reservation = $this->paidUnitReservation();
        $user = $this->kasirUser();

        $this->actingAs($user)
            ->postJson('/api/pos/notifications/'.$reservation->id.'/done')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNotNull($reservation->fresh()->pos_prepared_at);
    }

    public function test_taken_endpoint_marks_reservation_taken(): void
    {
        $reservation = $this->paidUnitReservation();
        $user = $this->kasirUser();

        $this->actingAs($user)
            ->postJson('/api/pos/notifications/'.$reservation->id.'/taken')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNotNull($reservation->fresh()->pos_taken_at);
    }

    public function test_kasir_gets_no_notifications_for_pending_reservations(): void
    {
        $visitor = Visitor::create([
            'name' => 'Notif Tamu 3',
            'whatsapp_number' => '081700000004',
            'email' => 'notif-pending-'.uniqid().'@simateduh.test',
        ]);

        $unit = Unit::create([
            'name' => 'Glamping Ten 2',
            'type' => 'glamping',
            'price' => 250000,
            'capacity' => 2,
            'stock' => 5,
        ]);

        Reservation::create([
            'order_code' => 'SIRES-NOTIF3',
            'visitor_id' => $visitor->id,
            'unit_id' => $unit->id,
            'check_in_date' => '2027-03-12',
            'check_in_time' => '09:00:00',
            'check_out_date' => '2027-03-14',
            'total_price' => 250000,
            'status' => 'pending',
        ]);

        $user = $this->kasirUser();

        $this->actingAs($user)
            ->getJson('/api/pos/notifications')
            ->assertOk()
            ->assertJsonPath('count', 0);
    }
}
