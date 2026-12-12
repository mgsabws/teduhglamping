<?php

namespace Tests\Feature;

use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutStepsTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_view_exposes_mobile_steps_and_payment_panels(): void
    {
        config(['services.midtrans.enabled' => true]);

        $response = $this->get('/checkout')->assertOk();

        // Alur HP: pilih → data pembeli.
        $response->assertSee('id="unit-step-1"', false)
            ->assertSee('id="unit-next-btn"', false)
            ->assertSee('id="unit-step-2"', false)
            ->assertSee('id="tiket-step-1"', false)
            ->assertSee('id="tiket-next-btn"', false)
            ->assertSee('id="tiket-step-2"', false);

        // Ringkasan ringkas & pilihan metode: upload hanya di panel manual.
        $response->assertSee('Total Pembayaran')
            ->assertSee('id="pay-method-midtrans"', false)
            ->assertSee('id="pay-method-manual"', false)
            ->assertSee('id="panel-midtrans"', false)
            ->assertSee('id="panel-manual"', false)
            ->assertSee('tidak perlu upload bukti');
    }

    public function test_checkout_hides_midtrans_option_when_gateway_disabled(): void
    {
        config(['services.midtrans.enabled' => false]);

        $this->get('/checkout')
            ->assertOk()
            ->assertDontSee('id="pay-method-midtrans"', false)
            ->assertSee('id="pay-method-manual"', false);
    }

    public function test_checkout_from_rental_hides_ticket_option(): void
    {
        $this->get('/checkout?unit_id=1')
            ->assertOk()
            ->assertSee('id="tab-unit"', false)
            ->assertDontSee('id="tab-tiket"', false);

        // Tanpa konteks sewa, kedua opsi tetap tersedia.
        $this->get('/checkout')
            ->assertOk()
            ->assertSee('id="tab-unit"', false)
            ->assertSee('id="tab-tiket"', false);
    }

    public function test_checkout_shows_voucher_input_only_when_promo_is_active(): void
    {
        Voucher::create([
            'code' => 'PROMOCEK',
            'type' => 'flat',
            'value' => 5000,
            'starts_at' => now('Asia/Jakarta')->subDay()->toDateString(),
            'ends_at' => now('Asia/Jakarta')->addDays(7)->toDateString(),
            'is_active' => true,
        ]);

        $this->get('/checkout')
            ->assertOk()
            ->assertSee('id="unit-voucher"', false)
            ->assertSee('id="tiket-voucher"', false)
            ->assertSee('PROMOCEK')
            ->assertSee('Promo aktif');
    }

    public function test_checkout_hides_voucher_input_when_no_active_promo(): void
    {
        $this->get('/checkout')
            ->assertOk()
            ->assertDontSee('id="unit-voucher"', false)
            ->assertDontSee('id="tiket-voucher"', false)
            ->assertDontSee('Promo aktif');
    }
}
