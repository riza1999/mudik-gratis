<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Tests\Concerns\HalamanAdmin;
use Tests\Concerns\HalamanStatus;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

/** Admin sebagai cadangan verifikator, dari detail pendaftaran di halaman admin. */
class VerifikasiAdminTest extends TestCase
{
    use HalamanAdmin, HalamanStatus, PendaftaranTerbuka;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
    }

    public function test_admin_menerima_pendaftaran_dan_tetap_di_halaman_detail(): void
    {
        $kode = $this->kodeDari($this->daftar());

        $this->actingAs($this->admin)
            ->post("/admin/pendaftaran/{$kode}/terima", ['versi' => $this->detailAdmin($kode)['pendaftaran']['versi']])
            ->assertSessionHasNoErrors()
            ->assertRedirect("/admin/pendaftaran/{$kode}")
            ->assertSessionHas('pesan', "Pendaftaran {$kode} Diterima.");

        $detail = $this->detailAdmin($kode);
        $this->assertSame('Diterima', $detail['pendaftaran']['status']);
        $this->assertFalse($detail['pendaftaran']['menunggu']);
        $this->assertSame(39, $detail['pendaftaran']['sisaKuota']);
        $this->assertLogBerurutan(['Terima']);
    }

    public function test_admin_menolak_hanya_dengan_alasan(): void
    {
        $kode = $this->kodeDari($this->daftar());
        $this->actingAs($this->admin);

        $this->post("/admin/pendaftaran/{$kode}/tolak")->assertSessionHasErrors('alasan');
        $this->assertSame('Menunggu verifikasi', $this->detailAdmin($kode)['pendaftaran']['status']);

        $this->post("/admin/pendaftaran/{$kode}/tolak", ['alasan' => 'kk_tidak_terbaca'])
            ->assertSessionHasNoErrors()
            ->assertRedirect("/admin/pendaftaran/{$kode}");

        $detail = $this->detailAdmin($kode)['pendaftaran'];
        $this->assertSame('Ditolak', $detail['status']);
        $this->assertNotNull($detail['alasanPenolakan']);
    }

    public function test_keputusan_yang_sudah_diambil_tidak_bisa_diubah_admin(): void
    {
        $kode = $this->kodeDari($this->daftar());
        $this->diterimaVerifikator($kode);

        $this->actingAs($this->admin)
            ->post("/admin/pendaftaran/{$kode}/tolak", ['alasan' => 'kk_tidak_terbaca'])
            ->assertSessionHasErrors('pendaftaran');

        $this->assertSame('Diterima', $this->detailAdmin($kode)['pendaftaran']['status']);
    }

    public function test_admin_mengoreksi_usia_penumpang(): void
    {
        $kode = $this->kodeDari($this->daftar());
        $this->actingAs($this->admin);
        $id = $this->detailAdmin($kode)['penumpang'][0]['id'];

        $this->post("/admin/pendaftaran/{$kode}/penumpang/{$id}/usia", ['usia' => 1])
            ->assertSessionHasNoErrors()
            ->assertRedirect("/admin/pendaftaran/{$kode}");

        $penumpang = $this->detailAdmin($kode)['penumpang'][0];
        $this->assertSame([1, true], [$penumpang['usia'], $penumpang['balita']]);
    }

    public function test_admin_mencari_pendaftaran_lewat_kode_nomor_kk_atau_nama(): void
    {
        $kode = $this->kodeDari($this->daftar([
            'penumpang' => [['nama' => 'Budi Santoso', 'nik' => '6271014505900002']],
        ]));
        $this->daftar(['nomor_kk' => '6271010101090002', 'nama_pendaftar' => 'Rahmat', 'penumpang' => [['nama' => 'Rahmat', 'nik' => '6271010101900003']]]);
        $this->actingAs($this->admin);

        foreach ([strtolower($kode), '6271010101090001', 'aminah', 'budi'] as $kata) {
            $this->assertSame(['Siti Aminah'], $this->daftarPendaftaranAdmin('?cari='.urlencode($kata)), $kata);
        }
        $this->assertSame([], $this->daftarPendaftaranAdmin('?cari=%25'));
        // Pencarian digabung dengan saringan lain.
        $this->assertSame([], $this->daftarPendaftaranAdmin('?cari=aminah&status=diterima'));
    }

    public function test_peran_lain_tidak_bisa_memutuskan_lewat_halaman_admin(): void
    {
        $kode = $this->kodeDari($this->daftar());

        foreach ([Peran::Verifikator, Peran::PetugasCheckin] as $peran) {
            $this->actingAs(User::factory()->peran($peran)->create())
                ->post("/admin/pendaftaran/{$kode}/terima")->assertForbidden();
        }
    }
}
