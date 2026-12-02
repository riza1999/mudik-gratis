<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Enums\AksiAudit;
use App\Models\Pendaftaran;
use App\Support\FileKk;
use Illuminate\Http\Response;

/** Menyajikan file KK yang sudah didekripsi. Hanya untuk admin dan verifikator (lihat routes). */
class FileKkController extends Controller
{
    public function __invoke(Pendaftaran $pendaftaran): Response
    {
        $lokasi = $pendaftaran->lokasi_file_kk;
        abort_unless($lokasi !== null && FileKk::ada($lokasi), 404);
        $isi = FileKk::baca($lokasi);
        Audit::catat(AksiAudit::BukaFileKk, $pendaftaran->namaDiLog());
        $jenis = (new \finfo(FILEINFO_MIME_TYPE))->buffer($isi) ?: 'application/octet-stream';
        $ekstensi = ['image/jpeg' => '.jpg', 'image/png' => '.png', 'application/pdf' => '.pdf'][$jenis] ?? '';

        return response($isi, 200, [
            'Content-Type' => $jenis,
            'Content-Disposition' => 'inline; filename="kk-'.$pendaftaran->kode.$ekstensi.'"',
            'X-Content-Type-Options' => 'nosniff',
            // File unggahan dibuka di origin aplikasi: sandbox mencegah skrip di dalamnya berjalan.
            'Content-Security-Policy' => 'sandbox',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
