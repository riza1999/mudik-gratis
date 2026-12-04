<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\HalamanAdmin;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

/** Daftar induk rute di menu Rute. Program aktif melayani keempat rute awal (Sampit berbis). */
class DaftarRuteTest extends TestCase
{
    use HalamanAdmin, PendaftaranTerbuka;

    private const AWAL = ['Pangkalan Bun', 'Sampit', 'Buntok', 'Kuala Kurun'];

    private const NATAL = [
        'nama' => 'Mudik Gratis Natal 2027', 'buka_pada' => '2027-11-01T08:00',
        'tutup_pada' => '2027-12-01T16:00', 'tanggal_berangkat' => '2027-12-20',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
        $this->actingAs($this->admin);
    }

    /** @return list<string> */
    private function daftarInduk(): array
    {
        return array_column($this->halamanAdmin('/admin/rute', 'admin/rute')['daftarRute'], 'nama');
    }

    /** @return TestResponse<Response> */
    private function tambah(string $nama): TestResponse
    {
        return $this->post('/admin/rute', ['nama' => $nama]);
    }

    /** @return TestResponse<Response> */
    private function hapus(string $nama): TestResponse
    {
        return $this->delete("/admin/rute/{$this->idRute($nama)}");
    }

    public function test_rute_baru_tampil_paling_akhir_dan_bisa_dipilih_di_program(): void
    {
        $this->tambah('Muara Teweh')->assertRedirect('/admin/rute')->assertSessionHasNoErrors();

        $this->assertSame([...self::AWAL, 'Muara Teweh'], $this->daftarInduk());
        $url = $this->buatProgramDisiapkan(self::NATAL);
        $this->pilihRute($url, 'Muara Teweh', 'Sampit');
        $this->assertSame(['Sampit', 'Muara Teweh'], array_column($this->programAdmin($url)['daftarRute'], 'nama'));
    }

    public function test_nama_rute_unik_dan_wajib_diisi(): void
    {
        $this->tambah('Sampit')->assertSessionHasErrors(['nama' => 'Nama rute ini sudah ada.']);
        $this->tambah('SAMPIT')->assertSessionHasErrors(['nama' => 'Nama rute ini sudah ada.']);
        $this->tambah('')->assertSessionHasErrors('nama');
        $this->put("/admin/rute/{$this->idRute('Buntok')}", ['nama' => 'Sampit'])
            ->assertSessionHasErrors(['nama' => 'Nama rute ini sudah ada.']);

        $this->assertSame(self::AWAL, $this->daftarInduk());
    }

    public function test_ganti_nama_juga_tampil_di_arsip(): void
    {
        $this->post($this->urlProgram('/tutup'))->assertSessionHasNoErrors();
        $this->post($this->urlProgram('/arsip'))->assertSessionHasNoErrors();

        $this->put("/admin/rute/{$this->idRute('Sampit')}", ['nama' => 'Sampit Kota'])
            ->assertRedirect('/admin/rute')->assertSessionHasNoErrors();

        $this->assertSame(['Pangkalan Bun', 'Sampit Kota', 'Buntok', 'Kuala Kurun'], $this->daftarInduk());
        $this->assertSame(40, $this->ringkasanArsip($this->urlProgram(), 'Sampit Kota')[5]);
    }

    public function test_rute_yang_belum_dipakai_bisa_dihapus(): void
    {
        $this->tambah('Muara Teweh');
        $url = $this->buatProgramDisiapkan(self::NATAL);
        // Dipilih lalu dikeluarkan lagi: tidak lagi dipakai.
        $this->pilihRute($url, 'Muara Teweh');
        $this->delete("{$url}/rute/{$this->idRute('Muara Teweh')}")->assertSessionHasNoErrors();

        $this->hapus('Muara Teweh')->assertRedirect('/admin/rute')->assertSessionHasNoErrors();

        $this->assertSame(self::AWAL, $this->daftarInduk());
    }

    public function test_rute_yang_dipakai_program_tidak_bisa_dihapus(): void
    {
        $this->tambah('Muara Teweh');
        $this->pilihRute($this->buatProgramDisiapkan(self::NATAL), 'Muara Teweh');

        // Dipilih saja (program disiapkan), dan dipilih serta berbis (program aktif).
        foreach (['Muara Teweh', 'Sampit'] as $rute) {
            $this->hapus($rute)->assertSessionHasErrors([
                'rute' => "Rute {$rute} tidak bisa dihapus: sudah dipakai program.",
            ]);
        }

        $this->assertSame([...self::AWAL, 'Muara Teweh'], $this->daftarInduk());
        $halaman = $this->halamanAdmin('/admin/rute', 'admin/rute')['daftarRute'];
        $this->assertSame([true, true, true, true, true], array_column($halaman, 'dipakai'));
    }

    public function test_perubahan_daftar_rute_tercatat_di_log_audit(): void
    {
        $this->tambah('Muara Teweh');
        $url = '/admin/rute/'.$this->idRute('Muara Teweh');
        $this->put($url, ['nama' => 'Puruk Cahu']);
        $this->put($url, ['nama' => 'Puruk Cahu']); // tidak berubah: tidak dicatat
        $this->delete($url);

        $catatan = fn (string $aksi) => array_map(
            fn (array $c) => [$c['objek'], $c['ringkasan']],
            $this->logAdmin("?aksi={$aksi}"),
        );
        $this->assertSame([['Rute Muara Teweh', null]], $catatan('tambah_rute'));
        $this->assertSame([['Rute Puruk Cahu', 'nama: Muara Teweh → Puruk Cahu']], $catatan('ubah_rute'));
        $this->assertSame([['Rute Puruk Cahu', null]], $catatan('hapus_rute'));
    }

    public function test_hanya_admin_yang_bisa_mengubah_daftar_rute(): void
    {
        $url = '/admin/rute/'.$this->idRute('Buntok');

        foreach ([Peran::Verifikator, Peran::PetugasCheckin] as $peran) {
            $this->actingAs(User::factory()->peran($peran)->create());
            $this->get('/admin/rute')->assertForbidden();
            $this->post('/admin/rute', ['nama' => 'X'])->assertForbidden();
            $this->put($url, ['nama' => 'X'])->assertForbidden();
            $this->delete($url)->assertForbidden();
        }
        $this->post('/logout');
        $this->get('/admin/rute')->assertRedirect('/login');
    }
}
