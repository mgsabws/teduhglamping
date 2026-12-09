<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * Read a setting value (string), with a fallback default.
     */
    public static function get(string $key, ?string $default = null): ?string
    {
        if (! Schema::hasTable('settings')) {
            return $default;
        }

        return static::query()->where('key', $key)->value('value') ?? $default;
    }

    /**
     * Persist a setting value (overwrite or insert).
     */
    public static function set(string $key, ?string $value): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function maintenanceEnabled(): bool
    {
        return static::get('maintenance_mode', '0') === '1';
    }

    /**
     * Ambang notifikasi stok rendah (command products:alert-low-stock).
     * Default 5 — selaras dengan accessor Product::is_low_stock untuk badge UI.
     */
    public static function lowStockThreshold(): int
    {
        return max(0, (int) static::get('low_stock_threshold', '5'));
    }

    /**
     * Target pendapatan bulan berjalan dalam Rupiah (0 = belum diatur).
     * Dipakai kartu progres target di dashboard admin.
     */
    public static function monthlyRevenueTarget(): float
    {
        return max(0, (float) static::get('monthly_revenue_target', '0'));
    }

    /**
     * Tautan media sosial resmi (CMS → Pengaturan): Instagram & TikTok.
     * Kunci: social_instagram_url / social_tiktok_url — null bila belum
     * diisi. Ditampilkan di footer publik & kartu kontak beranda.
     *
     * @return array{instagram: ?string, tiktok: ?string}
     */
    public static function socialLinks(): array
    {
        return [
            'instagram' => static::get('social_instagram_url') ?: null,
            'tiktok' => static::get('social_tiktok_url') ?: null,
        ];
    }

    /**
     * Jam operasional (hari kerja & akhir pekan) — satu sumber kebenaran
     * untuk kartu jam di beranda dan footer (diedit via halaman Maintenance).
     *
     * @return array{weekday: string, weekend: string}
     */
    public static function openingHours(): array
    {
        return [
            'weekday' => static::get('opening_hours_weekday') ?: '08.00 - 22.00',
            'weekend' => static::get('opening_hours_weekend') ?: '07.00 - 23.00',
        ];
    }

    public static function maintenanceMessage(): string
    {
        return static::get('maintenance_message', 'SIRESTEDUH sedang dalam perbaikan. Kami akan segera kembali. Terima kasih atas pengertian Anda.');
    }
}
