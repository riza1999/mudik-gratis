<?php

namespace App\Mail;

use App\Enums\AlasanPenolakan;
use App\Enums\JenisNotifikasi;
use App\Models\Pendaftaran;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Str;

/** Teks Notifikasi email. Tanpa NIK, nomor KK, atau nomor WhatsApp. */
class EmailPendaftaran extends Mailable
{
    public function __construct(
        public Pendaftaran $pendaftaran,
        public JenisNotifikasi $jenis,
        public bool $kirimUlang = false,
    ) {}

    public function envelope(): Envelope
    {
        $judul = match ($this->jenis) {
            JenisNotifikasi::Diterima => 'Pendaftaran Anda diterima',
            JenisNotifikasi::Ditolak => 'Pendaftaran belum dapat diterima',
            JenisNotifikasi::Dicabut => $this->keteranganMundur() === null ? 'Penerimaan pendaftaran dicabut' : 'Konfirmasi tidak jadi berangkat',
            JenisNotifikasi::BisDiumumkan => "Nomor bis Anda {$this->pendaftaran->nomorBisDiumumkan()}",
            JenisNotifikasi::Terkirim => $this->kirimUlang ? 'Perbaikan pendaftaran diterima' : 'Pendaftaran diterima sistem',
        };

        return new Envelope(subject: "{$judul} — {$this->pendaftaran->kode}");
    }

    public function content(): Content
    {
        $pendaftaran = $this->pendaftaran;
        $program = $pendaftaran->program;
        $data = [
            // Diketik orang: baris baru di dalamnya bisa membuat paragraf atau judul sendiri.
            'nama' => Str::squish($pendaftaran->nama_pendaftar),
            'program' => $program->nama,
            'rute' => $pendaftaran->rute->nama,
            'kode' => $pendaftaran->kode,
            'urlStatus' => url("/status/{$pendaftaran->kode}"),
        ];

        $data += match ($this->jenis) {
            JenisNotifikasi::Diterima => [
                'tanggalBerangkat' => $program->tanggal_berangkat->translatedFormat('j F Y'),
                'jumlahPenumpang' => $pendaftaran->penumpang->count(),
                'grup' => $program->grupWhatsapp($pendaftaran->rute_id),
            ],
            JenisNotifikasi::Ditolak, JenisNotifikasi::Dicabut => [
                'alasan' => Str::squish((string) $pendaftaran->alasan_penolakan),
                // Null kalau bukan keluarga yang meminta.
                'keteranganMundur' => ($mundur = $this->keteranganMundur()) === null ? null : Str::squish($mundur),
                'bisaDikirimUlang' => $pendaftaran->bisaDikirimUlang(),
                'ruteDitutup' => $program->ruteDitutup($pendaftaran->rute_id),
                'batas' => $program->tutup_pada->translatedFormat('j F Y H.i').' WIB',
            ],
            JenisNotifikasi::BisDiumumkan => [
                'tanggalBerangkat' => $program->tanggal_berangkat->translatedFormat('j F Y'),
                'jumlahPenumpang' => $pendaftaran->penumpang->count(),
                'nomorBis' => $pendaftaran->nomorBisDiumumkan(),
            ],
            JenisNotifikasi::Terkirim => [],
        };

        return new Content(markdown: 'mail.'.str_replace('_', '-', $this->jenis->value), with: $data);
    }

    /** Keterangan petugas kalau keluarga sendiri yang meminta batal, selain itu null. */
    private function keteranganMundur(): ?string
    {
        return AlasanPenolakan::TidakJadiBerangkat->keteranganDari((string) $this->pendaftaran->alasan_penolakan);
    }
}
