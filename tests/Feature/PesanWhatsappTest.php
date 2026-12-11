<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Tests\Concerns\HalamanAdmin;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

/** Template pesan di tautan wa.me setelah pendaftaran diputuskan. */
class PesanWhatsappTest extends TestCase
{
    use HalamanAdmin, PendaftaranTerbuka;

    private const GRUP = 'https://chat.whatsapp.com/AbCdEf123456';

    private string $kode;

    /** Alamat halaman status; domainnya mengikuti APP_URL di mesin ini. */
    private string $status;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
        $this->kode = $this->kodeDari($this->daftar());
        $this->actingAs($this->admin);
        $this->status = url("/status/{$this->kode}");
    }

    private function terima(): void
    {
        $this->post("/admin/pendaftaran/{$this->kode}/terima")->assertSessionHasNoErrors();
    }

    /** @param array<string, string> $isian */
    private function tolak(array $isian): void
    {
        $this->post("/admin/pendaftaran/{$this->kode}/tolak", $isian)->assertSessionHasNoErrors();
    }

    /** Teks yang terisi di WhatsApp dari tautan di detail admin. */
    private function pesan(): string
    {
        $tautan = $this->detailAdmin($this->kode)['tautanWhatsapp'];
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $tautan);

        return rawurldecode(explode('?text=', $tautan)[1]);
    }

    public function test_pesan_diterima_dengan_grup_whatsapp(): void
    {
        $this->put($this->urlProgram("/rute/{$this->idRute('Sampit')}/grup-whatsapp"), ['link' => self::GRUP])->assertSessionHasNoErrors();
        $this->terima();

        $this->assertSame(<<<TEKS
            Halo Bapak/Ibu Siti Aminah,

            Selamat, pendaftaran Mudik Gratis Lebaran 2027 Anda DITERIMA.
            Rute: Palangkaraya → Sampit
            Berangkat: 7 Maret 2027
            Jumlah penumpang: 1 orang

            Cek status, nomor bis, dan QR check-in di:
            {$this->status}
            Kode pendaftaran: {$this->kode}

            Gabung grup WhatsApp rute Anda:
            https://chat.whatsapp.com/AbCdEf123456

            Dinas Perhubungan Provinsi Kalimantan Tengah
            TEKS, $this->pesan());
    }

    public function test_pesan_diterima_tanpa_bagian_grup_kalau_link_belum_diisi(): void
    {
        $this->terima();

        $pesan = $this->pesan();
        $this->assertStringNotContainsString('grup', $pesan);
        $this->assertStringContainsString("Kode pendaftaran: {$this->kode}\n\nDinas Perhubungan", $pesan);
    }

    public function test_pesan_ditolak_mengajak_kirim_ulang(): void
    {
        $this->tolak(['alasan' => 'kk_tidak_terbaca', 'catatan' => 'Foto bagian bawah terpotong.']);

        $this->assertSame(<<<TEKS
            Halo Bapak/Ibu Siti Aminah,

            Mohon maaf, pendaftaran Mudik Gratis Lebaran 2027 rute Palangkaraya → Sampit belum dapat kami terima.
            Alasan: File KK tidak terbaca atau buram. Foto bagian bawah terpotong.

            Anda bisa memperbaiki data dan mengirim ulang sebelum 28 Februari 2027 16.00 WIB di:
            {$this->status}
            Kode pendaftaran: {$this->kode}

            Terima kasih.
            Dinas Perhubungan Provinsi Kalimantan Tengah
            TEKS, $this->pesan());
    }

    public function test_pesan_kuota_penuh_menawarkan_rute_lain(): void
    {
        $this->tolak(['alasan' => 'kuota_penuh', 'catatan' => 'Silakan coba Buntok.']);

        $this->assertSame(<<<TEKS
            Halo Bapak/Ibu Siti Aminah,

            Mohon maaf, kursi Mudik Gratis Lebaran 2027 rute Palangkaraya → Sampit sudah penuh, sehingga pendaftaran Anda belum dapat kami terima.
            Silakan coba Buntok.

            Data Anda tidak bermasalah. Jika berkenan, Anda bisa memilih rute lain yang masih tersedia dan mengirim ulang sebelum 28 Februari 2027 16.00 WIB di:
            {$this->status}
            Kode pendaftaran: {$this->kode}

            Terima kasih.
            Dinas Perhubungan Provinsi Kalimantan Tengah
            TEKS, $this->pesan());
    }

    public function test_pesan_kuota_penuh_tanpa_keterangan_tidak_menyisakan_baris_kosong(): void
    {
        $this->tolak(['alasan' => 'kuota_penuh']);

        $this->assertStringContainsString("kami terima.\n\nData Anda tidak bermasalah.", $this->pesan());
    }

    public function test_pesan_ditolak_tidak_mengajak_kirim_ulang_kalau_pendaftaran_sudah_ditutup(): void
    {
        $this->tolak(['alasan' => 'kk_tidak_terbaca']);
        $this->post($this->urlProgram('/tutup'))->assertSessionHasNoErrors();

        $pesan = $this->pesan();
        $this->assertStringNotContainsString('memperbaiki', $pesan);
        $this->assertStringContainsString(
            "Masa pendaftaran sudah ditutup, sehingga pendaftaran tidak bisa dikirim ulang. Anda tetap bisa melihat status di:\n{$this->status}\nKode pendaftaran: {$this->kode}",
            $pesan,
        );
    }

    public function test_pesan_ditolak_mengajak_pindah_rute_kalau_rutenya_ditutup(): void
    {
        $this->tolak(['alasan' => 'kk_tidak_terbaca']);
        $this->post($this->urlProgram("/rute/{$this->idRute('Sampit')}/tutup"))->assertSessionHasNoErrors();

        $this->assertStringContainsString(
            "Pendaftaran rute Sampit sudah ditutup. Anda bisa memilih rute lain, memperbaiki data, dan mengirim ulang sebelum 28 Februari 2027 16.00 WIB di:\n{$this->status}",
            $this->pesan(),
        );
    }

    public function test_pesan_ditolak_tidak_mengajak_kirim_ulang_kalau_semua_rute_ditutup(): void
    {
        $this->tolak(['alasan' => 'kk_tidak_terbaca']);
        foreach (['Sampit', 'Pangkalan Bun', 'Buntok', 'Kuala Kurun'] as $rute) {
            $this->post($this->urlProgram("/rute/{$this->idRute($rute)}/tutup"))->assertSessionHasNoErrors();
        }

        $this->assertStringContainsString('Masa pendaftaran sudah ditutup', $this->pesan());
    }

    public function test_verifikator_mendapat_chat_kosong_selama_menunggu_lalu_pesan_setelah_keputusan(): void
    {
        $this->actingAs(User::factory()->peran(Peran::Verifikator)->create());
        $url = "/verifikator/pendaftaran/{$this->kode}";
        $this->assertSame('https://wa.me/6281234567890', $this->detailVerifikator($this->kode)['tautanWhatsapp']);

        $this->post("{$url}/terima")->assertSessionHasNoErrors();
        // Ikut di halaman antrean tujuan, lalu tetap ada di detail.
        $tautan = $this->get('/verifikator/rute/'.$this->idRute('Sampit'))->inertiaPage()['flash']['hubungi'];

        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $tautan);
        $this->assertSame($tautan, $this->detailVerifikator($this->kode)['tautanWhatsapp']);
    }
}
