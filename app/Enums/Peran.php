<?php

namespace App\Enums;

enum Peran: string
{
    case Admin = 'admin';
    case Verifikator = 'verifikator';
    case PetugasCheckin = 'petugas_checkin';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Verifikator => 'Verifikator',
            self::PetugasCheckin => 'Petugas check-in',
        };
    }

    /** Halaman awal peran ini setelah login. */
    public function beranda(): string
    {
        return match ($this) {
            self::Admin => '/admin',
            self::Verifikator => '/verifikator',
            self::PetugasCheckin => '/checkin',
        };
    }
}
