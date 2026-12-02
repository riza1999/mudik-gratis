<?php

namespace App\Enums;

/**
 * Keadaan jadwal pendaftaran program: apakah formulir pendaftaran bisa dikirim saat ini.
 * Berbeda dari status pendaftaran (menunggu, diterima, ditolak, dibatalkan).
 */
enum StatusJadwal
{
    case BelumDibuka;
    case Buka;
    case Ditutup;

    public function label(): string
    {
        return match ($this) {
            self::BelumDibuka => 'belum dibuka',
            self::Buka => 'buka',
            self::Ditutup => 'ditutup',
        };
    }
}
