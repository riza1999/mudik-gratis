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
            // Diperiksa saat peristiwanya, jadi yang terlewat tidak menyusul saat saklar dinyalakan lagi.
            if (! $jenis->aktif()) {
                return;
            }
            KirimNotifikasiEmail::dispatch($pendaftaran->id, $jenis, $pendaftaran->versi(), $kirimUlang);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
