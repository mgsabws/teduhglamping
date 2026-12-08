<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\PosTransaction;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseFinanceTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Keuangan',
            'email' => 'admin-keu-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    private function kasir(): User
    {
        return User::create([
            'name' => 'Kasir Keuangan',
            'email' => 'kasir-keu-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);
    }

    private function seedIncome(): void
    {
        // POS tunai 50rb + online terverifikasi 100rb (pola CashBookTest).
        PosTransaction::create(['user_id' => $this->kasir()->id, 'total_amount' => 50000, 'payment_method' => 'cash']);

        $visitor = Visitor::create(['name' => 'Tamu Finance', 'whatsapp_number' => '0812'.random_int(1000000, 9999999)]);
        $reservation = Reservation::create([
            'order_code' => 'SIRES-KEU-'.uniqid(),
            'visitor_id' => $visitor->id,
            'check_in_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'check_out_date' => now('Asia/Jakarta')->addDays(2)->toDateString(),
            'total_price' => 100000,
            'status' => 'paid',
        ]);
        Payment::create([
            'reservation_id' => $reservation->id,
            'method' => 'manual_transfer',
            'status' => 'verified',
            'verified_at' => now(),
        ]);
    }

    private function month(): string
    {
        return now('Asia/Jakarta')->format('Y-m');
    }

    private function today(): string
    {
        return now('Asia/Jakarta')->toDateString();
    }

    public function test_admin_records_expenses_and_sees_monthly_neto(): void
    {
        $this->actingAs($this->admin());
        $this->seedIncome();

        $this->post('/admin/pengeluaran', [
            'date' => $this->today(),
            'category' => 'belanja',
            'amount' => 30000,
            'note' => 'Gula kopi pasar pagi',
        ])->assertRedirect(route('admin.expenses.index', ['month' => $this->month()]));

        $this->post('/admin/pengeluaran', [
            'date' => $this->today(),
            'category' => 'honor',
            'amount' => 10000,
        ])->assertRedirect();

        $this->assertSame(2, Expense::query()->count());
        $this->assertSame(2, ActivityLog::where('event', 'expense.created')->count());

        $response = $this->get('/admin/pengeluaran?month='.$this->month());

        $response->assertOk()->assertSee('Pengeluaran')->assertSee('Belanja Bahan/Produk');

        $summary = $response->viewData('summary');
        // Penerimaan: online 100rb + POS tunai 50rb; pengeluaran 40rb → neto 110rb.
        $this->assertSame(100000.0, (float) $summary['online']['total']);
        $this->assertSame(50000.0, (float) $summary['offline']['by_method']['cash']['total']);
        $this->assertSame(150000.0, (float) $summary['penerimaan']);
        $this->assertSame(30000.0, (float) $summary['expenses']['by_category']['belanja']['total']);
        $this->assertSame(40000.0, (float) $summary['expenses']['total']);
        $this->assertSame(110000.0, (float) $summary['neto']);
    }

    public function test_expense_validation_update_delete_and_permissions(): void
    {
        // Validasi: kategori tak dikenal & nominal 0 ditolak.
        $this->actingAs($this->admin());
        $this->post('/admin/pengeluaran', ['date' => $this->today(), 'category' => 'hack', 'amount' => 30000])
            ->assertSessionHasErrors('category');
        $this->post('/admin/pengeluaran', ['date' => $this->today(), 'category' => 'belanja', 'amount' => 0])
            ->assertSessionHasErrors('amount');
        $this->assertSame(0, Expense::query()->count());

        // Update + hapus (diaudit).
        $expense = Expense::create(['date' => $this->today(), 'category' => 'belanja', 'amount' => 25000]);
        $this->put('/admin/pengeluaran/'.$expense->id, [
            'date' => $this->today(), 'category' => 'operasional', 'amount' => 45000, 'note' => 'Listrik',
        ])->assertRedirect();
        $this->assertSame('operasional', $expense->fresh()->category);
        $this->assertSame(45000.0, (float) $expense->fresh()->amount);
        $this->assertSame(1, ActivityLog::where('event', 'expense.updated')->count());

        $this->delete('/admin/pengeluaran/'.$expense->id)->assertRedirect();
        $this->assertSame(0, Expense::query()->count());
        $this->assertSame(1, ActivityLog::where('event', 'expense.deleted')->count());

        // Kasir ditolak (view + tulis + export).
        $this->actingAs($this->kasir());
        $this->get('/admin/pengeluaran')->assertRedirect();
        $this->post('/admin/pengeluaran', ['date' => $this->today(), 'category' => 'belanja', 'amount' => 1000])->assertRedirect();
        $this->get('/admin/rekap-keuangan')->assertRedirect();
    }

    public function test_expense_and_finance_csv_exports(): void
    {
        $this->actingAs($this->admin());
        $this->seedIncome();
        $this->post('/admin/pengeluaran', ['date' => $this->today(), 'category' => 'belanja', 'amount' => 30000, 'note' => 'Pemasukan=x, test'])
            ->assertRedirect();

        $csv = $this->get('/admin/pengeluaran/export?month='.$this->month())->streamedContent();
        $this->assertStringContainsString('Belanja Bahan/Produk', $csv);
        $this->assertStringContainsString('RINGKASAN', $csv);
        $this->assertStringContainsString('NETO', $csv);
        $this->assertStringContainsString('Pemasukan=x', $csv); // formula injection tersanitasi

        $csv2 = $this->get('/admin/rekap-keuangan/export?month='.$this->month())->streamedContent();
        $this->assertStringContainsString('REKAP KEUANGAN BUMDes WISATA TEDUH', $csv2);
        $this->assertStringContainsString('NETO (PENERIMAAN − PENGELUARAN)', $csv2);
        $this->assertStringContainsString('150000,00', $csv2); // penerimaan (konvensi CSV cashbook)
        $this->assertStringContainsString('120000,00', $csv2); // neto (150rb − 30rb)
    }

    public function test_finance_recap_page_renders_summary_and_blocks_kasir(): void
    {
        $this->actingAs($this->admin());
        $this->seedIncome();
        Expense::create(['date' => $this->today(), 'category' => 'maintenance', 'amount' => 20000]);

        $response = $this->get('/admin/rekap-keuangan?month='.$this->month());

        $response->assertOk()->assertSee('Rekap')->assertSee('NETO (Surplus)');
        $summary = $response->viewData('summary');
        $this->assertSame(130000.0, (float) $summary['neto']);
        $this->assertSame(20000.0, (float) $summary['expenses']['by_category']['maintenance']['total']);

        $this->actingAs($this->kasir());
        $this->get('/admin/rekap-keuangan')->assertRedirect();
    }
}
