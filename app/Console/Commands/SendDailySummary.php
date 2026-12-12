<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Models\PosTransaction;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\Setting;
use App\Services\TelegramBotService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SendDailySummary extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reports:send-daily-summary';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim rekap penjualan harian (online + POS per metode) ke Telegram admin';

    /**
     * Execute the console command.
     */
    public function handle(TelegramBotService $telegram): int
    {
        try {
            // Health check: skip silently jika database tidak tersedia
            \DB::connection()->getPdo();
        } catch (\Exception $e) {
            $this->warn('Database tidak tersedia: '.$e->getMessage());

            return self::SUCCESS;
        }

        $message = $this->buildMessage();

        $this->info($message);

        if (! $telegram->isConfigured()) {
            $this->warn('Telegram belum dikonfigurasi — rekap hanya dicetak.');

            return self::SUCCESS;
        }

        $telegram->sendMessage($message);
        $this->info('Rekap harian terkirim via Telegram.');

        return self::SUCCESS;
    }

    /**
     * Teks rekap harian (parse HTML Telegram) — dipakai command terjadwal
     * maupun perintah /laporan di bot (sumber tunggal, tanpa duplikasi).
     */
    public function buildMessage(): string
    {
        $todayJakarta = now('Asia/Jakarta')->toDateString();
        $startAt = Carbon::parse($todayJakarta.' 00:00:00', 'Asia/Jakarta')->utc();
        $endAt = Carbon::parse($todayJakarta.' 23:59:59', 'Asia/Jakarta')->utc();

        // Reservasi online hari ini per status (pemasukan baru di pipeline).
        $reservationsByStatus = Reservation::query()
            ->whereBetween('created_at', [$startAt, $endAt])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $onlineCreated = $reservationsByStatus->sum();

        // Pemasukan online terverifikasi hari ini — di-breakdown per kanal
        // (sumber sama dengan ReportController: provider/method di payments).
        $verifiedPayments = Payment::query()
            ->join('reservations', 'reservations.id', '=', 'payments.reservation_id')
            ->where('payments.status', 'verified')
            ->whereBetween('payments.verified_at', [$startAt, $endAt])
            ->get(['payments.provider', 'payments.method', 'reservations.total_price']);

        $onlineChannels = ['midtrans' => ['count' => 0, 'amount' => 0.0], 'manual' => ['count' => 0, 'amount' => 0.0], 'other' => ['count' => 0, 'amount' => 0.0]];
        foreach ($verifiedPayments as $payment) {
            $channel = $payment->provider === 'midtrans'
                ? 'midtrans'
                : ($payment->provider === null && $payment->method === 'manual_transfer' ? 'manual' : 'other');
            $onlineChannels[$channel]['count']++;
            $onlineChannels[$channel]['amount'] += (float) $payment->total_price;
        }
        $onlineRevenue = (float) $verifiedPayments->sum('total_price');

        // Transaksi POS hari ini per metode pembayaran.
        $posByMethod = PosTransaction::query()
            ->whereBetween('created_at', [$startAt, $endAt])
            ->selectRaw('payment_method, COUNT(*) as total, SUM(total_amount) as amount')
            ->groupBy('payment_method')
            ->get();

        // Pendapatan offline per kasir (role ditampilkan supaya jelas).
        $posByCashier = PosTransaction::query()
            ->whereBetween('created_at', [$startAt, $endAt])
            ->with('user:id,name,role')
            ->selectRaw('user_id, COUNT(*) as total, SUM(total_amount) as amount')
            ->groupBy('user_id')
            ->orderByDesc('amount')
            ->get();

        $posCount = (int) $posByMethod->sum('total');
        $posRevenue = (float) $posByMethod->sum('amount');

        // Ringkasan produk: jumlah lengkap & indikator stok/kedaluwarsa.
        $productCount = Product::count();
        $threshold = Setting::lowStockThreshold();
        $lowStockCount = Product::query()->where('stock', '<=', $threshold)->count();
        $expiringCount = Product::query()
            ->whereNotNull('expired_date')
            ->whereDate('expired_date', '<=', now('Asia/Jakarta')->addDays(3)->toDateString())
            ->count();
        $byCategory = Product::query()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->orderBy('category')
            ->pluck('total', 'category');

        // Total bulan ini & keseluruhan — basis SAMA dengan laporan admin:
        // reservations.created_at + REVENUE_STATUSES (bukan payments.verified_at).
        $monthStart = now('Asia/Jakarta')->startOfMonth();
        $monthStartUtc = $monthStart->copy()->utc();
        $monthEndUtc = $monthStart->copy()->endOfMonth()->utc();

        $monthlyReservations = Reservation::query()
            ->whereIn('status', Reservation::REVENUE_STATUSES)
            ->whereBetween('created_at', [$monthStartUtc, $monthEndUtc])
            ->get(['total_price']);
        $monthlyOnline = (float) $monthlyReservations->sum('total_price');
        $monthlyOnlineCount = $monthlyReservations->count();

        $monthlyPos = PosTransaction::query()
            ->with('user:id,name,role')
            ->whereBetween('created_at', [$monthStartUtc, $monthEndUtc])
            ->get(['id', 'user_id', 'total_amount', 'payment_method']);
        $monthlyPosRevenue = (float) $monthlyPos->sum('total_amount');
        $monthlyPosCount = $monthlyPos->count();
        $monthlyPosByMethod = $monthlyPos->groupBy('payment_method')
            ->map(fn ($rows, $method): array => ['count' => $rows->count(), 'amount' => (float) $rows->sum('total_amount')]);
        $monthlyPosByCashier = $monthlyPos->groupBy('user_id')
            ->map(function ($rows, $userId): array {
                $user = $rows->first()?->user;

                return [
                    'name' => $user?->name ?? 'Kasir #'.$userId,
                    'role' => $user?->role,
                    'count' => $rows->count(),
                    'amount' => (float) $rows->sum('total_amount'),
                ];
            })
            ->sortByDesc('amount');

        $allOnlineQuery = Reservation::query()->whereIn('status', Reservation::REVENUE_STATUSES);
        $allOnline = (float) (clone $allOnlineQuery)->sum('total_price');
        $allOnlineCount = (clone $allOnlineQuery)->count();
        $allPos = (float) PosTransaction::sum('total_amount');
        $allPosCount = PosTransaction::count();

        $rp = fn ($value): string => 'Rp '.number_format((float) $value, 0, ',', '.');
        $roleLabel = fn (?string $role): string => match ($role) {
            'kasir' => 'Kasir',
            'kasir_makanan' => 'Kasir F&B',
            'checkin' => 'Check-in',
            'admin' => 'Admin',
            default => $role ?? '-',
        };

        $lines = [];

        $lines[] = '🌐 <b>Reservasi online dibuat hari ini: '.$onlineCreated.'</b>';
        foreach (['pending', 'waiting_verification', 'paid', 'confirmed', 'cancelled'] as $status) {
            if (($reservationsByStatus[$status] ?? 0) > 0) {
                $lines[] = '   • '.$status.': '.$reservationsByStatus[$status];
            }
        }

        $lines[] = '';
        $lines[] = '💰 <b>PENDAPATAN ONLINE: '.$rp($onlineRevenue).'</b>';
        $channelLabels = [
            'midtrans' => 'Midtrans (otomatis)',
            'manual' => 'Transfer manual (verifikasi admin)',
            'other' => 'Lainnya',
        ];
        foreach ($onlineChannels as $key => $channel) {
            if ($channel['count'] > 0) {
                $lines[] = '   • '.$channelLabels[$key].': '.$channel['count'].' trx — '.$rp($channel['amount']);
            }
        }

        $lines[] = '';
        $lines[] = '🧾 <b>PENDAPATAN OFFLINE / POS: '.$rp($posRevenue).' ('.$posCount.' trx)</b>';
        foreach ($posByMethod as $row) {
            $lines[] = '   • '.$row->payment_method.': '.$row->total.' trx — '.$rp($row->amount);
        }

        if ($posByCashier->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '👥 <b>PER KASIR</b>';
            foreach ($posByCashier as $row) {
                $name = $row->user?->name ?? 'Kasir #'.$row->user_id;
                $lines[] = '   • '.$name.' ('.$roleLabel($row->user?->role).'): '.$row->total.' trx — '.$rp($row->amount);
            }
        }

        $lines[] = '';
        $lines[] = '📦 <b>PRODUK: '.$productCount.' item</b>';
        $categoryParts = $byCategory->map(fn ($total, string $category): string => $category.' '.$total)->implode(' · ');
        if ($categoryParts !== '') {
            $lines[] = '   • Per kategori: '.$categoryParts;
        }
        $lines[] = '   • Stok ≤ '.$threshold.': '.$lowStockCount.' item';
        $lines[] = '   • Expired ≤ 3 hari: '.$expiringCount.' item';

        $lines[] = '';
        $lines[] = '📅 <b>BULAN INI — '.$monthStart->translatedFormat('F Y').'</b>';
        $lines[] = '   • Online (order dibuat): '.$monthlyOnlineCount.' order — '.$rp($monthlyOnline);
        $lines[] = '   • Offline / POS: '.$monthlyPosCount.' trx — '.$rp($monthlyPosRevenue);
        foreach ($monthlyPosByMethod as $method => $row) {
            $lines[] = '     - '.$method.': '.$row['count'].' trx — '.$rp($row['amount']);
        }
        foreach ($monthlyPosByCashier as $row) {
            $lines[] = '     - '.$row['name'].' ('.$roleLabel($row['role']).'): '.$row['count'].' trx — '.$rp($row['amount']);
        }
        $lines[] = '   • <b>Total bulan ini: '.$rp($monthlyOnline + $monthlyPosRevenue).'</b>';

        $lines[] = '';
        $lines[] = '🏦 <b>KESELURUHAN</b>';
        $lines[] = '   • Online: '.$allOnlineCount.' order — '.$rp($allOnline);
        $lines[] = '   • Offline / POS: '.$allPosCount.' trx — '.$rp($allPos);
        $lines[] = '   • <b>Total: '.$rp($allOnline + $allPos).'</b>';

        $lines[] = '';
        $lines[] = '📊 <b>TOTAL HARI INI: '.$rp($onlineRevenue + $posRevenue).'</b>';

        $message = '📈 <b>REKAP HARIAN — '.Carbon::parse($todayJakarta)->translatedFormat('d F Y')."</b>\n\n".implode("\n", $lines);

        // Batas pesan Telegram 4096 karakter.
        return mb_strlen($message) > 4000 ? mb_substr($message, 0, 3900).'…' : $message;
    }
}
