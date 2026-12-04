<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $table = 'settings';

    protected $fillable = ['key', 'value'];

    /**
     * Nilai bawaan jika admin belum pernah menyimpan pengaturan.
     */
    public const DEFAULTS = [
        'payment_deadline_minutes' => 60,
        'verification_window_minutes' => 1440, // batas tunggu konfirmasi admin (tunai / bukti transfer sudah diunggah)
        'driver_fee_per_day' => 150000,
        'deposit_amount' => 0,              // 0 = tidak ada uang jaminan (tidak ada fitur transaksi deposit)
        'delivery_fee' => 50000,            // lama, tidak dipakai lagi (diganti tarif zona)
        'outside_delivery_mode' => 'manual', // fixed = tarif tetap luar kota | manual = menunggu input Admin
        'outside_delivery_fee' => 250000,
        'late_fee_per_day' => 100000,       // cadangan jika tarif denda mobil belum diisi
        'company_name' => 'RentCar Indonesia',
        'company_address' => 'Jl. Sudirman No. 45, Jakarta Pusat, Indonesia',
        'company_phone' => '+62 812-3456-7890',
        'company_email' => 'info@rentcar.com',
        'company_hours' => 'Setiap Hari (24 Jam)',
        'bank_info' => "BCA: 1234-5678-90 a.n. RentCar Indonesia\nMandiri: 0987-6543-21 a.n. RentCar Indonesia",
        'qris_image' => null,               // path di disk public; null = images/qris.png
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::allCached();

        if (array_key_exists($key, $all) && $all[$key] !== null) {
            return $all[$key];
        }

        return $default ?? (static::DEFAULTS[$key] ?? null);
    }

    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
        static::$requestMemo = null;
    }

    /**
     * Memo hanya berlaku selama satu request (bukan cache lintas request),
     * sehingga perubahan Admin langsung terlihat di halaman Customer.
     *
     * @var array<string, string|null>|null
     */
    protected static ?array $requestMemo = null;

    /** @return array<string, string|null> */
    public static function allCached(): array
    {
        return static::$requestMemo ??= static::query()->pluck('value', 'key')->all();
    }

    public static function flushMemo(): void
    {
        static::$requestMemo = null;
    }

    public static function qrisUrl(): string
    {
        $path = static::get('qris_image');

        return $path ? \App\Services\PublicStorageService::url($path) : asset('images/qris.png');
    }
}
