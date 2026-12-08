<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KasirExpenseTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $role): User
    {
        return User::create([
            'name' => 'Staff '.strtoupper($role).' '.uniqid(),
            'email' => $role.'-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => $role,
        ]);
    }

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Kasir Expense',
            'email' => 'admin-keu2-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    private function month(): string
    {
        return now('Asia/Jakarta')->format('Y-m');
    }

    public function test_kasir_can_record_expense_with_receipt(): void
    {
        $kasir = $this->staff(User::ROLE_KASIR);
        $this->actingAs($kasir);

        $this->post('/pengeluaran', [
            'date' => now('Asia/Jakarta')->toDateString(),
            'category' => 'belanja',
            'amount' => 50000,
            'note' => 'Gula kopi pasar',
            'receipt' => UploadedFile::fake()->image('nota-pasar.jpg'),
        ])->assertRedirect(route('kasir.pengeluaran.index', ['month' => $this->month()]));

        $expense = Expense::firstOrFail();
        $this->assertSame($kasir->id, $expense->user_id);
        $this->assertSame(1, $expense->images()->count());
        $this->assertTrue(Storage::disk('public')->exists($expense->images()->first()->path));
        $this->assertSame(1, ActivityLog::where('event', 'expense.created')->count());

        // Halaman kasir tampil + daftar miliknya sendiri.
        $this->get('/pengeluaran')->assertOk()->assertSee('Pengeluaran')->assertSee('Gula kopi pasar');
    }

    public function test_each_kasir_sees_only_own_expenses(): void
    {
        $food = $this->staff(User::ROLE_KASIR_MAKANAN);
        $drinks = $this->staff(User::ROLE_KASIR);

        Expense::create(['date' => now('Asia/Jakarta')->toDateString(), 'category' => 'belanja', 'amount' => 99000, 'user_id' => $drinks->id]);

        $this->actingAs($food);
        $this->post('/pengeluaran', ['date' => now('Asia/Jakarta')->toDateString(), 'category' => 'belanja', 'amount' => 25000])->assertRedirect();

        $response = $this->get('/pengeluaran');
        $response->assertOk()->assertSee('25.000');
        $response->assertDontSee('99.000'); // belanja kasir lain tidak tampil
    }

    public function test_checkin_and_guest_rejected(): void
    {
        $this->actingAs($this->staff(User::ROLE_CHECKIN));
        $this->get('/pengeluaran')->assertRedirect();
        $this->post('/pengeluaran', ['date' => now('Asia/Jakarta')->toDateString(), 'category' => 'belanja', 'amount' => 1000])->assertRedirect();

        // Guest tanpa login juga ditolak (bersihkan user dari actingAs sebelumnya).
        Auth::guard()->forgetUser();
        $this->get('/pengeluaran')->assertRedirect();
    }

    public function test_validation_rejects_bad_category_for_kasir(): void
    {
        $this->actingAs($this->staff(User::ROLE_KASIR));

        $this->post('/pengeluaran', ['date' => now('Asia/Jakarta')->toDateString(), 'category' => 'hack', 'amount' => 1000])
            ->assertSessionHasErrors('category');

        $this->assertSame(0, Expense::query()->count());
    }

    public function test_admin_keuangan_shows_per_kasir_breakdown(): void
    {
        $kasir = $this->staff(User::ROLE_KASIR);
        Expense::create(['date' => now('Asia/Jakarta')->toDateString(), 'category' => 'belanja', 'amount' => 70000, 'user_id' => $kasir->id]);

        $this->actingAs($this->admin());

        $this->get('/admin/keuangan')
            ->assertOk()
            ->assertSee('Pengeluaran per Kasir')
            ->assertSee($kasir->name);
    }
}
