<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Expense;
use App\Models\Image;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Logika foto nota pembelian pengeluaran — dipakai halaman Admin (Keuangan)
 * maupun kasir (makanan/minuman) supaya validasi & penyimpanan identik:
 * disk public folder uploads/images/expenses/{id}, baris Image polymorphic,
 * replace/remove saat edit, cleanup saat hapus.
 */
trait ManagesExpenseReceipts
{
    /**
     * Validasi input pengeluaran (tanggal, kategori, nominal, catatan, foto
     * nota opsional, centang hapus nota saat edit).
     *
     * @return array<string, mixed>
     */
    protected function validateExpenseInput(Request $request): array
    {
        return $request->validate([
            'date' => ['required', 'date'],
            'category' => ['required', 'in:'.implode(',', array_keys(Expense::CATEGORIES))],
            'amount' => ['required', 'numeric', 'min:1', 'max:1000000000'],
            'note' => ['nullable', 'string', 'max:255'],
            'receipt' => ['nullable', 'file', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'remove_receipt' => ['nullable', 'boolean'],
        ], [
            'category.in' => 'Kategori pengeluaran tidak valid.',
            'amount.min' => 'Nominal pengeluaran minimal Rp 1.',
            'receipt.image' => 'Foto nota harus berupa gambar (jpeg/png/jpg/webp).',
            'receipt.max' => 'Ukuran foto nota maksimal 5 MB.',
        ]);
    }

    /**
     * Simpan foto nota (opsional) ke disk public — pola folder sama dengan
     * gambar produk/unit.
     */
    protected function storeReceipt(Expense $expense, ?UploadedFile $file): ?Image
    {
        if ($file === null || ! $file->isValid()) {
            return null;
        }

        $path = $file->store('uploads/images/expenses/'.$expense->id, 'public');

        if ($path === false) {
            throw new \RuntimeException('Penyimpanan foto nota gagal.');
        }

        return $expense->images()->create([
            'path' => $path,
            'alt' => $file->getClientOriginalName(),
            'order' => ((int) $expense->images()->max('order')) + 1,
        ]);
    }

    /**
     * Saat edit: centang "hapus foto" melepas nota; unggahan baru REPLACE
     * nota lama (file + baris Image lama dibersihkan).
     */
    protected function replaceOrRemoveReceipt(Expense $expense, Request $request): void
    {
        $newFile = $request->file('receipt');

        if ($request->boolean('remove_receipt') && $newFile === null) {
            $this->deleteReceipts($expense);

            return;
        }

        if ($newFile !== null) {
            $this->deleteReceipts($expense);
            $this->storeReceipt($expense, $newFile);
        }
    }

    /**
     * Hapus semua foto nota + file fisiknya (dipakai saat replace & destroy).
     */
    protected function deleteReceipts(Expense $expense): void
    {
        $paths = $expense->images()->pluck('path')->all();

        if ($paths !== []) {
            Storage::disk('public')->delete($paths);
            $expense->images()->delete();
        }
    }
}
