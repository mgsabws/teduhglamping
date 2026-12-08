<?php

namespace App\Services;

use App\Models\Reservation;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Notifikasi WhatsApp ke tamu saat status reservasi berubah secara signifikan
 * (pembayaran ditolak, order kedaluwarsa) — agar tamu tidak menebak-nebak
 * mengapa order tersebut hilang. Fire-and-forget: kegagalan kirim hanya dicatat log
 * dan tidak membatalkan alur utama (pembatalan/reject sudah terjadi).
 */
class ReservationStatusNotifier
{
    public function __construct(protected ETicketWhatsappService $whatsapp) {}

    /**
     * Pembayaran ditolak admin (bukti tidak valid) → reservasi dibatalkan.
     */
    public function notifyPaymentRejected(Reservation $reservation): void
    {
        $name = $reservation->visitor?->name ?? 'Tamu';

        $message = "❌ *PEMBAYARAN DITOLAK — SIRESTEDUH*\n\n"
            ."Halo {$name}! Mohon maaf, pembayaran untuk order *{$reservation->order_code}* tidak dapat kami setujui.\n\n"
            ."Order ini dibatalkan dan slot telah dilepas kembali.\n\n"
            ."• Jika Anda sudah transfer: balas pesan ini dan sertakan bukti transfer agar kami dapat memeriksa/refund.\n"
            ."• Ingin memesan ulang: buat pesanan baru di situs SIRESTEDUH.\n\n"
            .'Terima kasih atas pengertiannya 🙏';

        $this->send($reservation, $message);
    }

    /**
     * Konfirmasi sesaat setelah booking dibuat (sebelum verifikasi) — guest
     * tidak buta menunggu: kode order + item + total + langkah pembayaran.
     */
    public function notifyBookingCreated(Reservation $reservation): void
    {
        $name = $reservation->visitor?->name ?? 'Tamu';
        $item = $reservation->unit?->name
            ?? $reservation->package_name
            ?? 'Tiket / produk pilihan';
        $payUrl = url('/pembayaran/'.$reservation->order_code);

        $message = "✅ *PESANAN DITERIMA — SIRESTEDUH*\n\n"
            ."Halo {$name}! Pesanan Anda sudah kami terima.\n\n"
            ."• Kode order: *{$reservation->order_code}*\n"
            ."• Item: {$item}\n"
            .'• Total: Rp '.number_format((float) $reservation->total_price, 0, ',', '.')."\n\n"
            ."Langkah selanjutnya:\n"
            ."1. Buka halaman pembayaran: {$payUrl}\n"
            ."2. Bayar via QRIS/VA otomatis, atau transfer manual lalu unggah bukti.\n"
            ."3. E-ticket QR dikirim ke WhatsApp ini setelah pembayaran terverifikasi.\n\n"
            .'Sampai jumpa di Wisata Teduh! 🌿';

        $this->send($reservation, $message);
    }

    /**
     * Order kedaluwarsa & dibatalkan otomatis.
     *
     * @param  string  $kind  'unpaid' (pending lewat batas) | 'unverified' (bukti menunggu verifikasi lewat 24 jam)
     */
    public function notifyExpired(Reservation $reservation, string $kind): void
    {
        $name = $reservation->visitor?->name ?? 'Tamu';

        if ($kind === 'unverified') {
            $message = "⏰ *VERIFIKASI KEDALUWARSA — SIRESTEDUH*\n\n"
                ."Halo {$name}! Bukti pembayaran order *{$reservation->order_code}* belum diverifikasi dalam 24 jam, "
                ."sehingga order dibatalkan otomatis dan slot dilepas.\n\n"
                ."• Sudah transfer & ingin diproses: hubungi kami (balas pesan ini) dengan bukti transfer.\n"
                ."• Atau buat pesanan baru di situs SIRESTEDUH.\n\n"
                .'Terima kasih 🙏';
        } else {
            $message = "⏰ *PESANAN KEDALUWARSA — SIRESTEDUH*\n\n"
                ."Halo {$name}! Order *{$reservation->order_code}* dibatalkan otomatis karena belum dibayar "
                ."dalam batas waktu.\n\n"
                .'Slot telah dilepas. Ingin memesan lagi? Kunjungi situs SIRESTEDUH dan selesaikan pembayaran '
                .'segera setelah membuat pesanan ya.\n\n'
                .'Terima kasih 🙏';
        }

        $this->send($reservation, $message);
    }

    /**
     * Undangan ulasan setelah kunjungan selesai (auto check-out) — menutup
     * loop pengalaman: tamu yang sudah datang diajak memberi rating.
     */
    public function notifyReviewInvite(Reservation $reservation): void
    {
        $name = $reservation->visitor?->name ?? 'Tamu';
        $statusUrl = route('status.search');

        $message = "🌟 *TERIMA KASIH SUDAH BERKUNJUNG — SIRESTEDUH*\n\n"
            ."Halo {$name}! Semoga waktu di Wisata Teduh menyenangkan 🏕️\n\n"
            ."Punya sedikit waktu? Ceritakan pengalamanmu lewat *ulasan bintang 1–5*:\n"
            ."1. Buka halaman Status Reservasi: {$statusUrl}\n"
            ."2. Masukkan order code *{$reservation->order_code}*\n"
            ."3. Pilih bintang & tulis pesan (opsional)\n\n"
            .'Masukanmu membantu BUMDes Wisata Teduh berkembang 🙏';

        $this->send($reservation, $message);
    }

    protected function send(Reservation $reservation, string $message): void
    {
        try {
            $this->whatsapp->sendText($reservation, $message);
        } catch (Throwable $e) {
            Log::warning('Notifikasi WA status reservasi gagal', [
                'order_code' => $reservation->order_code,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
