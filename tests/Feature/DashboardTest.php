<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Tests\Concerns\HalamanAdmin;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use HalamanAdmin, PendaftaranTerbuka;

    private User $verifikator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
        $this->verifikator = User::factory()->peran(Peran::Verifikator)->create();
    }

    /**
     * Memeriksa angka satu rute pada dashboard.
     *
     * @param  array<string, int>  $angka  kunci data => angka
     */
    private function lihatBaris(string $rute, array $angka): void
    {
        $this->actingAs($this->admin);
        $baris = array_column($this->dashboardAdmin()['daftarRute'], null, 'nama')[$rute];

        foreach ($angka as $kunci => $nilai) {
            $this->assertSame($nilai, $baris['status'][$kunci] ?? $baris[$kunci], "{$rute} / {$kunci}");
        }
    }

    private function putuskan(string $kode, string $keputusan): void
    {
        $this->actingAs($this->verifikator)
            ->post("/verifikator/pendaftaran/{$kode}/{$keputusan}", ['alasan' => 'kk_tidak_terbaca'])
            ->assertSessionHasNoErrors();
        $this->post('/logout');
    }

    public function test_dashboard_awal_menampilkan_kuota_per_rute(): void
    {
        $this->lihatBaris('Sampit', ['pendaftar' => 0, 'menunggu' => 0, 'diterima' => 0, 'ditolak' => 0, 'kursiTerpakai' => 0, 'kuota' => 40, 'sisaKuota' => 40]);
        $this->lihatBaris('Buntok', ['pendaftar' => 0, 'kuota' => 0, 'sisaKuota' => 0]);
    }

    public function test_angka_dashboard_mengikuti_pendaftaran_verifikasi(): void
    {
        $dua = [['nama' => 'Budi', 'nik' => '6271011505850001'], ['nama' => 'Siti', 'nik' => '6271014505900002']];
        $kodeA = $this->kodeDari($this->daftar(['nomor_kk' => '6271010101090001', 'penumpang' => $dua]));
        $kodeB = $this->kodeDari($this->daftar(['nomor_kk' => '6271010101090002']));
        $this->daftar(['nomor_kk' => '6271010101090003'])->assertSessionHasNoErrors();
        $this->daftar(['nomor_kk' => '6271010101090004'])->assertSessionHasNoErrors();
        $this->lihatBaris('Sampit', ['pendaftar' => 4, 'menunggu' => 4, 'diterima' => 0, 'ditolak' => 0, 'kursiTerpakai' => 0, 'kuota' => 40, 'sisaKuota' => 40]);

        $this->putuskan($kodeA, 'terima');
        $this->putuskan($kodeB, 'tolak');

        $this->lihatBaris('Sampit', ['pendaftar' => 4, 'menunggu' => 2, 'diterima' => 1, 'ditolak' => 1, 'kursiTerpakai' => 2, 'kuota' => 40, 'sisaKuota' => 38]);
    }

    public function test_dashboard_membawa_program_aktif_dan_id_rute_untuk_saringan(): void
    {
        $this->actingAs($this->admin);
        $dashboard = $this->dashboardAdmin();

        $this->assertSame(['nama' => 'Mudik Gratis Lebaran 2027', 'jadwal' => 'buka', 'ditutupManual' => false], $dashboard['program']);
        $this->assertSame($this->idRute('Sampit'), array_column($dashboard['daftarRute'], 'id', 'nama')['Sampit']);
        $this->assertSame(
            [['nilai' => 'menunggu', 'label' => 'Menunggu'], ['nilai' => 'diterima', 'label' => 'Diterima'], ['nilai' => 'ditolak', 'label' => 'Ditolak']],
            $dashboard['daftarStatus'],
        );
    }

    public function test_dashboard_hanya_untuk_admin(): void
    {
        $this->actingAs($this->verifikator)->get('/admin')->assertForbidden();
    }
}
