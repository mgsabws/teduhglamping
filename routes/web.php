<?php

use App\Http\Controllers\Admin\ActivityPageController;
use App\Http\Controllers\Admin\CashBookController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\LogPageController;
use App\Http\Controllers\Admin\OccupancyController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ProofController as AdminProofController;
use App\Http\Controllers\Admin\ReservationController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\ShiftHistoryController;
use App\Http\Controllers\Admin\VisitorController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\Api\Admin\LogController as AdminLogController;
use App\Http\Controllers\Cms\Admin\ArticleAdminController;
use App\Http\Controllers\Cms\Admin\CmsDashboardController;
use App\Http\Controllers\Cms\Admin\CmsSettingsController;
use App\Http\Controllers\Cms\Admin\GalleryAdminController;
use App\Http\Controllers\Cms\ArticleController;
use App\Http\Controllers\Cms\GalleryController;
use App\Http\Controllers\Cms\SitemapController;
use App\Http\Controllers\GuestCancelController;
use App\Http\Controllers\GuestETicketController;
use App\Http\Controllers\GuestRescheduleController;
use App\Http\Controllers\GuestReviewController;
use App\Http\Controllers\GuestStatusController;
use App\Http\Controllers\KasirExpenseController;
use App\Http\Controllers\KasirVerificationController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\StaffNotificationController;
use App\Http\Controllers\StorageFallbackController;
use Illuminate\Support\Facades\Route;

// -------------------------------------------------------------------------
// Public
// -------------------------------------------------------------------------
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/checkout', [PageController::class, 'checkout'])->name('checkout');
Route::get('/pembayaran/{orderCode}', [PageController::class, 'payment'])->name('payments.show');
Route::redirect('/tiket', '/checkout?tab=tiket')->name('ticket.index');

// Authentication
require __DIR__.'/auth.php';

// -------------------------------------------------------------------------
// Admin
// -------------------------------------------------------------------------
Route::middleware(['auth', 'role:admin', 'two-factor'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::put('/target', [DashboardController::class, 'updateTarget'])->name('target.update');

    // Reservasi
    Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::put('/reservations/{reservation}/verify', [ReservationController::class, 'verify'])->name('reservations.verify');
    Route::put('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');

    // Tamu (CRM sederhana)
    Route::get('/visitors', [VisitorController::class, 'index'])->name('visitors.index');

    // Kalender okupansi unit
    Route::get('/occupancy', [OccupancyController::class, 'index'])->name('occupancy');
    // Manajemen paket glamping/aula (owner ubah harga tanpa deploy)
    Route::get('/packages', [PackageController::class, 'index'])->name('packages.index');
    // Tracker kamar glamping real-time (merah/kuning/hijau) — JSON polling
    Route::get('/occupancy/tracker', [OccupancyController::class, 'tracker'])->name('occupancy.tracker');
    // Blokir tanggal per unit (acara desa/maintenance/liburan)
    Route::post('/unit-blocks', [OccupancyController::class, 'storeBlock'])->name('unit-blocks.store');
    Route::delete('/unit-blocks/{unitBlock}', [OccupancyController::class, 'destroyBlock'])->name('unit-blocks.destroy');

    // Riwayat shift kas (buka/tutup + selisih)
    Route::get('/shifts', [ShiftHistoryController::class, 'index'])->name('shifts.index');
    Route::get('/shifts/export', [ShiftHistoryController::class, 'export'])->name('shifts.export');
    Route::get('/shifts/{shift}', [ShiftHistoryController::class, 'show'])->name('shifts.show');

    // Moderasi ulasan (tayang/sembunyikan dari beranda)
    Route::put('/reviews/{review}/toggle', [ReviewController::class, 'toggle'])->name('reviews.toggle');

    // Verifikasi pembayaran — route by reservation_id agar konsisten dengan API
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::put('/payments/{reservation}', [PaymentController::class, 'verifyByReservation'])->name('payments.verify');
    Route::put('/payments/{reservation}/reject', [PaymentController::class, 'rejectByReservation'])->name('payments.reject');

    // Halaman admin
    Route::view('/verification', 'admin.verification')->name('verification');
    Route::view('/units', 'admin.units')->name('units');
    Route::view('/products', 'admin.products')->name('products');
    Route::view('/users', 'admin.users')->name('users');
    Route::view('/maintenance', 'admin.maintenance')->name('maintenance');
    Route::get('/logs', LogPageController::class)->name('logs');
    Route::get('/activity', ActivityPageController::class)->name('activity');
    Route::get('/logs/download', [AdminLogController::class, 'download'])->name('logs.download');

    // Buku kas harian
    Route::get('/kas-harian', [CashBookController::class, 'index'])->name('cashbook.index');
    Route::get('/kas-harian/export', [CashBookController::class, 'export'])->name('cashbook.export');

    // Keuangan bulanan (gabung rekap + pengeluaran + tren): pencatatan biaya,
    // rincian penerimaan/pengeluaran, neto, grafik tren 6 bulan, export CSV & cetak LPJ.
    Route::get('/keuangan', [ExpenseController::class, 'index'])->name('keuangan.index');
    Route::post('/keuangan', [ExpenseController::class, 'store'])->name('keuangan.store');
    Route::put('/keuangan/{expense}', [ExpenseController::class, 'update'])->name('keuangan.update');
    Route::delete('/keuangan/{expense}', [ExpenseController::class, 'destroy'])->name('keuangan.destroy');
    Route::get('/keuangan/export', [ExpenseController::class, 'export'])->name('keuangan.export');

    // Voucher promo reservasi online (owner set nilai; diskon server-side saat checkout)
    Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
    Route::post('/vouchers', [VoucherController::class, 'store'])->name('vouchers.store');
    Route::put('/vouchers/{voucher}', [VoucherController::class, 'update'])->name('vouchers.update');
    Route::patch('/vouchers/{voucher}/status', [VoucherController::class, 'toggleStatus'])->name('vouchers.status');
    Route::delete('/vouchers/{voucher}', [VoucherController::class, 'destroy'])->name('vouchers.destroy');

    // Bukti pembayaran (private disk, hanya role admin)
    Route::get('/proofs/{reservation}', [AdminProofController::class, 'show'])->name('proofs.show');
});

// -------------------------------------------------------------------------
// POS Officer (kasir utama)
Route::middleware(['auth', 'role:kasir'])->name('pos.officer.')->group(function () {
    Route::view('/pos', 'pos.index')->name('index');
    Route::view('/riwayat', 'pos.riwayat')->name('riwayat');
});

// Kasir Makanan (F&B) — menjual HANYA produk kategori makanan
Route::middleware(['auth', 'role:kasir_makanan'])->name('kasir.makanan.')->group(function () {
    Route::get('/kasir-makanan', [PageController::class, 'posFood'])->name('index');
    Route::view('/riwayat-makanan', 'pos.riwayat')->name('riwayat');
});

// -------------------------------------------------------------------------
// Check-in Officer
// -------------------------------------------------------------------------
// Role check-in: cukup scanner + jual tiket + pesanan online & antrean
// (permintaan owner — laporan/keuangan khusus admin & kasir; display kiosk
// dipindah ke role kasir). Riwayat check-in dihapus dari role ini.
Route::middleware(['auth', 'role:checkin'])->name('checkin.officer.')->group(function () {
    Route::view('/checkin', 'checkin.scanner')->name('index');
    Route::view('/checkin/tiket', 'checkin.tiket')->name('tiket');
    Route::view('/checkin/pesanan', 'checkin.pesanan')->name('pesanan');
});

// -------------------------------------------------------------------------
// Persiapan Harian — kasir & check-in (bahan/unit sewa per tanggal check-in
// tamu: aula, glamping, alat + agregat add-on — guest datang langsung siap)
// -------------------------------------------------------------------------
Route::middleware(['auth', 'role:kasir,kasir_makanan'])->name('persiapan.')->group(function () {
    Route::view('/persiapan', 'persiapan')->name('index');
});

// -------------------------------------------------------------------------
// Pengeluaran versi kasir (makanan & minuman) — belanja bahan dicatat oleh
// kasir yang belanja (user_id = pembuat, foto nota opsional); admin memantau
// lewat halaman Keuangan. Masing-masing kasir melihat belanjaannya sendiri.
// -------------------------------------------------------------------------
Route::middleware(['auth', 'role:kasir,kasir_makanan'])->name('kasir.pengeluaran.')->group(function () {
    Route::get('/pengeluaran', [KasirExpenseController::class, 'index'])->name('index');
    Route::post('/pengeluaran', [KasirExpenseController::class, 'store'])->name('store');
});

// -------------------------------------------------------------------------
// Verifikasi pembayaran oleh kasir utama — antrean bukti transfer; memakai
// PaymentService yang sama dengan admin (audit channel kasir_web) sehingga
// jejak & notifikasi guest identik.
// -------------------------------------------------------------------------
Route::middleware(['auth', 'role:kasir'])->name('kasir.verifikasi.')->group(function () {
    Route::get('/verifikasi', [KasirVerificationController::class, 'index'])->name('index');
    Route::put('/verifikasi/{reservation}/verify', [KasirVerificationController::class, 'verify'])->name('verify');
    Route::put('/verifikasi/{reservation}/reject', [KasirVerificationController::class, 'reject'])->name('reject');
});

// -------------------------------------------------------------------------
// Notifikasi in-app navbar staf (dipoll 60 dtk): verifikasi menunggu +
// kedatangan hari ini.
// -------------------------------------------------------------------------
Route::middleware(['auth', 'role:kasir,kasir_makanan'])->name('staff.notifications.')->group(function () {
    Route::get('/staff-notifications', [StaffNotificationController::class, 'index'])->name('index');
});

// -------------------------------------------------------------------------
// Display kiosk — role kasir (dipindah dari check-in atas permintaan owner;
// halaman TIDAK dihapus, isinya angka pesanan/antrean — bukan pendapatan)
// -------------------------------------------------------------------------
Route::middleware(['auth', 'role:kasir'])->name('display.kiosk.')->group(function () {
    Route::view('/checkin/display', 'checkin.display')->name('index');
});

// Display kiosk kasir makanan & minuman (nomor antrean auto-update polling).
Route::middleware(['auth', 'role:kasir,kasir_makanan'])->name('display.food.')->group(function () {
    Route::view('/display-makanan', 'display.food')->name('index');
});

// CMS publik — artikel & galeri destinasi (konten editorial).
Route::get('/artikel', [ArticleController::class, 'index'])->name('artikel.index');
Route::get('/artikel/{slug}', [ArticleController::class, 'show'])->name('artikel.show');
Route::get('/galeri', [GalleryController::class, 'index'])->name('galeri.index');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// CMS admin — role admin & role konten (terpisah dari logika transaksi).
Route::middleware(['auth', 'role:admin,konten'])->prefix('cms')->name('cms.')->group(function () {
    Route::get('/', [CmsDashboardController::class, 'index'])->name('dashboard');
    Route::get('/artikel', [ArticleAdminController::class, 'index'])->name('articles.index');
    Route::post('/artikel', [ArticleAdminController::class, 'store'])->name('articles.store');
    Route::put('/artikel/{article}', [ArticleAdminController::class, 'update'])->name('articles.update');
    Route::delete('/artikel/{article}', [ArticleAdminController::class, 'destroy'])->name('articles.destroy');
    Route::delete('/artikel/{article}/images/{image}', [ArticleAdminController::class, 'destroyImage'])->name('articles.images.destroy');
    Route::get('/galeri', [GalleryAdminController::class, 'index'])->name('gallery.index');
    Route::post('/galeri', [GalleryAdminController::class, 'store'])->name('gallery.store');
    Route::put('/galeri/{galleryItem}', [GalleryAdminController::class, 'update'])->name('gallery.update');
    Route::put('/galeri/{galleryItem}/move', [GalleryAdminController::class, 'move'])->name('gallery.move');
    Route::delete('/galeri/{galleryItem}', [GalleryAdminController::class, 'destroy'])->name('gallery.destroy');
    Route::get('/pengaturan', [CmsSettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/pengaturan', [CmsSettingsController::class, 'update'])->name('settings.update');
});

// -------------------------------------------------------------------------
// Guest — Order Status
// -------------------------------------------------------------------------
// Halaman produk publik — tujuan pindai QR label produk (UMKM/suvenir/dll).
Route::get('/produk/{product}', [PageController::class, 'product'])
    ->middleware('throttle:30,1')
    ->name('product.show');

Route::view('/status', 'guest.status-search')->name('status.search');
Route::post('/status', GuestStatusController::class)
    ->middleware('throttle:30,1')
    ->name('status.show');
Route::post('/status/cancel', GuestCancelController::class)
    ->middleware('throttle:10,1')
    ->name('status.cancel');
Route::post('/status/reschedule', GuestRescheduleController::class)
    ->middleware('throttle:10,1')
    ->name('status.reschedule');
Route::post('/review', GuestReviewController::class)
    ->middleware('throttle:10,1')
    ->name('review.store');
Route::get('/e-ticket/{hash}/qr.png', GuestETicketController::class)
    ->name('e-ticket.qr')
    ->where('hash', '[a-f0-9]{64}');

// Fallback file /storage/* jika symlink public/storage tidak tersedia (hosting menonaktifkan symlink()).
Route::get('/storage/{path}', StorageFallbackController::class)
    ->where('path', '.*')
    ->name('storage.fallback');
