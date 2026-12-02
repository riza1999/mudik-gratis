<?php

namespace App\Enums;

enum StatusPendaftaran: string
{
    case Menunggu = 'menunggu';
    case Diterima = 'diterima';
    case Ditolak = 'ditolak';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu verifikasi',
            self::Diterima => 'Diterima',
            self::Ditolak => 'Ditolak',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /** Label pendek untuk tabel dan saringan admin. */
    public function labelSingkat(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            default => $this->label(),
        };
    }

    /**
     * Status yang masih bisa dibatalkan pendaftar.
     *
     * @return list<self>
     */
    public static function bisaDibatalkan(): array
    {
        return [self::Menunggu, self::Ditolak, self::Diterima];
    }

    /**
     * Status yang memakai kuota rute.
     *
     * @return list<self>
     */
    public static function memakaiKuota(): array
    {
        return [self::Menunggu, self::Diterima];
    }
}
