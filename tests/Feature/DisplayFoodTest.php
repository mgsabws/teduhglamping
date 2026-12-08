<?php

namespace Tests\Feature;

use App\Models\PosTransaction;
use App\Models\PosTransactionDetail;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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

    private function posTransaction(User $user, float $total, array $lines, ?Carbon $at = null): PosTransaction
    {
        $tx = PosTransaction::create([
            'user_id' => $user->id,
            'total_amount' => $total,
            'payment_method' => 'cash',
        ]);

        if ($at !== null) {
            $tx->created_at = $at;
            $tx->save();
        }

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

    public function test_queue_is_per_role_and_resets_daily(): void
    {
        $main = $this->staff(User::ROLE_KASIR);
        $food = $this->staff(User::ROLE_KASIR_MAKANAN);

        $kopi = $this->product('minuman');
        $apek = $this->product('makanan');
        $souvenir = $this->product('souvenir');

        // Line kasir makanan: 2 transaksi hari ini.
        $this->posTransaction($food, 30000, [[$kopi, 2]]);
        $this->posTransaction($food, 10000, [[$apek, 1]]);
        // Line kasir utama: 1 transaksi (campuran — ia mengurus semuanya).
        $this->posTransaction($main, 20000, [[$kopi, 1], [$souvenir, 1]]);
        // Transaksi KEMARIN (line makanan) → tidak dihitung (reset 00:00).
        $this->posTransaction($food, 15000, [[$kopi, 1]], now('Asia/Jakarta')->subDay()->setTime(10, 0));

        $visitor = Visitor::create(['name' => 'Tamu Display', 'whatsapp_number' => '0812'.random_int(1000000, 9999999)]);
        Reservation::create([
            'order_code' => 'SIRES-DSP',
            'visitor_id' => $visitor->id,
            'check_in_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'check_out_date' => now('Asia/Jakarta')->addDays(2)->toDateString(),
            'total_price' => 100000,
            'status' => 'paid',
        ]);

        // Display kasir makanan: nomor line-nya sendiri (2), F&B global 3.
        $this->actingAs($food);
        $foodResponse = $this->getJson('/api/display-makanan');
        $foodResponse->assertOk()
            ->assertJsonPath('role_label', 'Kasir Makanan')
            ->assertJsonPath('queue_number', 2)
            ->assertJsonPath('food_today', 3)
            ->assertJsonPath('offline_today', 3)
            ->assertJsonPath('online_today', 1);

        $items = $foodResponse->json('items');
        $this->assertCount(2, $items);
        $this->assertSame(1, $items[0]['seq']);
        $this->assertSame(2, $items[1]['seq']);
        $this->assertSame([$kopi->name.' ×2'], $items[0]['products']);

        // Display kasir utama: nomor line BEDA (1 — cuma transaksinya sendiri).
        $this->actingAs($main);
        $mainResponse = $this->getJson('/api/display-makanan');
        $mainResponse->assertOk()
            ->assertJsonPath('role_label', 'Kasir Utama')
            ->assertJsonPath('queue_number', 1)
            ->assertJsonPath('food_today', 3)
            ->assertJsonPath('offline_today', 3);
    }

    public function test_display_page_labels_and_roles(): void
    {
        $this->actingAs($this->staff(User::ROLE_KASIR));
        $this->get('/display-makanan')->assertOk()->assertSee('KASIR UTAMA');

        $this->actingAs($this->staff(User::ROLE_KASIR_MAKANAN));
        $this->get('/display-makanan')->assertOk()->assertSee('KASIR MAKANAN');

        $this->actingAs($this->staff(User::ROLE_CHECKIN));
        $this->get('/display-makanan')->assertRedirect();

        Auth::guard()->forgetUser();
        $this->get('/display-makanan')->assertRedirect();
    }
}
