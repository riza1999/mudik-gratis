<?php

namespace App\Enums;

/**
 * Keadaan jadwal pendaftaran program: apakah formulir pendaftaran bisa dikirim saat ini.
 * Berbeda dari status pendaftaran (menunggu, diterima, ditolak).
 */
enum StatusJadwal: string
{
    case BelumDibuka = 'belum_dibuka';
    case Buka = 'buka';
    case Ditutup = 'ditutup';

    public function label(): string
    {
        return match ($this) {
            self::BelumDibuka => 'belum dibuka',
            self::Buka => 'buka',
            self::Ditutup => 'ditutup',
        };
    }
}
