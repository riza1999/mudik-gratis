<?php

namespace App\Jobs;

use App\Enums\JenisNotifikasi;
use App\Enums\StatusPendaftaran;
use App\Mail\EmailPendaftaran;
use App\Models\Pendaftaran;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Isi antrean hanya id, jenis, dan versi pengajuan, tanpa data pribadi. Data dibaca ulang saat
 * dikirim, jadi yang sudah dianonimkan atau tidak cocok lagi dengan status terbaru tidak dikirimi.
 */
class KirimNotifikasiEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(
        public int $pendaftaranId,
        public JenisNotifikasi $jenis,
        public string $versi,
        public bool $kirimUlang = false,
    ) {}

    /** @return list<int> jeda detik sebelum percobaan berikutnya */
    public function backoff(): array
    {
        return [60, 300, 900, 3600];
    }

    public function handle(): void
    {
        $pendaftaran = Pendaftaran::query()->find($this->pendaftaranId);
        if (! $pendaftaran?->email || ! $this->masihCocok($pendaftaran)) {
            return;
        }

        Mail::to($pendaftaran->email)->send(new EmailPendaftaran($pendaftaran, $this->jenis, $this->kirimUlang));
    }

    /** Versi berbeda berarti sudah dikirim ulang: peristiwanya milik data yang lama. */
    private function masihCocok(Pendaftaran $pendaftaran): bool
    {
        $status = match ($this->jenis) {
            JenisNotifikasi::Terkirim => StatusPendaftaran::Menunggu,
            JenisNotifikasi::Diterima, JenisNotifikasi::BisDiumumkan => StatusPendaftaran::Diterima,
            JenisNotifikasi::Ditolak, JenisNotifikasi::Dicabut => StatusPendaftaran::Ditolak,
        };

        // Ditolak dan dicabut sama-sama berstatus ditolak.
        return $pendaftaran->versi() === $this->versi
            && $pendaftaran->status === $status
            && $pendaftaran->penerimaan_dicabut === ($this->jenis === JenisNotifikasi::Dicabut)
            && ($this->jenis !== JenisNotifikasi::BisDiumumkan
                // Sesudah diarsipkan, halaman status tidak lagi menampilkan QR yang disebut email ini.
                || (! $pendaftaran->program->diarsipkan() && $pendaftaran->bisDiumumkan() !== null));
    }

    public function failed(): void
    {
        // Kode saja: pesan galat penyedia bisa memuat alamat email.
        $kode = Pendaftaran::query()->whereKey($this->pendaftaranId)->value('kode');
        Log::error("Notifikasi email {$this->jenis->value} untuk pendaftaran {$kode} gagal dikirim.");
    }
}
