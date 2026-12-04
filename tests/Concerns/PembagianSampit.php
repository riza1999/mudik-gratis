<?php

namespace Tests\Concerns;

use App\Enums\Peran;
use App\Models\Bis;
use App\Models\User;

/**
 * Pendaftaran buka dengan rute Sampit berisi dua bis: S-01 (5 kursi) dan S-02 (4 kursi),
 * ditambah helper untuk mendaftarkan dan menerima keluarga.
 */
trait PembagianSampit
{
    use PendaftaranTerbuka;

    protected User $verifikator;

    private int $nomorKk = 0;

    protected function siapkanPembagianSampit(): void
    {
        $this->siapkanPendaftaranTerbuka();
        $this->actingAs($this->admin)
            ->put('/admin/bis/'.Bis::where('nomor', 'S-01')->value('id'), ['nomor' => 'S-01', 'kapasitas' => 5]);
        $this->post($this->urlProgram('/bis'), ['rute_id' => $this->idRute('Sampit'), 'nomor' => 'S-02', 'kapasitas' => 4]);
        $this->post('/logout');
        $this->verifikator = User::factory()->peran(Peran::Verifikator)->create();
    }

    protected function urlRute(string $rute = 'Sampit'): string
    {
        return '/admin/pembagian/'.$this->idRute($rute);
    }

    /** Id hanya dipakai untuk menyusun isian formulir; perilaku diperiksa lewat halaman. */
    protected function idBis(string $nomor): int
    {
        return Bis::where('nomor', $nomor)->value('id');
    }

    /** Mendaftar dengan $dewasa penumpang dewasa dan $balita balita. */
    protected function daftarKeluarga(string $nama, int $dewasa, int $balita = 0, string $rute = 'Sampit'): string
    {
        $penumpang = array_merge(
            array_fill(0, $dewasa, ['nama' => "{$nama} dewasa", 'nik' => '6271011505850001']),
            array_fill(0, $balita, ['nama' => "{$nama} balita", 'nik' => '6271011006250004']),
        );
        $this->nomorKk++;

        return $this->kodeDari($this->daftar([
            'nomor_kk' => sprintf('62710101010900%02d', $this->nomorKk),
            'nama_pendaftar' => $nama,
            'rute_id' => $this->idRute($rute),
            'penumpang' => $penumpang,
        ]));
    }

    protected function terima(string $kode): void
    {
        $this->actingAs($this->verifikator)->post("/verifikator/pendaftaran/{$kode}/terima")->assertSessionHasNoErrors();
        $this->post('/logout');
    }

    /** Pengumuman hanya bisa setelah pendaftaran ditutup. Sesudahnya tetap login sebagai admin. */
    protected function tutupPendaftaran(): void
    {
        $this->actingAs($this->admin)->post($this->urlProgram('/tutup'))->assertSessionHasNoErrors();
    }
}
