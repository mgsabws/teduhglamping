<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Voucher promo reservasi online — owner yang membuat nilai (kode, tipe
 * diskon flat/persen, masa aktif, minimum transaksi, limit kuota) di sini.
 * Penerapan diskon saat checkout SELALU server-side (ReservationController);
 * halaman ini hanya mengelola voucher + jejak pemakaian.
 */
class VoucherController extends Controller
{
    public function index(Request $request): View
    {
        $vouchers = Voucher::query()
            ->with('user:id,name')
            ->withCount('reservations')
            ->orderByDesc('is_active')
            ->orderBy('starts_at')
            ->get();

        $editing = null;
        if ($request->filled('edit')) {
            $editing = $vouchers->firstWhere('id', (int) $request->integer('edit'));
        }

        return view('admin.vouchers.index', [
            'vouchers' => $vouchers,
            'editing' => $editing,
            'today' => now('Asia/Jakarta')->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateVoucher($request);

        // Kode manual ATAU otomatis: kosong = generate kode unik server-side.
        $code = strtoupper(trim((string) ($validated['code'] ?? '')));
        $code = $code !== '' ? $code : $this->generateUniqueCode();

        $voucher = Voucher::create([
            'code' => $code,
            'type' => $validated['type'],
            'value' => $validated['value'],
            'max_discount' => $validated['max_discount'] ?? null,
            'min_purchase' => $validated['min_purchase'] ?? null,
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'],
            'usage_limit' => $validated['usage_limit'] ?? null,
            'is_active' => true,
            'user_id' => $request->user()?->id,
        ]);

        AuditLogger::log(
            'voucher.created',
            'Voucher dibuat: '.$voucher->code.' ('.$voucher->summaryLabel().', '.$voucher->starts_at->format('d/m/Y').'–'.$voucher->ends_at->format('d/m/Y').')',
            $voucher,
            ['code' => $voucher->code, 'type' => $voucher->type, 'value' => (float) $voucher->value],
            $request
        );

        return redirect()->route('admin.vouchers.index')->with('success', 'Voucher '.$voucher->code.' berhasil dibuat.');
    }

    public function update(Request $request, Voucher $voucher): RedirectResponse
    {
        $validated = $this->validateVoucher($request, $voucher);

        $before = [
            'code' => $voucher->code,
            'type' => $voucher->type,
            'value' => (float) $voucher->value,
            'max_discount' => $voucher->max_discount !== null ? (float) $voucher->max_discount : null,
            'min_purchase' => $voucher->min_purchase !== null ? (float) $voucher->min_purchase : null,
            'starts_at' => $voucher->starts_at?->toDateString(),
            'ends_at' => $voucher->ends_at?->toDateString(),
            'usage_limit' => $voucher->usage_limit,
        ];

        // Kode kosong saat edit = pertahankan kode lama.
        $code = strtoupper(trim((string) ($validated['code'] ?? '')));
        $code = $code !== '' ? $code : $voucher->code;

        $voucher->update([
            'code' => $code,
            'type' => $validated['type'],
            'value' => $validated['value'],
            'max_discount' => $validated['max_discount'] ?? null,
            'min_purchase' => $validated['min_purchase'] ?? null,
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'],
            'usage_limit' => $validated['usage_limit'] ?? null,
        ]);

        AuditLogger::log(
            'voucher.updated',
            'Voucher diperbarui: '.$voucher->code,
            $voucher,
            ['before' => $before, 'after' => $validated],
            $request
        );

        return redirect()->route('admin.vouchers.index')->with('success', 'Voucher '.$voucher->code.' diperbarui.');
    }

    /**
     * Aktif/nonaktif tanpa menghapus — voucher yang sudah terpakai tetap
     * tercatat pada reservasi (jejak diskon tidak hilang).
     */
    public function toggleStatus(Request $request, Voucher $voucher): RedirectResponse
    {
        $voucher->update(['is_active' => ! $voucher->is_active]);

        AuditLogger::log(
            $voucher->is_active ? 'voucher.activated' : 'voucher.deactivated',
            'Voucher '.($voucher->is_active ? 'diaktifkan' : 'dinonaktifkan').': '.$voucher->code,
            $voucher,
            ['code' => $voucher->code, 'is_active' => $voucher->is_active],
            $request
        );

        return redirect()->route('admin.vouchers.index')->with('success', 'Voucher '.$voucher->code.' '.($voucher->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function destroy(Request $request, Voucher $voucher): RedirectResponse
    {
        $snapshot = [
            'code' => $voucher->code,
            'type' => $voucher->type,
            'value' => (float) $voucher->value,
            'used_count' => $voucher->used_count,
        ];

        $voucher->delete(); // reservations.voucher_id nullOnDelete — jejak diskon reservasi tetap

        AuditLogger::log(
            'voucher.deleted',
            'Voucher dihapus: '.$snapshot['code'],
            $voucher,
            $snapshot,
            $request
        );

        return redirect()->route('admin.vouchers.index')->with('success', 'Voucher '.$snapshot['code'].' dihapus.');
    }

    /**
     * Kode voucher otomatis: 8 karakter dari alfabet tanpa karakter ambigu
     * (tanpa I/O/0/1 — aman dibaca/diketik tamu dari layar WA/cetak).
     * Loop pengecekan uniqueness → unik di database.
     */
    private function generateUniqueCode(): string
    {
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $code = '';

            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }

            if (! Voucher::query()->where('code', $code)->exists()) {
                return $code;
            }
        }

        throw new \RuntimeException('Gagal membuat kode voucher unik — coba lagi.');
    }

    private function validateVoucher(Request $request, ?Voucher $voucher = null): array
    {
        // Normalisasi kode kapital SEBELUM validasi (rule unique cocok dengan
        // kode tersimpan di semua DB). Kode kosong = generate otomatis —
        // nullable sehingga regex/unique dilewati.
        $codeInput = trim((string) $request->input('code', ''));

        if ($codeInput !== '') {
            $request->merge(['code' => strtoupper($codeInput)]);
        }

        $rules = [
            'code' => [
                'nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9-]+$/',
                Rule::unique('vouchers', 'code')->ignore($voucher?->id),
            ],
            'type' => ['required', 'in:flat,percent'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'min_purchase' => ['nullable', 'numeric', 'min:0'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after_or_equal:starts_at'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
        ];

        // Persen dibatasi 100%; flat bebas nominal (min Rp 1).
        $rules['value'] = $request->input('type') === 'percent'
            ? ['required', 'numeric', 'min:1', 'max:100']
            : ['required', 'numeric', 'min:1'];

        return $request->validate($rules, [
            'code.regex' => 'Kode voucher hanya boleh huruf, angka, dan tanda hubung.',
            'code.unique' => 'Kode voucher sudah dipakai.',
            'value.min' => 'Nilai diskon minimal 1.',
            'value.max' => 'Diskon persen maksimal 100%.',
            'ends_at.after_or_equal' => 'Tanggal akhir masa aktif harus sama atau sesudah tanggal mulai.',
        ]);
    }
}
