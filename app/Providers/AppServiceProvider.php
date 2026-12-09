<?php

namespace App\Providers;

use App\Models\Setting;
use App\Models\User;
use App\Services\ScheduleFailureNotifier;
use App\Services\StaffNotificationService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Deteksi N+1 sejak dini di dev/test — produksi tetap longgar
        // (perilaku runtime tidak berubah, hanya guard pengembangan).
        Model::preventLazyLoading(! app()->isProduction());

        // Alert Telegram saat command terjadwal GAGAL (dedup 1/command/jam di
        // ScheduleFailureNotifier) — kegagalan senyap seperti bug ENUM
        // auto-checkout tidak lagi lewat tanpa diketahui owner.
        Event::listen(ScheduledTaskFailed::class, function (ScheduledTaskFailed $event): void {
            app(ScheduleFailureNotifier::class)->notify($event->task->command);
        });

        // Paksa semua URL yang di-generate memakai HTTPS.
        // Diperlukan karena cloudflared meneruskan request ke origin via HTTP.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        View::composer('layouts.admin', function ($view): void {
            $view->with('maintenanceEnabled', Setting::maintenanceEnabled());
        });

        // Jam operasional untuk footer semua halaman publik — query di luar
        // Blade, satu sumber (Setting). Kartu jam beranda menerimanya dari
        // PageController (data child view).
        View::composer('layouts.app', function ($view): void {
            $view->with('openingHours', Setting::openingHours());

            // Tautan media sosial resmi (CMS → Pengaturan) untuk footer
            // publik — query di luar Blade, satu sumber (Setting). Kartu
            // kontak beranda menerimanya dari PageController (data child view).
            $view->with('socialLinks', Setting::socialLinks());

            // Badge bel notifikasi staff SERVER-RENDERED di setiap page load
            // (shell kasir) — benar seketika termasuk redirect setelah
            // verifikasi; polling JS hanya untuk pembaruan live antar-tab.
            $user = auth()->user();

            if ($user !== null && in_array($user->role, [User::ROLE_KASIR, User::ROLE_KASIR_MAKANAN], true)) {
                $view->with('staffNotifSummary', app(StaffNotificationService::class)->summary());
            }
        });

        RateLimiter::for('reservations-store', function (Request $request): array {
            $ip = (string) $request->ip();

            return [
                Limit::perMinute(3)->by($ip)->response(function () {
                    return response()->json([
                        'success' => false,
                        'message' => 'Terlalu banyak percobaan pemesanan dari perangkat/jaringan ini. Tunggu sebentar lalu coba lagi.',
                    ], 429);
                }),
                Limit::perHour(15)->by($ip)->response(function () {
                    return response()->json([
                        'success' => false,
                        'message' => 'Batas pemesanan dari perangkat/jaringan ini tercapai. Silakan coba lagi nanti.',
                    ], 429);
                }),
            ];
        });

        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower(trim((string) $request->input('email')));
            $key = $email.'|'.$request->ip();

            return Limit::perMinute(5)->by($key)->response(function () {
                return back()->withErrors([
                    'email' => 'Terlalu banyak percobaan login. Coba lagi dalam beberapa saat.',
                ])->onlyInput('email');
            });
        });

        // Limiter setara 'login' (web) untuk endpoint login API Bearer —
        // membatasi brute-force per akun+IP, bukan hanya per IP.
        RateLimiter::for('api-login', function (Request $request) {
            $email = Str::lower(trim((string) $request->input('email')));
            $key = $email.'|'.$request->ip();

            return Limit::perMinute(5)->by($key)->response(function () {
                return response()->json([
                    'success' => false,
                    'message' => 'Terlalu banyak percobaan login. Coba lagi dalam beberapa saat.',
                ], 429);
            });
        });
    }
}
