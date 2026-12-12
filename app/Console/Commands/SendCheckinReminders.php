<?php

namespace App\Console\Commands;

use App\Models\Reservation;
use App\Services\ETicketWhatsappService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

class SendCheckinReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservations:send-checkin-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim reminder WhatsApp H-1 check-in (reservasi paid/confirmed, sekali per reservasi)';

    /**
     * Execute the console command.
     */
    public function handle(ETicketWhatsappService $whatsapp): int
    {
        try {
            // Health check: skip silently jika database tidak tersedia
            \DB::connection()->getPdo();
        } catch (\Exception $e) {
            $this->warn('Database tidak tersedia: '.$e->getMessage());

            return self::SUCCESS;
        }

        $tomorrow = Carbon::tomorrow('Asia/Jakarta')->toDateString();

        $reservations = Reservation::query()
            ->with(['visitor', 'unit'])
            ->whereIn('status', ['paid', 'confirmed'])
            ->whereDate('check_in_date', $tomorrow)
            ->whereNull('reminder_sent_at')
            ->orderBy('check_in_time')
            ->get();

        if ($reservations->isEmpty()) {
            $this->info("Tidak ada check-in besok ({$tomorrow}) yang belum diingatkan.");

            return self::SUCCESS;
        }

        $sent = 0;
        $failed = 0;

        foreach ($reservations as $reservation) {
            try {
                $whatsapp->sendText($reservation, $this->buildMessage($reservation));
                $reservation->update(['reminder_sent_at' => now()]);
                $sent++;
            } catch (Throwable $e) {
                // Gagal kirim satu nomor tidak membatalkan reminder lainnya.
                $failed++;
                $this->warn("Reminder {$reservation->order_code} gagal: ".$e->getMessage());
            }
        }

        $this->info("Reminder check-in {$tomorrow}: {$sent} terkirim, {$failed} gagal.");

        return self::SUCCESS;
    }

    protected function buildMessage(Reservation $reservation): string
    {
        $visitor = $reservation->visitor;
        $unit = $reservation->package_name
            ?? $reservation->unit?->name
            ?? 'Tiket Masuk';

        $checkInTime = $reservation->check_in_time
            ? substr($reservation->check_in_time, 0, 5)
            : '-';

        return "🔔 <b>PENGINGAT CHECK-IN BESOK — SIRESTEDUH</b>\n\n"
            ."Halo {$visitor?->name}! Penginapan/kunjungan Anda besok:\n\n"
            ."📋 Order: {$reservation->order_code}\n"
            ."🏷️ Unit: {$unit}\n"
            .'📅 Check-in: '.$reservation->check_in_date?->format('d F Y')." pukul {$checkInTime}\n"
            .'📅 Check-out: '.$reservation->check_out_date?->format('d F Y')."\n\n"
            ."🎫 Tunjukkan e-ticket QR di WhatsApp ini saat check-in di pintu masuk.\n"
            .'Terima kasih sudah booking di BUMDes Wisata Teduh! 🙏';
    }
}
