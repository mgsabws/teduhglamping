<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_KASIR = 'kasir';

    public const ROLE_CHECKIN = 'checkin';

    public const ROLE_KASIR_MAKANAN = 'kasir_makanan';

    public const ROLE_KONTEN = 'konten';

    protected $fillable = [
        'name', 'email', 'password', 'role',
        'two_factor_secret', 'two_factor_confirmed_at',
    ];

    protected $hidden = [
        'password', 'remember_token', 'two_factor_secret',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * 2FA TOTP aktif = secret terisi DAN sudah dikonfirmasi saat setup.
     */
    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null && filled($this->two_factor_secret);
    }

    /**
     * URL halaman kerja sesuai role — satu sumber untuk roleHome (setelah
     * login) dan tombol 'Dasbor Saya' di navbar publik saat user role
     * sedang melihat halaman publik.
     */
    public function dashboardUrl(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => '/admin',
            self::ROLE_KASIR => '/pos',
            self::ROLE_KASIR_MAKANAN => '/kasir-makanan',
            self::ROLE_CHECKIN => '/checkin',
            self::ROLE_KONTEN => '/cms',
            default => '/',
        };
    }

    public function posTransactions(): HasMany
    {
        return $this->hasMany(PosTransaction::class);
    }
}
