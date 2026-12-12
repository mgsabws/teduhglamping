<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\ActivityController;
use App\Http\Controllers\Api\Admin\AulaPackageController;
use App\Http\Controllers\Api\Admin\BankSettingsController;
use App\Http\Controllers\Api\Admin\CredentialsController;
use App\Http\Controllers\Api\Admin\ETicketSendController;
use App\Http\Controllers\Api\Admin\GlampingPackageController;
use App\Http\Controllers\Api\Admin\GlobalSearchController;
use App\Http\Controllers\Api\Admin\ImageController;
use App\Http\Controllers\Api\Admin\LogController;
use App\Http\Controllers\Api\Admin\MaintenanceController;
use App\Http\Controllers\Api\Admin\OpeningHoursController;
use App\Http\Controllers\Api\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Api\Admin\QrisImageController;
use App\Http\Controllers\Api\Admin\ReportController;
use App\Http\Controllers\Api\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\Api\Admin\TransactionVoidController;
use App\Http\Controllers\Api\Admin\UnitController as AdminUnitController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\AdminNotificationController;
use App\Http\Controllers\Api\AdminPaymentController;
use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\ChatbotController;
use App\Http\Controllers\Api\ChatbotSpeakController;
use App\Http\Controllers\Api\CheckInController;
use App\Http\Controllers\Api\DisplayFoodController;
use App\Http\Controllers\Api\MidtransController;
use App\Http\Controllers\Api\PaymentUploadController;
use App\Http\Controllers\Api\PosController;
use App\Http\Controllers\Api\PosHoldController;
use App\Http\Controllers\Api\PosNotificationController;
use App\Http\Controllers\Api\PosShiftController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\TelegramWebhookController;
use App\Http\Controllers\Api\TokenController;
use App\Http\Controllers\Api\UnitController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Rate limiting via middleware inline (60/mnt public API, 10/mnt check-in) sesuai kebutuhan.

// Module 0 — External API auth (Sanctum Bearer tokens)
// throttle:10,1 per IP + throttle:api-login per akun+IP (anti brute-force).
// Health check ringan untuk uptime monitor (UptimeRobot/cron ping) —
// tidak membocorkan rahasia; status degraded bila database mati.
Route::get('/health', function () {
    $dbOk = true;

    try {
        DB::connection()->getPdo();
    } catch (Throwable) {
        $dbOk = false;
    }

    return response()->json([
        'status' => $dbOk ? 'ok' : 'degraded',
        'app' => config('app.name'),
        'time' => now('Asia/Jakarta')->toIso8601String(),
        'db' => $dbOk,
    ], $dbOk ? 200 : 503);
})->middleware('throttle:60,1')->name('api.health');

// Data display kasir makanan (kiosk): nomor antrean F&B + hitungan online/offline.
Route::middleware(['auth', 'role:kasir,kasir_makanan', 'web'])->get('/display-makanan', [DisplayFoodController::class, 'index'])->name('api.display-food');

Route::middleware('throttle:10,1')->group(function (): void {
    Route::post('/auth/login', [TokenController::class, 'login'])
        ->middleware('throttle:api-login')
        ->name('api.auth.login');
});
Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/auth/me', [TokenController::class, 'me'])->name('api.auth.me');
    Route::post('/auth/logout', [TokenController::class, 'logout'])->name('api.auth.logout');
});

// Telegram webhook (no auth; protected by secret token header)
Route::post('/telegram/webhook', [TelegramWebhookController::class, 'handle'])
    ->name('api.telegram.webhook')
    ->middleware('throttle:60,1');

// Module 1 — Public availability (rate limited)
Route::middleware('throttle:60,1')->group(function (): void {
    Route::get('/units', [UnitController::class, 'index'])->name('api.units.index');
    Route::get('/tickets', [UnitController::class, 'tickets'])->name('api.tickets.index');
    Route::get('/glamping-packages', [UnitController::class, 'glampingPackages'])->name('api.glamping-packages.index');
    Route::get('/aula-packages', [UnitController::class, 'aulaPackages'])->name('api.aula-packages.index');
    Route::get('/availability', [AvailabilityController::class, 'index'])->name('api.availability.index');
    Route::get('/availability-calendar', [AvailabilityController::class, 'calendar'])->name('api.availability.calendar');
    Route::get('/products', [ProductController::class, 'index'])->name('api.products.index');
    Route::post('/reservations', [ReservationController::class, 'store'])
        ->name('api.reservations.store')
        ->middleware('throttle:reservations-store');
    Route::post('/chat', [ChatbotController::class, 'ask'])
        ->name('api.chatbot.ask')
        ->middleware('throttle:15,1');

    // Suara AI untuk Teduh Bot (Gemini TTS) — lebih ketat karena mahal kuota
    Route::post('/chat/speak', [ChatbotSpeakController::class, 'speak'])
        ->name('api.chatbot.speak')
        ->middleware('throttle:10,1');
    Route::get('/reservations/{orderCode}/payment', [PaymentUploadController::class, 'show'])
        ->name('api.payments.show');
    Route::post('/payments/upload', [PaymentUploadController::class, 'store'])->name('api.payments.upload');
    Route::post('/payments/midtrans/create', [MidtransController::class, 'create'])->name('api.payments.midtrans.create');
});

Route::post('/payments/midtrans/notification', [MidtransController::class, 'notification'])
    ->name('api.payments.midtrans.notification')
    ->middleware('throttle:60,1');

// Module 7 — Admin API
// Catatan: enforcement 2FA hanya di grup admin WEB (panel Blade). API admin
// tidak diblokir lagi — control utamanya adalah tantangan 2FA saat login;
// backend API bergantung pada sesi yang sudah terautentikasi.
Route::middleware(['auth', 'role:admin', 'web'])->prefix('admin')->group(function (): void {
    // Dashboard & stats
    Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('api.admin.notifications');
    Route::get('/dashboard-analytics', [DashboardController::class, 'analytics'])->name('api.admin.dashboard.analytics');

    // Global search (command palette admin)
    Route::get('/search', [GlobalSearchController::class, 'index'])->name('api.admin.search');

    // Payment verification
    Route::get('/reservations/pending', [AdminReservationController::class, 'pending'])->name('api.admin.reservations.pending');
    Route::match(['post', 'put'], '/verify/{id}', [AdminPaymentController::class, 'verify'])->name('api.admin.verify');

    // Reports (unified)
    Route::get('/reports', [ReportController::class, 'index'])->name('api.admin.reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('api.admin.reports.export');
    Route::delete('/transactions/{source}/{transactionId}', TransactionVoidController::class)
        ->whereIn('source', ['online', 'pos'])
        ->name('api.admin.transactions.void');

    // E-ticket (manual send / re-send)
    Route::post('/eticket/send/{reservation}', [ETicketSendController::class, 'send'])->name('api.admin.eticket.send');

    // Maintenance mode toggle
    Route::get('/maintenance', [MaintenanceController::class, 'show'])->name('api.admin.maintenance.show');
    Route::put('/maintenance', [MaintenanceController::class, 'update'])->name('api.admin.maintenance.update');

    // Gambar QRIS statis kasir
    Route::get('/settings/qris', [QrisImageController::class, 'show'])->name('api.admin.settings.qris.show');
    Route::post('/settings/qris', [QrisImageController::class, 'store'])->name('api.admin.settings.qris.store');
    Route::delete('/settings/qris', [QrisImageController::class, 'destroy'])->name('api.admin.settings.qris.destroy');

    // Jam operasional venue
    Route::get('/settings/opening-hours', [OpeningHoursController::class, 'show'])->name('api.admin.settings.opening-hours.show');
    Route::put('/settings/opening-hours', [OpeningHoursController::class, 'update'])->name('api.admin.settings.opening-hours.update');

    // Credentials (Midtrans, Fonnte, Telegram)
    Route::get('/settings/credentials', [CredentialsController::class, 'show'])->name('api.admin.settings.credentials.show');
    Route::put('/settings/credentials', [CredentialsController::class, 'update'])->name('api.admin.settings.credentials.update');

    // Bank payment settings & manual payment QR
    Route::get('/settings/bank', [BankSettingsController::class, 'show'])->name('api.admin.settings.bank.show');
    Route::put('/settings/bank', [BankSettingsController::class, 'update'])->name('api.admin.settings.bank.update');
    Route::post('/settings/bank/upload-qr', [BankSettingsController::class, 'uploadQr'])->name('api.admin.settings.bank.upload-qr');
    Route::delete('/settings/bank/delete-qr', [BankSettingsController::class, 'deleteQr'])->name('api.admin.settings.bank.delete-qr');

    // Log viewer
    Route::get('/logs', [LogController::class, 'files'])->name('api.admin.logs.files');
    Route::get('/logs/view', [LogController::class, 'view'])->name('api.admin.logs.view');
    Route::post('/logs/clear', [LogController::class, 'clear'])->name('api.admin.logs.clear');
    Route::put('/logs/retention', [LogController::class, 'updateRetention'])->name('api.admin.logs.retention');

    // Activity feed
    Route::get('/activity', [ActivityController::class, 'index'])->name('api.admin.activity.index');
    Route::post('/activity/clear', [ActivityController::class, 'clear'])->name('api.admin.activity.clear');
    Route::put('/activity/retention', [ActivityController::class, 'updateRetention'])->name('api.admin.activity.retention');

    // Master data — units
    Route::get('/units', [AdminUnitController::class, 'index'])->name('api.admin.units.index');
    Route::post('/units', [AdminUnitController::class, 'store'])->name('api.admin.units.store');
    Route::get('/units/{unit}', [AdminUnitController::class, 'show'])->name('api.admin.units.show');
    Route::put('/units/{unit}', [AdminUnitController::class, 'update'])->name('api.admin.units.update');
    Route::delete('/units/{unit}', [AdminUnitController::class, 'destroy'])->name('api.admin.units.destroy');
    Route::patch('/units/{unit}/stock', [AdminUnitController::class, 'stock'])->name('api.admin.units.stock');
    Route::post('/units/{unit}/images', [ImageController::class, 'storeUnit'])->name('api.admin.units.images.store');
    Route::post('/units/{unit}/images/{image}/replace', [ImageController::class, 'replaceUnitImage'])->name('api.admin.units.images.replace');
    Route::delete('/units/{unit}/images/{image}', [ImageController::class, 'destroyUnitImage'])->name('api.admin.units.images.destroy');

    // Glamping & Aula packages (harga per paket/jam)
    Route::get('/glamping-packages', [GlampingPackageController::class, 'index'])->name('api.admin.glamping-packages.index');
    Route::post('/glamping-packages', [GlampingPackageController::class, 'store'])->name('api.admin.glamping-packages.store');
    Route::put('/glamping-packages/{glampingPackage}', [GlampingPackageController::class, 'update'])->name('api.admin.glamping-packages.update');
    Route::delete('/glamping-packages/{glampingPackage}', [GlampingPackageController::class, 'destroy'])->name('api.admin.glamping-packages.destroy');

    Route::get('/aula-packages', [AulaPackageController::class, 'index'])->name('api.admin.aula-packages.index');
    Route::post('/aula-packages', [AulaPackageController::class, 'store'])->name('api.admin.aula-packages.store');
    Route::put('/aula-packages/{aulaPackage}', [AulaPackageController::class, 'update'])->name('api.admin.aula-packages.update');
    Route::delete('/aula-packages/{aulaPackage}', [AulaPackageController::class, 'destroy'])->name('api.admin.aula-packages.destroy');

    // Master data — products
    Route::get('/products', [AdminProductController::class, 'index'])->name('api.admin.products.index');
    Route::post('/products', [AdminProductController::class, 'store'])->name('api.admin.products.store');
    Route::get('/products/export', [AdminProductController::class, 'exportCsv'])->name('api.admin.products.export');
    Route::get('/products/{product}', [AdminProductController::class, 'show'])->name('api.admin.products.show');
    Route::put('/products/{product}', [AdminProductController::class, 'update'])->name('api.admin.products.update');
    Route::post('/products/{product}/barcode', [AdminProductController::class, 'generateBarcode'])->name('api.admin.products.barcode.generate');
    Route::post('/products/{product}/restock', [AdminProductController::class, 'restock'])->name('api.admin.products.restock');
    Route::get('/products/{product}/movements', [AdminProductController::class, 'movements'])->name('api.admin.products.movements');
    // QR label produk (UMKM/suvenir) — PNG stream tujuan /produk/{id}.
    Route::get('/products/{product}/qr', [AdminProductController::class, 'qr'])->name('api.admin.products.qr');
    Route::delete('/products/{product}', [AdminProductController::class, 'destroy'])->name('api.admin.products.destroy');
    Route::patch('/products/{product}/stock', [AdminProductController::class, 'stock'])->name('api.admin.products.stock');
    Route::post('/products/{product}/images', [ImageController::class, 'storeProduct'])->name('api.admin.products.images.store');
    Route::post('/products/{product}/images/{image}/replace', [ImageController::class, 'replaceProductImage'])->name('api.admin.products.images.replace');
    Route::delete('/products/{product}/images/{image}', [ImageController::class, 'destroyProductImage'])->name('api.admin.products.images.destroy');

    // Staff user management
    Route::get('/users', [UserController::class, 'index'])->name('api.admin.users.index');
    Route::post('/users', [UserController::class, 'store'])->name('api.admin.users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('api.admin.users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('api.admin.users.destroy');
    Route::post('/users/{user}/password', [UserController::class, 'resetPassword'])->name('api.admin.users.password');
    Route::post('/users/{user}/2fa/reset', [UserController::class, 'resetTwoFactor'])->name('api.admin.users.2fa-reset');
});

// The admin CRUD API uses the application's session-based admin guard. Sanctum can
// be substituted here when API tokens are enabled for the deployment.

// POS Officer (kasir & kasir makanan & kasir tiket) — termasuk riwayat pribadi
// Middleware 'web' (pola sama dengan grup admin API): CSRF protection untuk
// endpoint state-changing. Semua fetch di view POS/check-in sudah mengirim
// header X-CSRF-TOKEN.
Route::middleware(['auth:sanctum', 'role:kasir,kasir_makanan,checkin', 'web'])->prefix('pos')->group(function (): void {
    Route::get('/products', [PosController::class, 'products'])->name('api.pos.products');
    Route::get('/units', [PosController::class, 'units'])->name('api.pos.units');
    Route::get('/qris', [PosController::class, 'qrisImage'])->name('api.pos.qris');
    Route::get('/glamping-availability', [PosController::class, 'glampingAvailability'])->name('api.pos.glamping.availability');
    Route::get('/aula-availability', [PosController::class, 'aulaAvailability'])->name('api.pos.aula.availability');
    Route::get('/riwayat', [PosController::class, 'riwayat'])->name('api.pos.riwayat');
    Route::post('/checkout', [PosController::class, 'checkout'])->name('api.pos.checkout');
});

// Notifikasi persiapan pesanan online — khusus kasir utama & kasir makanan
Route::middleware(['auth:sanctum', 'role:kasir,kasir_makanan', 'web'])->prefix('pos')->group(function (): void {
    Route::get('/notifications', [PosNotificationController::class, 'index'])->name('api.pos.notifications');
    Route::post('/notifications/{reservation}/done', [PosNotificationController::class, 'done'])->name('api.pos.notifications.done');
    Route::post('/notifications/{reservation}/taken', [PosNotificationController::class, 'taken'])->name('api.pos.notifications.taken');

    // Buka/tutup kas per shift
    Route::get('/shifts/current', [PosShiftController::class, 'current'])->name('api.pos.shifts.current');
    Route::post('/shifts/open', [PosShiftController::class, 'open'])->name('api.pos.shifts.open');
    Route::post('/shifts/close', [PosShiftController::class, 'close'])->name('api.pos.shifts.close');

    // Pesanan ditahan (hold) per kasir
    Route::get('/holds', [PosHoldController::class, 'index'])->name('api.pos.holds.index');
    Route::post('/holds', [PosHoldController::class, 'store'])->name('api.pos.holds.store');
    Route::delete('/holds/{hold}', [PosHoldController::class, 'destroy'])->name('api.pos.holds.destroy');
});

// Module 6 — QR check-in (rate limited: brute-force protection)
// stats: scanner (check-in) & display kiosk (kasir) — angkanya pesanan/
// antrean, bukan pendapatan.
Route::middleware(['auth:sanctum', 'role:checkin,kasir', 'web'])->prefix('checkin')->group(function (): void {
    Route::get('/stats', [CheckInController::class, 'stats'])->name('api.checkin.stats');
});
Route::middleware(['auth:sanctum', 'role:checkin', 'web'])->prefix('checkin')->group(function (): void {
    Route::post('/validate', [CheckInController::class, 'checkIn'])
        ->name('api.checkin.validate')
        ->middleware('throttle:60,1');
    Route::post('/undo', [CheckInController::class, 'undo'])
        ->name('api.checkin.undo')
        ->middleware('throttle:60,1');
    // Pesanan online & antrean check-in (pengganti today-list — grup status).
    Route::get('/orders', [CheckInController::class, 'orders'])
        ->name('api.checkin.orders')
        ->middleware('throttle:60,1');
});

// Persiapan harian per tanggal — wilayah KASIR (siap unit sewa aula/glamping/
// alat + bahan add-on tanggal check-in tamu; check-in fokus scan & antrean).
Route::middleware(['auth:sanctum', 'role:kasir,kasir_makanan', 'web'])->group(function (): void {
    Route::get('/prep', [CheckInController::class, 'prep'])
        ->name('api.prep.index')
        ->middleware('throttle:60,1');
});
