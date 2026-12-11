<?php

namespace App\Support;

use App\Enums\AlasanPenolakan;
use App\Enums\StatusPendaftaran;
use App\Models\Pendaftaran;

/**
 * Template pesan untuk pendaftaran yang sudah diputuskan, disusun menurut keadaan saat halaman dibuka.
 * Tanpa NIK atau nomor KK.
 */
class PesanWhatsapp
{
    private const PENUTUP = 'Dinas Perhubungan Provinsi Kalimantan Tengah';

    /** @return string|null kosong selama pendaftaran masih menunggu */
    public static function untuk(Pendaftaran $pendaftaran): ?string
    {
        $paragraf = match ($pendaftaran->status) {
            StatusPendaftaran::Menunggu => null,
            StatusPendaftaran::Diterima => self::diterima($pendaftaran),
            StatusPendaftaran::Ditolak => self::ditolak($pendaftaran),
        };

        return $paragraf === null
            ? null
            : implode("\n\n", ["Halo Bapak/Ibu {$pendaftaran->nama_pendaftar},", ...$paragraf]);
    }

    /** @return list<string> */
    private static function diterima(Pendaftaran $pendaftaran): array
    {
        $program = $pendaftaran->program;
        $grup = $program->grupWhatsapp($pendaftaran->rute_id);

        return [
            implode("\n", [
                "Selamat, pendaftaran {$program->nama} Anda DITERIMA.",
                "Rute: Palangkaraya → {$pendaftaran->rute->nama}",
                "Berangkat: {$program->tanggal_berangkat->translatedFormat('j F Y')}",
                "Jumlah penumpang: {$pendaftaran->penumpang->count()} orang",
            ]),
            "Cek status, nomor bis, dan QR check-in di:\n".self::status($pendaftaran),
            ...($grup ? ["Gabung grup WhatsApp rute Anda:\n{$grup}"] : []),
            self::PENUTUP,
        ];
    }

    /** @return list<string> */
    private static function ditolak(Pendaftaran $pendaftaran): array
    {
        $program = $pendaftaran->program;
        $tujuan = "{$program->nama} rute Palangkaraya → {$pendaftaran->rute->nama}";
        $alasan = (string) $pendaftaran->alasan_penolakan;
        // Alasan disimpan sebagai teks: label alasan standar, titik, lalu keterangan petugas.
        $penuh = AlasanPenolakan::KuotaPenuh->label().'.';
        $kuotaPenuh = str_starts_with($alasan, $penuh);
        $keterangan = $kuotaPenuh ? trim(substr($alasan, strlen($penuh))) : '';

        $pembuka = $kuotaPenuh
            ? ["Mohon maaf, kursi {$tujuan} sudah penuh, sehingga pendaftaran Anda belum dapat kami terima.".($keterangan === '' ? '' : "\n{$keterangan}")]
            : ["Mohon maaf, pendaftaran {$tujuan} belum dapat kami terima.\nAlasan: {$alasan}"];

        $batas = "{$program->tutup_pada->translatedFormat('j F Y H.i')} WIB";
        $ajakan = match (true) {
            ! $pendaftaran->bisaDikirimUlang() => 'Masa pendaftaran sudah ditutup, sehingga pendaftaran tidak bisa dikirim ulang. Anda tetap bisa melihat status di:',
            $kuotaPenuh => "Data Anda tidak bermasalah. Jika berkenan, Anda bisa memilih rute lain yang masih tersedia dan mengirim ulang sebelum {$batas} di:",
            $program->ruteDitutup($pendaftaran->rute_id) => "Pendaftaran rute {$pendaftaran->rute->nama} sudah ditutup. Anda bisa memilih rute lain, memperbaiki data, dan mengirim ulang sebelum {$batas} di:",
            default => "Anda bisa memperbaiki data dan mengirim ulang sebelum {$batas} di:",
        };

        return [...$pembuka, "{$ajakan}\n".self::status($pendaftaran), "Terima kasih.\n".self::PENUTUP];
    }

    private static function status(Pendaftaran $pendaftaran): string
    {
        return url("/status/{$pendaftaran->kode}")."\nKode pendaftaran: {$pendaftaran->kode}";
    }
}
