<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(protected PaymentService $payments)
    {
        //
    }

    public function index(): View
    {
        $payments = Payment::with([
            'reservation.visitor',
            'reservation.unit',
        ])
            ->whereIn('status', ['pending', 'waiting_verification', 'expired', 'failed'])
            ->latest()
            ->paginate(20);

        return view('admin.payments.index', compact('payments'));
    }

    public function rejectByReservation(Request $request, Reservation $reservation): RedirectResponse
    {
        $cancelled = $this->payments->reject($reservation, $request, 'admin_web');

        return back()->with(
            $cancelled ? 'success' : 'info',
            $cancelled
                ? 'Pembayaran ditolak dan reservasi dibatalkan.'
                : 'Pembayaran tidak dapat ditolak pada status saat ini.',
        );
    }

    public function verifyByReservation(Request $request, Reservation $reservation): RedirectResponse
    {
        $result = $this->payments->verify($reservation->id, true, $request, 'admin_web');

        if ($result['already_processed']) {
            return back()->with('info', 'Pembayaran sudah diverifikasi sebelumnya.');
        }

        return back()->with('success', 'Pembayaran diverifikasi. E-ticket dikirim ke WhatsApp tamu.');
    }
}
