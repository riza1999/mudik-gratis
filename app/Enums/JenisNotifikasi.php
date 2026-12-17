<?php

namespace App\Enums;

use Illuminate\Support\Facades\DB;

/** Jenis Notifikasi email ke pendaftar. Nilainya, dengan "_" jadi "-", juga nama view di resources/views/mail. */
enum JenisNotifikasi: string
{
    case Terkirim = 'terkirim';
    case Diterima = 'diterima';
    case Ditolak = 'ditolak';
    case Dicabut = 'dicabut';
    case BisDiumumkan = 'bis_diumumkan';

    private const TABEL_MATI = 'notifikasi_email_mati';

    public function label(): string
    {
        return match ($this) {
            self::Terkirim => 'Pendaftaran terkirim',
            self::Diterima => 'Pendaftaran diterima',
            self::Ditolak => 'Pendaftaran ditolak',
            self::Dicabut => 'Penerimaan dicabut',
            self::BisDiumumkan => 'Pengumuman nomor bis',
        };
    }

    public function aktif(): bool
    {
        return DB::table(self::TABEL_MATI)->where('jenis', $this->value)->doesntExist();
    }

    /** Berlaku untuk semua program. False kalau saklarnya sudah seperti itu. */
    public function atur(bool $aktif): bool
    {
        return $aktif
            ? DB::table(self::TABEL_MATI)->where('jenis', $this->value)->delete() > 0
            : DB::table(self::TABEL_MATI)->insertOrIgnore(['jenis' => $this->value]) > 0;
    }
}
