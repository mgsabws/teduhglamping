<?php

namespace Tests\Feature;

use App\Models\PosTransaction;
use App\Models\PosTransactionDetail;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class DisplayFoodTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $role): User
    {
        return User::create([
            'name' => 'Staff Display '.strtoupper($role).' '.uniqid(),
            'email' => $role.'-display-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => $role,
        ]);
    }

    private function product(string $category): Product
    {
        return Product::create([
            'name' => 'Produk '.strtoupper($category).' '.uniqid(),
            'category' => $category,
            'price' => 10000,
            'type' => 'pos',
            'stock' => 50,
        ]);
    }

    private function posTransaction(User $user, float $total, array $lines): PosTransaction
    {
        $tx = PosTransaction::create([
            'user_id' => $user->id,
            'total_amount' => $total,
            'payment_method' => 'cash',
        ]);

        foreach ($lines as [$product, $qty]) {
            PosTransactionDetail::create([
                'pos_transaction_id' => $tx->id,
                'product_id' => $product->id,
                'quantity' => $qty,
                'subtotal' => (float) $product->price * $qty,
            ]);
        }

        return $tx;
    }

    public function test_endpoint_counts_food_queue_and_excludes_other_categories(): void
    {
        $kasir = $this->staff(User::ROLE_KASIR);

        $kopi = $this->product('minuman');
        $apek = $this->product('makanan');
        $souvenir = $this->product('souvenir');

        // F&B murni (antrean #1).
        $this->posTransaction($kasir, 30000, [[$kopi, 2]]);
        // Campuran F&B + souvenir → tetap masuk antrean F&B (#2).
        $this->posTransaction($kasir, 40000, [[$apek, 1], [$souvenir, 1]]);
        // Souvenir murni → TIDAK dihitung antrean F&B.
        $this->posTransaction($kasir, 10000, [[$souvenir, 1]]);

        // Pesanan online hari ini.
        $visitor = Visitor::create(['name' => 'Tamu Display', 'whatsapp_number' => '0812'.random_int(1000000, 9999999)]);
        Reservation::create([
            'order_code' => 'SIRES-DSP',
            'visitor_id' => $visitor->id,
            'check_in_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'check_out_date' => now('Asia/Jakarta')->addDays(2)->toDateString(),
            'total_price' => 100000,
            'status' => 'paid',
        ]);

        $this->actingAs($this->staff(User::ROLE_KASIR_MAKANAN));

        $response = $this->getJson('/api/display-makanan');

        $response->assertOk()
            ->assertJsonPath('queue_number', 2)
            ->assertJsonPath('offline_today', 3)
            ->assertJsonPath('online_today', 1)
            ->assertJsonPath('online_waiting', 0);

        $items = $response->json('items');
        $this->assertCount(2, $items);
        $this->assertSame(1, $items[0]['seq']);
        $this->assertSame(2, $items[1]['seq']);
        $this->assertSame([$kopi->name.' ×2'], $items[0]['products']);
    }

    public function test_display_page_and_roles(): void
    {
        $this->actingAs($this->staff(User::ROLE_KASIR));
        $this->get('/display-makanan')->assertOk()->assertSee('NOMOR ANTREAN');

        $this->actingAs($this->staff(User::ROLE_KASIR_MAKANAN));
        $this->get('/display-makanan')->assertOk();

        $this->actingAs($this->staff(User::ROLE_CHECKIN));
        $this->get('/display-makanan')->assertRedirect();

        Auth::guard()->forgetUser();
        $this->get('/display-makanan')->assertRedirect();
    }
}
