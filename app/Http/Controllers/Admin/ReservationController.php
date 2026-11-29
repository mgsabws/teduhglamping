<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\PaymentService;
use App\Services\ReservationCancellationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function __construct(protected PaymentService $payments)
    {
        //
    }

    public function index(): View
    {
        $reservations = Reservation::with(['visitor', 'unit', 'ticket'])
            ->latest()
            ->paginate(20);

        $stats = Reservation::query()->selectRaw("
            COUNT(*) as total_count,
            SUM(CASE WHEN status IN ('pending', 'waiting_verification') THEN 1 ELSE 0 END) as waiting_count,
            SUM(CASE WHEN status IN ('paid', 'confirmed') THEN 1 ELSE 0 END) as confirmed_count,
            SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_count
        ")->first();

        return view('admin.reservations.index', compact('reservations', 'stats'));
    }

    public function verify(Request $request, Reservation $reservation): RedirectResponse
    {
        $result = $this->payments->verify($reservation->id, false, $request, 'admin_reservations');

        if ($result['already_processed']) {
            return back()->with('info', 'Reservasi sudah diverifikasi.');
        }

        return back()->with('success', 'Reservasi diverifikasi dan E-ticket WhatsApp terkirim.');
    }

    public function cancel(Reservation $reservation, ReservationCancellationService $cancellations): RedirectResponse
    {
        // Stok unit tidak dikembalikan ke kolom stock: ketersediaan unit dihitung
        // dari reservasi aktif. Stok produk tambahan yang dipotong saat pesanan
        // dibuat memang harus dikembalikan oleh service.
        $cancelled = $cancellations->cancel($reservation);

        return back()->with(
            $cancelled ? 'success' : 'info',
            $cancelled
                ? 'Reservasi dibatalkan dan stok produk tambahan dikembalikan.'
                : 'Reservasi tidak dapat dibatalkan pada status saat ini.',
        );
    }
}
