<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

class DasborTest extends TestCase
{
    use PendaftaranTerbuka;

    private User $verifikator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
        $this->verifikator = User::factory()->peran(Peran::Verifikator)->create();
    }

    /**
     * Memeriksa angka di baris rute pada dasbor (angka boleh berupa tautan).
     *
     * @param  array<string, int>  $angka  label kolom => angka
     */
    private function lihatBaris(string $rute, array $angka): void
    {
        $halaman = (string) $this->actingAs($this->admin)->get('/admin')->assertOk()->getContent();
        $this->assertSame(1, preg_match('#<th scope="row">'.preg_quote($rute, '#').'</th>(.*?)</tr>#s', $halaman, $baris), "Baris {$rute} tidak ada.");

        foreach ($angka as $label => $nilai) {
            $this->assertSame(1, preg_match('#data-label="'.preg_quote($label, '#').'">(?:<a [^>]*>)?(\d+)(?:</a>)?</td>#', $baris[1], $sel), "Kolom {$label} tidak ada.");
            $this->assertSame((string) $nilai, $sel[1], "{$rute} / {$label}");
        }
    }

    private function putuskan(string $kode, string $keputusan): void
    {
        $this->actingAs($this->verifikator)
            ->post("/verifikator/pendaftaran/{$kode}/{$keputusan}", ['alasan' => 'kk_tidak_terbaca'])
            ->assertSessionHasNoErrors();
        $this->post('/logout');
    }

    public function test_dasbor_awal_menampilkan_kuota_per_rute(): void
    {
        $this->lihatBaris('Sampit', ['Pendaftar' => 0, 'Menunggu' => 0, 'Diterima' => 0, 'Ditolak' => 0, 'Dibatalkan' => 0, 'Kursi terpakai' => 0, 'Kuota' => 40, 'Kuota tersisa' => 40]);
        $this->lihatBaris('Buntok', ['Pendaftar' => 0, 'Kuota' => 0, 'Kuota tersisa' => 0]);
    }

    public function test_angka_dasbor_mengikuti_pendaftaran_verifikasi_dan_pembatalan(): void
    {
        $dua = [['nama' => 'Budi', 'nik' => '6271011505850001'], ['nama' => 'Siti', 'nik' => '6271014505900002']];
        $kodeA = $this->kodeDari($this->daftar(['nomor_kk' => '6271010101090001', 'penumpang' => $dua]));
        $kodeB = $this->kodeDari($this->daftar(['nomor_kk' => '6271010101090002']));
        $kodeC = $this->kodeDari($this->daftar(['nomor_kk' => '6271010101090003']));
        $this->daftar(['nomor_kk' => '6271010101090004'])->assertSessionHasNoErrors();
        $this->lihatBaris('Sampit', ['Pendaftar' => 4, 'Menunggu' => 4, 'Diterima' => 0, 'Ditolak' => 0, 'Dibatalkan' => 0, 'Kursi terpakai' => 5, 'Kuota' => 40, 'Kuota tersisa' => 35]);

        $this->putuskan($kodeA, 'terima');
        $this->putuskan($kodeB, 'tolak');
        $this->post("/status/{$kodeC}/batal")->assertSessionHasNoErrors();

        $this->lihatBaris('Sampit', ['Pendaftar' => 4, 'Menunggu' => 1, 'Diterima' => 1, 'Ditolak' => 1, 'Dibatalkan' => 1, 'Kursi terpakai' => 3, 'Kuota' => 40, 'Kuota tersisa' => 37]);
    }

    public function test_dasbor_hanya_untuk_admin(): void
    {
        $this->actingAs($this->verifikator)->get('/admin')->assertForbidden();
    }
}
