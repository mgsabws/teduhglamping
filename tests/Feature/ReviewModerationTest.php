<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewModerationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Moderasi',
            'email' => 'admin-mod-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    private function reviewedReservation(string $comment): Review
    {
        $visitor = Visitor::create([
            'name' => 'Tamu Testi '.uniqid(),
            'whatsapp_number' => '0812'.random_int(1000000, 9999999),
        ]);

        $reservation = Reservation::create([
            'order_code' => 'SIRES-TESTI-'.uniqid(),
            'visitor_id' => $visitor->id,
            'check_in_date' => now()->subDay()->toDateString(),
            'check_out_date' => now()->toDateString(),
            'total_price' => 60000,
            'status' => 'checked_out',
        ]);

        return Review::create([
            'reservation_id' => $reservation->id,
            'rating' => 5,
            'comment' => $comment,
        ]);
    }

    public function test_admin_can_hide_and_show_review(): void
    {
        $this->actingAs($this->admin());
        $review = $this->reviewedReservation('Tempat bagus!');

        $this->assertTrue((bool) $review->fresh()->is_public);

        $this->put("/admin/reviews/{$review->id}/toggle")->assertRedirect();
        $this->assertFalse($review->fresh()->is_public);
        $this->assertNotNull(ActivityLog::where('event', 'review.hidden')->first());

        $this->put("/admin/reviews/{$review->id}/toggle")->assertRedirect();
        $this->assertTrue($review->fresh()->is_public);
        $this->assertNotNull(ActivityLog::where('event', 'review.published')->first());
    }

    public function test_kasir_cannot_moderate_reviews(): void
    {
        $this->actingAs(User::create([
            'name' => 'Kasir Mod',
            'email' => 'kasir-mod-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]));
        $review = $this->reviewedReservation('Oke');

        // Form moderasi = request web biasa → kasir dialihkan (role middleware).
        $this->put("/admin/reviews/{$review->id}/toggle")->assertRedirect();
        $this->assertTrue((bool) $review->fresh()->is_public);
    }

    public function test_homepage_shows_public_text_reviews_only(): void
    {
        $visible = $this->reviewedReservation('Pelayanannya ramah sekali!');
        $hidden = $this->reviewedReservation('Komentar ini disembunyikan admin.');
        $hidden->update(['is_public' => false]);
        $this->reviewedReservation(''); // tanpa teks → tidak jadi testimoni

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Kata Tamu')
            ->assertSee('Pelayanannya ramah sekali!');

        $response->assertDontSee('Komentar ini disembunyikan admin.');

        $featured = $response->viewData('featuredReviews');
        $this->assertCount(1, $featured);
        $this->assertSame($visible->id, $featured->first()->id);
    }

    public function test_guest_review_defaults_to_public(): void
    {
        $visitor = Visitor::create(['name' => 'Tamu Baru', 'whatsapp_number' => '081200000077']);
        $reservation = Reservation::create([
            'order_code' => 'SIRES-DEF-'.uniqid(),
            'visitor_id' => $visitor->id,
            'check_in_date' => now()->subDay()->toDateString(),
            'check_out_date' => now()->toDateString(),
            'total_price' => 60000,
            'status' => 'checked_out',
        ]);

        $this->postJson('/review', ['order_code' => $reservation->order_code, 'rating' => 5, 'comment' => 'Seru!'])
            ->assertStatus(201);

        $this->assertTrue((bool) Review::where('reservation_id', $reservation->id)->value('is_public'));
    }
}
