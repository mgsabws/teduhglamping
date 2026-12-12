<?php

namespace App\Console\Commands;

use App\Models\Visitor;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * Privasi data pengunjung (keputusan owner): data pribadi tamu dari pembelian
 * online TANPA TIDAK tersimpan permanen sebelum pembayaran terverifikasi.
 *
 * - Pesanan pending tanpa bukti pembayaran: PII hanya sementara, maksimal
 *   N menit (default 5) — setelah itu nama/HP/email dihapus dari database
 *   (pesanan tetap ada sebagai catatan anonim untuk statistik).
 * - Bukti sudah diunggah (waiting_verification) atau sudah verified: data
 *   DIPERTAHANKAN — verifikasi & pengiriman e-ticket WhatsApp membutuhkannya.
 * - Tamu hanya dipurge bila SEMUA reservasinya berstatus purgeable (satu
 *   reservasi masih hidup/verified → data utuh).
 */
class PurgeUnverifiedVisitorData extends Command
{
    protected $signature = 'visitors:purge-unverified {--minutes=5 : Umur maksimum (menit) pesanan pending tanpa bukti sebelum PII dihapus}';

    protected $description = 'Hapus PII tamu (nama/HP/email/KTP) dari pesanan pending tanpa bukti pembayaran yang umurnya melewati batas — privasi sebelum verifikasi';

    public const ANON_NAME = 'Tamu (data dihapus)';

    public function handle(): int
    {
        try {
            // Health check: skip silently jika database tidak tersedia
            \DB::connection()->getPdo();
        } catch (\Exception $e) {
            $this->warn('Database tidak tersedia: '.$e->getMessage());

            return self::SUCCESS;
        }

        $minutes = max(1, (int) $this->option('minutes'));
        $cutoff = now()->subMinutes($minutes);

        // Purgeable = pending + umurnya lewat cutoff + TIDAK ada pembayaran
        // dengan bukti terunggah.
        $purgeable = fn (Builder $q): Builder => $q
            ->where('status', 'pending')
            ->where('created_at', '<', $cutoff)
            ->whereDoesntHave('payment', fn ($p) => $p->whereNotNull('proof_image'));

        $visitors = Visitor::query()
            ->with('reservations')
            ->whereHas('reservations', $purgeable)
            ->whereDoesntHave('reservations', fn (Builder $q) => $q->where(
                fn (Builder $inner): Builder => $inner
                    ->where('status', '!=', 'pending')
                    ->orWhere('created_at', '>=', $cutoff)
                    ->orWhereHas('payment', fn ($p) => $p->whereNotNull('proof_image'))
            ))
            ->get();

        $purgedVisitors = 0;
        $purgedReservations = 0;

        foreach ($visitors as $visitor) {
            $visitor->update([
                'name' => self::ANON_NAME,
                'whatsapp_number' => '',
                'email' => null,
            ]);

            foreach ($visitor->reservations as $reservation) {
                $reservation->update([
                    'ktp_number' => null,
                    'ktp_name' => null,
                    'marriage_certificate_number' => null,
                    'marriage_date' => null,
                ]);
                $purgedReservations++;
            }

            $purgedVisitors++;
        }

        if ($purgedVisitors > 0) {
            AuditLogger::log(
                'visitor.purged_unverified',
                "PII {$purgedVisitors} tamu ({$purgedReservations} pesanan pending tanpa bukti) dihapus dari database — privasi sebelum verifikasi (batas {$minutes} menit)",
                null,
                ['visitors' => $purgedVisitors, 'reservations' => $purgedReservations, 'limit_minutes' => $minutes],
            );

            $this->info("PII {$purgedVisitors} tamu dihapus ({$purgedReservations} pesanan anonim).");
        } else {
            $this->info('Tidak ada PII kedaluwarsa yang perlu dihapus.');
        }

        return self::SUCCESS;
    }
}
