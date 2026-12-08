<?php

namespace App\Enums;

enum QueueStatus: string
{
    case Menunggu = 'menunggu';
    case Dipanggil = 'dipanggil';
    case SedangDiperiksa = 'sedang_diperiksa';
    case Selesai = 'selesai';
    case BelumDilayani = 'belum_dilayani';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Dipanggil => 'Dipanggil',
            self::SedangDiperiksa => 'Sedang diperiksa',
            self::Selesai => 'Selesai',
            self::BelumDilayani => 'Belum dilayani',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function legacyValue(): string
    {
        return match ($this) {
            self::Menunggu => 'menunggu',
            self::Dipanggil, self::SedangDiperiksa => 'dipanggil',
            self::Selesai => 'selesai',
            self::BelumDilayani, self::Dibatalkan => 'batal',
        };
    }

    public static function aktif(): array
    {
        return [self::Menunggu->value, self::Dipanggil->value, self::SedangDiperiksa->value];
    }

    public static function transisiDari(string $status, bool $admin = false): array
    {
        if ($admin && in_array($status, [self::Selesai->value, self::BelumDilayani->value, self::Dibatalkan->value], true)) {
            return [self::Menunggu->value];
        }

        return match ($status) {
            self::Menunggu->value => [self::Dipanggil->value, self::BelumDilayani->value, self::Dibatalkan->value],
            self::Dipanggil->value => [self::SedangDiperiksa->value, self::BelumDilayani->value, self::Dibatalkan->value],
            self::SedangDiperiksa->value => [self::Selesai->value],
            default => [],
        };
    }
}
