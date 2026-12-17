<?php

namespace App\Support;

use App\Enums\JenisNotifikasi;
use App\Jobs\KirimNotifikasiEmail;
use App\Models\Pendaftaran;

/** Satu pintu Notifikasi email. */
final class NotifikasiEmail
{
    /**
     * Dipanggil sesudah transaksi peristiwanya selesai. Galatnya dicatat, tidak dilempar: email tidak
     * boleh menggagalkan peristiwa yang sudah tersimpan.
     */
    public static function kirim(JenisNotifikasi $jenis, Pendaftaran $pendaftaran, bool $kirimUlang = false): void
    {
        if (! $pendaftaran->email) {
            return;
        }

        try {
            KirimNotifikasiEmail::dispatch($pendaftaran->id, $jenis, $kirimUlang);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
