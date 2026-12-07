<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Models\PosTransaction;
use App\Models\Reservation;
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

        // Pemasukan online terverifikasi hari ini (join agregat — total ada di reservations).
        $onlineRevenue = (float) Payment::query()
            ->join('reservations', 'reservations.id', '=', 'payments.reservation_id')
            ->where('payments.status', 'verified')
            ->whereBetween('payments.verified_at', [$startAt, $endAt])
            ->sum('reservations.total_price');

        // Transaksi POS hari ini per metode pembayaran.
        $posByMethod = PosTransaction::query()
            ->whereBetween('created_at', [$startAt, $endAt])
            ->selectRaw('payment_method, COUNT(*) as total, SUM(total_amount) as amount')
            ->groupBy('payment_method')
            ->get();

        $posCount = (int) $posByMethod->sum('total');
        $posRevenue = (float) $posByMethod->sum('amount');

        $lines = [];

        $lines[] = '🌐 <b>Reservasi online dibuat hari ini: '.$onlineCreated.'</b>';
        foreach (['pending', 'waiting_verification', 'paid', 'confirmed', 'cancelled'] as $status) {
            if (($reservationsByStatus[$status] ?? 0) > 0) {
                $lines[] = '   • '.$status.': '.$reservationsByStatus[$status];
            }
        }
        $lines[] = '💰 <b>Pemasukan online terverifikasi: Rp '.number_format($onlineRevenue, 0, ',', '.').'</b>';

        $lines[] = '🧾 <b>POS: '.$posCount.' transaksi — Rp '.number_format($posRevenue, 0, ',', '.').'</b>';
        foreach ($posByMethod as $row) {
            $lines[] = '   • '.$row->payment_method.': '.$row->total.' trx — Rp '.number_format((float) $row->amount, 0, ',', '.');
        }

        $lines[] = '📊 <b>TOTAL HARI INI: Rp '.number_format($onlineRevenue + $posRevenue, 0, ',', '.').'</b>';

        return '📈 <b>REKAP HARIAN — '.Carbon::parse($todayJakarta)->translatedFormat('d F Y')."</b>\n\n".implode("\n", $lines);
    }
}
