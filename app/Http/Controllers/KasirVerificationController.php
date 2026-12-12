<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Reservation;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Verifikasi pembayaran oleh KASIR UTAMA — antrean bukti transfer yang
 * diunggah tamu, tombol verifikasi/tolak (dengan alasan) memakai
 * PaymentService yang sama dengan admin (audit channel 'kasir_web'),
 * sehingga semua jejak & notifikasi guest identik. Admin tetap bisa
 * audit/membatalkan lewat halaman administrasinya.
 */
class KasirVerificationController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function index(): View
    {
        // Antrean = bukti terunggah (payment pending + proof) dengan reservasi
        // masih menunggu pembayaran — pola status alur upload produksi.
        $payments = Payment::query()
            ->with(['reservation.visitor', 'reservation.unit', 'reservation.addons.product'])
            ->where('status', 'pending')
            ->whereNotNull('proof_image')
            ->whereHas('reservation', fn ($q) => $q->whereIn('status', ['pending', 'waiting_verification']))
            ->orderBy('updated_at')
            ->get();

        return view('kasir.verification.index', compact('payments'));
    }

    public function verify(Request $request, Reservation $reservation): RedirectResponse
    {
        $result = $this->payments->verify($reservation->id, true, $request, 'kasir_web');

        if ($result['already_processed']) {
            return back()->with('info', 'Pembayaran sudah diproses sebelumnya.');
        }

        return back()->with('success', 'Pembayaran diverifikasi — e-ticket dikirim ke WhatsApp tamu.');
    }

    public function reject(Request $request, Reservation $reservation): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ], [
            'reason.required' => 'Alasan penolakan wajib diisi (dikomunikasikan ke tamu).',
        ]);

        $cancelled = $this->payments->reject($reservation, $request, 'kasir_web', $validated['reason']);

        return back()->with(
            $cancelled ? 'success' : 'info',
            $cancelled
                ? 'Pembayaran ditolak dan reservasi dibatalkan — tamu diberi tahu via WhatsApp.'
                : 'Pembayaran tidak dapat ditolak pada status saat ini.',
        );
    }
}
