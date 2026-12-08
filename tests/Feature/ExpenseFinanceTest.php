<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\Image;
use App\Models\Payment;
use App\Models\PosTransaction;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

        $this->post('/admin/keuangan', [
            'date' => $this->today(),
            'category' => 'belanja',
            'amount' => 30000,
            'note' => 'Gula kopi pasar pagi',
        ])->assertRedirect(route('admin.keuangan.index', ['month' => $this->month()]));

        $this->post('/admin/keuangan', [
            'date' => $this->today(),
            'category' => 'honor',
            'amount' => 10000,
        ])->assertRedirect();

        $this->assertSame(2, Expense::query()->count());
        $this->assertSame(2, ActivityLog::where('event', 'expense.created')->count());

        $response = $this->get('/admin/keuangan?month='.$this->month());

        $response->assertOk()->assertSee('Keuangan')->assertSee('Belanja Bahan/Produk');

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
        $this->post('/admin/keuangan', ['date' => $this->today(), 'category' => 'hack', 'amount' => 30000])
            ->assertSessionHasErrors('category');
        $this->post('/admin/keuangan', ['date' => $this->today(), 'category' => 'belanja', 'amount' => 0])
            ->assertSessionHasErrors('amount');
        $this->assertSame(0, Expense::query()->count());

        // Update + hapus (diaudit).
        $expense = Expense::create(['date' => $this->today(), 'category' => 'belanja', 'amount' => 25000]);
        $this->put('/admin/keuangan/'.$expense->id, [
            'date' => $this->today(), 'category' => 'operasional', 'amount' => 45000, 'note' => 'Listrik',
        ])->assertRedirect();
        $this->assertSame('operasional', $expense->fresh()->category);
        $this->assertSame(45000.0, (float) $expense->fresh()->amount);
        $this->assertSame(1, ActivityLog::where('event', 'expense.updated')->count());

        $this->delete('/admin/keuangan/'.$expense->id)->assertRedirect();
        $this->assertSame(0, Expense::query()->count());
        $this->assertSame(1, ActivityLog::where('event', 'expense.deleted')->count());

        // Kasir ditolak (view + tulis + export).
        $this->actingAs($this->kasir());
        $this->get('/admin/keuangan')->assertRedirect();
        $this->post('/admin/keuangan', ['date' => $this->today(), 'category' => 'belanja', 'amount' => 1000])->assertRedirect();
        $this->get('/admin/keuangan/export')->assertRedirect();
    }

    public function test_keuangan_page_renders_lpj_summary_and_csv_export(): void
    {
        $this->actingAs($this->admin());
        $this->seedIncome();
        $this->post('/admin/keuangan', ['date' => $this->today(), 'category' => 'maintenance', 'amount' => 30000, 'note' => 'Pemasukan=x, test'])
            ->assertRedirect();

        // Halaman gabungan: rincian penerimaan/pengeluaran + neto + tren + form catat.
        $response = $this->get('/admin/keuangan?month='.$this->month());
        $response->assertOk()
            ->assertSee('NETO (Surplus)')
            ->assertSee('Tren Penerimaan 6 Bulan')
            ->assertSee('Rincian Penerimaan')
            ->assertSee('Rincian Pengeluaran per Kategori')
            ->assertSee('Catat Pengeluaran');

        $summary = $response->viewData('summary');
        $this->assertSame(120000.0, (float) $summary['neto']); // 150rb − 30rb

        // Tren 6 bulan: bulan terpilih terakhir = penerimaan bulan ini.
        $trend = $response->viewData('trend');
        $this->assertCount(6, $trend);
        $this->assertSame($this->month(), $trend[5]['month']);
        $this->assertSame(150000.0, (float) $trend[5]['total']);
        $this->assertSame(0.0, (float) $trend[0]['total']); // bulan-bulan sebelumnya kosong

        // CSV satu berkas: daftar pengeluaran + rekap LPJ + neto (konvensi cashbook).
        $csv = $this->get('/admin/keuangan/export?month='.$this->month())->streamedContent();
        $this->assertStringContainsString('REKAP KEUANGAN BUMDes WISATA TEDUH', $csv);
        $this->assertStringContainsString('NETO (PENERIMAAN − PENGELUARAN)', $csv);
        $this->assertStringContainsString('150000,00', $csv); // penerimaan
        $this->assertStringContainsString('120000,00', $csv); // neto
        $this->assertStringContainsString('Pemasukan=x', $csv); // formula injection tersanitasi
        $this->assertStringContainsString(Expense::CATEGORIES['maintenance'], $csv);

        // Halaman Laporan lama sudah dilebur ke Keuangan — route-nya hilang.
        $this->get('/admin/reports')->assertNotFound();
    }

    public function test_expense_receipt_upload_replace_and_cleanup(): void
    {
        $this->actingAs($this->admin());

        // Upload foto nota saat mencatat pengeluaran.
        $this->post('/admin/keuangan', [
            'date' => $this->today(),
            'category' => 'belanja',
            'amount' => 30000,
            'receipt' => UploadedFile::fake()->image('nota-pasar.jpg'),
        ])->assertRedirect();

        $expense = Expense::query()->firstOrFail();
        $this->assertSame(1, $expense->images()->count());
        $receipt = $expense->images()->firstOrFail();
        $this->assertStringContainsString('uploads/images/expenses/'.$expense->id, $receipt->path);
        $this->assertTrue(Storage::disk('public')->exists($receipt->path));

        // Replace dengan foto baru → file + baris Image lama dibersihkan.
        $oldPath = $receipt->path;
        $this->put('/admin/keuangan/'.$expense->id, [
            'date' => $this->today(),
            'category' => 'belanja',
            'amount' => 30000,
            'receipt' => UploadedFile::fake()->image('nota-baru.png'),
        ])->assertRedirect();
        $this->assertSame(1, $expense->images()->count());
        $this->assertFalse(Storage::disk('public')->exists($oldPath));
        $this->assertNotSame($oldPath, $expense->images()->firstOrFail()->path);

        // Centang hapus → nota dilepas.
        $this->put('/admin/keuangan/'.$expense->id, [
            'date' => $this->today(),
            'category' => 'belanja',
            'amount' => 30000,
            'remove_receipt' => '1',
        ])->assertRedirect();
        $this->assertSame(0, $expense->images()->count());

        // Hapus pengeluaran → file nota ikut terhapus bersih.
        $this->post('/admin/keuangan', [
            'date' => $this->today(),
            'category' => 'honor',
            'amount' => 10000,
            'receipt' => UploadedFile::fake()->image('nota-honor.jpg'),
        ])->assertRedirect();
        $expense2 = Expense::latest('id')->firstOrFail();
        $path2 = $expense2->images()->firstOrFail()->path;
        $this->delete('/admin/keuangan/'.$expense2->id)->assertRedirect();
        $this->assertFalse(Storage::disk('public')->exists($path2));
        $this->assertSame(0, Image::where('imageable_type', Expense::class)->count());
    }

    public function test_expense_receipt_rejects_non_image_file(): void
    {
        $this->actingAs($this->admin());

        $this->post('/admin/keuangan', [
            'date' => $this->today(),
            'category' => 'belanja',
            'amount' => 30000,
            'receipt' => UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('receipt');

        $this->assertSame(0, Expense::query()->count());
    }
}
