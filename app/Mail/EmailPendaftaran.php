<?php

namespace App\Mail;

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
        $judul = $this->kirimUlang ? 'Perbaikan pendaftaran diterima' : 'Pendaftaran diterima sistem';

        return new Envelope(subject: "{$judul} — {$this->pendaftaran->kode}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.'.str_replace('_', '-', $this->jenis->value), with: [
            // Diketik pendaftar: baris baru di dalamnya bisa membuat paragraf atau judul sendiri.
            'nama' => Str::squish($this->pendaftaran->nama_pendaftar),
            'program' => $this->pendaftaran->program->nama,
            'rute' => $this->pendaftaran->rute->nama,
            'kode' => $this->pendaftaran->kode,
            'urlStatus' => url("/status/{$this->pendaftaran->kode}"),
        ]);
    }
}
