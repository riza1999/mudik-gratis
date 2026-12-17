<?php

namespace App\Jobs;

use App\Enums\JenisNotifikasi;
use App\Mail\EmailPendaftaran;
use App\Models\Pendaftaran;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Isi antrean hanya id dan jenis, tanpa data pribadi. Data dibaca ulang saat dikirim, jadi yang
 * sudah dianonimkan tidak dikirimi.
 */
class KirimNotifikasiEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(
        public int $pendaftaranId,
        public JenisNotifikasi $jenis,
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
        if (! $pendaftaran?->email) {
            return;
        }

        Mail::to($pendaftaran->email)->send(new EmailPendaftaran($pendaftaran, $this->jenis, $this->kirimUlang));
    }

    public function failed(): void
    {
        // Kode saja: pesan galat penyedia bisa memuat alamat email.
        $kode = Pendaftaran::query()->whereKey($this->pendaftaranId)->value('kode');
        Log::error("Notifikasi email {$this->jenis->value} untuk pendaftaran {$kode} gagal dikirim.");
    }
}
