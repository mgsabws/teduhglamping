<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestReviewTest extends TestCase
{
    use RefreshDatabase;

    private function makeReservation(string $status, bool $ticketUsed = false): Reservation
    {
        $visitor = Visitor::create([
            'name' => 'Tamu Ulasan',
            'whatsapp_number' => '0812'.random_int(1000000, 9999999),
        ]);

        $reservation = Reservation::create([
            'order_code' => 'SIRES-ULAS-'.uniqid(),
            'visitor_id' => $visitor->id,
            'check_in_date' => now()->subDay()->toDateString(),
            'check_out_date' => now()->toDateString(),
            'total_price' => 60000,
            'status' => $status,
        ]);

        Ticket::create([
            'reservation_id' => $reservation->id,
            'unique_hash_sha256' => bin2hex(random_bytes(32)),
            'is_used' => $ticketUsed,
            'used_at' => $ticketUsed ? now()->subDay() : null,
        ]);

        return $reservation;
    }

    public function test_guest_can_review_after_checkout(): void
    {
        $reservation = $this->makeReservation('checked_out');

        $response = $this->postJson('/review', [
            'order_code' => $reservation->order_code,
            'rating' => 5,
            'comment' => 'Pelayanannya ramah, tempatnya asri!',
        ]);

        $response->assertStatus(201)->assertJsonPath('success', true);

        $this->assertDatabaseHas('reviews', [
            'reservation_id' => $reservation->id,
            'rating' => 5,
            'comment' => 'Pelayanannya ramah, tempatnya asri!',
        ]);
    }

    public function test_guest_can_review_with_used_ticket_even_before_checkout_status(): void
    {
        $reservation = $this->makeReservation('confirmed', true);

        $this->postJson('/review', ['order_code' => $reservation->order_code, 'rating' => 4])
            ->assertStatus(201);

        $this->assertDatabaseHas('reviews', ['reservation_id' => $reservation->id, 'rating' => 4, 'comment' => null]);
    }

    public function test_unvisited_reservation_cannot_review(): void
    {
        $reservation = $this->makeReservation('pending');

        $this->postJson('/review', ['order_code' => $reservation->order_code, 'rating' => 5])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_duplicate_review_is_rejected(): void
    {
        $reservation = $this->makeReservation('checked_out');

        $this->postJson('/review', ['order_code' => $reservation->order_code, 'rating' => 5])->assertStatus(201);
        $this->postJson('/review', ['order_code' => $reservation->order_code, 'rating' => 1])
            ->assertStatus(422)
            ->assertJsonPath('message', fn ($m) => str_contains($m, 'sudah kamu ulas'));
    }

    public function test_rating_must_be_between_one_and_five(): void
    {
        $reservation = $this->makeReservation('checked_out');

        $this->postJson('/review', ['order_code' => $reservation->order_code, 'rating' => 0])->assertStatus(422);
        $this->postJson('/review', ['order_code' => $reservation->order_code, 'rating' => 6])->assertStatus(422);
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_unknown_order_code_returns_404(): void
    {
        $this->postJson('/review', ['order_code' => 'SIRES-TIDAKADA', 'rating' => 5])->assertNotFound();
    }

    public function test_status_endpoint_exposes_review_state(): void
    {
        $reservation = $this->makeReservation('checked_out');

        $this->postJson('/review', ['order_code' => $reservation->order_code, 'rating' => 4, 'comment' => 'Seru!'])
            ->assertStatus(201);

        $this->postJson('/status', ['order_code' => $reservation->order_code])
            ->assertOk()
            ->assertJsonPath('can_review', true)
            ->assertJsonPath('review.rating', 4)
            ->assertJsonPath('review.comment', 'Seru!');
    }

    public function test_admin_dashboard_shows_review_summary(): void
    {
        $reservation = $this->makeReservation('checked_out');
        $this->postJson('/review', ['order_code' => $reservation->order_code, 'rating' => 5])->assertStatus(201);

        $admin = User::create([
            'name' => 'Admin Ulasan',
            'email' => 'admin-ulas-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertOk()->assertSee('Ulasan Tamu');
        $this->assertSame(1, (int) $response->viewData('reviewStats')->total);
        $this->assertCount(1, $response->viewData('latestReviews'));
    }
}