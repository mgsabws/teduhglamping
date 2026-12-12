<?php

use App\Http\Middleware\EnsureNotUnderMaintenance;
use App\Http\Middleware\EnsureTwoFactorConfigured;
use App\Http\Middleware\LogActivity;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeaders;
use App\Services\ProductionErrorNotifier;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Percayai header X-Forwarded-* HANYA dari loopback: cloudflared berjalan
        // native di host yang sama dan meneruskan request ke 127.0.0.1:80.
        // ::1 disertakan karena "localhost" bisa resolve ke IPv6 lebih dulu;
        // tanpa itu, request lewat jalur IPv6 akan dianggap HTTP biasa.
        // Trust '*' mengizinkan klien mana pun memalsukan X-Forwarded-For untuk
        // menembus rate limiting berbasis IP dan memalsukan IP di audit log.
        $middleware->trustProxies(at: '127.0.0.1,::1');

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'two-factor' => EnsureTwoFactorConfigured::class,
        ]);

        // Blade + Alpine memanggil API dari origin yang sama; session cookie
        // (SameSite=Lax) dipakai untuk autentikasi API berbasis role.
        //
        // ValidateCsrfToken SENGAJA dikomentari. Aktifkan hanya setelah frontend
        // mengirim header X-XSRF-TOKEN (axios otomatis; fetch() perlu disetel
        // manual). Tanpa itu semua POST/PUT/DELETE ke /api gagal 419.
        $middleware->api(prepend: [
            EncryptCookies::class,
            StartSession::class,
            // ValidateCsrfToken::class,
        ]);

        // Mode maintenance: hanya admin yang boleh akses saat diaktifkan.
        // Append (bukan prepend) agar berjalan SETELAH session dimuat.
        $middleware->web(append: [
            EnsureNotUnderMaintenance::class,
            LogActivity::class,
            SecurityHeaders::class,
        ]);

        $middleware->api(append: [
            EnsureNotUnderMaintenance::class,
            LogActivity::class,
            SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Alert Telegram owner untuk exception produksi (dedup 10 menit per
        // signature di ProductionErrorNotifier) — error 500 tidak lagi senyap.
        $exceptions->reportable(fn (Throwable $e) => app(ProductionErrorNotifier::class)->notify($e));
    })
    ->withSchedule(function (Schedule $schedule): void {
        // Reservasi pending tanpa pembayaran tidak boleh menahan stok selamanya.
        $schedule->command('reservations:expire-pending')->everyMinute();

        // Privasi owner: PII tamu pesanan pending tanpa bukti pembayaran
        // maksimal tersimpan 5 menit — setelah itu nama/HP/email/KTP dihapus.
        $schedule->command('visitors:purge-unverified')->everyMinute();

        // Reservasi yang sudah check-in & lewat waktu check-out → checked_out
        // (rata-rata data okupansi/riwayat tetap rapi; no-show dibiarkan untuk admin).
        $schedule->command('reservations:auto-checkout')->hourly();

        // Notifikasi operasional admin & tamu (Grup A rekomendasi fitur).
        // Stok rendah + kedaluwarsa DIGABUNG jadi satu pesan 08:00 WIB.
        $schedule->command('products:alert-daily')->dailyAt('08:00')->timezone('Asia/Jakarta');
        $schedule->command('reservations:send-checkin-reminders')->dailyAt('19:00')->timezone('Asia/Jakarta');
        $schedule->command('reports:send-daily-summary')->dailyAt('21:00')->timezone('Asia/Jakarta');
        $schedule->command('reservations:alert-pending-verification')->hourly();

        $schedule->command('activity:prune')->dailyAt('03:00')->timezone('Asia/Jakarta');
        $schedule->command('logs:prune')->dailyAt('03:05')->timezone('Asia/Jakarta');
        $schedule->command('sanctum:prune-expired --hours=24')->dailyAt('03:10')->timezone('Asia/Jakarta');
        $schedule->command('cache:prune-expired')->dailyAt('03:15')->timezone('Asia/Jakarta');
        $schedule->command('cache:clear')->cron('0 3 */3 * *')->timezone('Asia/Jakarta');

        // Backup offsite: dump harian (container backup, ~02:00–03:00 WIB)
        // dikirim ke Telegram owner — backup fisik hidup di host yang sama
        // dengan database, arsip eksternal melindungi dari kehilangan VPS.
        $schedule->command('backups:offsite')->dailyAt('05:00')->timezone('Asia/Jakarta');

        // Drill restore bulanan: integritas dump diverifikasi + lapor owner.
        $schedule->command('backups:drill')->monthlyOn(1, '06:00')->timezone('Asia/Jakarta');

        // Notifikasi Telegram owner saat artikel baru tayang (jadwal
        // otomatis tengah malam / publish manual) — anti-dobel per artikel.
        $schedule->command('cms:notify-published')->hourly();

        // Alert brute-force login (audit F2): ≥5 login gagal/10 menit per IP
        // → Telegram owner. Deteksi pasif dari audit log, tiap 5 menit.
        $schedule->command('security:alert-brute-force')->everyFiveMinutes()->timezone('Asia/Jakarta');

        // Failed jobs queue dibersihkan bulanan (retry worker = 3x).
        $schedule->command('queue:prune-failed --hours=720')->monthlyOn(1, '06:10')->timezone('Asia/Jakarta');
    })->create();
