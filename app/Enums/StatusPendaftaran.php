<?php

namespace App\Enums;

enum StatusPendaftaran: string
{
    case Menunggu = 'menunggu';
    case Diterima = 'diterima';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu verifikasi',
            self::Diterima => 'Diterima',
            self::Ditolak => 'Ditolak',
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
     * Pendaftaran aktif: satu nomor KK hanya boleh punya satu, dan usianya masih bisa dikoreksi.
     * Hanya yang diterima yang memakai kuota.
     *
     * @return list<self>
     */
    public static function aktif(): array
    {
        return [self::Menunggu, self::Diterima];
    }
}
