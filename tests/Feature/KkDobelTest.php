<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

class KkDobelTest extends TestCase
{
    use PendaftaranTerbuka;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
    }

    public function test_nomor_kk_yang_sudah_punya_pendaftaran_menunggu_ditolak(): void
    {
        $this->daftar(['nomor_kk' => '6271010101090001'])->assertSessionHasNoErrors();

        $this->daftar(['nomor_kk' => '6271010101090001'])->assertSessionHasErrors([
            'nomor_kk' => 'Nomor KK ini sudah punya pendaftaran yang menunggu atau diterima. Cek statusnya dengan kode pendaftaran Anda.',
        ]);

        $this->get('/')->assertSeeInOrder(['Sampit', '40 kursi kosong, 1 orang menunggu verifikasi']);
        $this->assertCount(1, Storage::disk('kk')->allFiles());
    }

    public function test_nomor_kk_dobel_ditolak_walau_memilih_rute_lain(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/bis', ['rute_id' => $this->idRute('Buntok'), 'nomor' => 'B-01', 'kapasitas' => 30]);
        $this->post('/logout');

        $this->daftar(['nomor_kk' => '6271010101090001'])->assertSessionHasNoErrors();

        $this->daftar(['nomor_kk' => '6271010101090001', 'rute_id' => $this->idRute('Buntok')])
            ->assertSessionHasErrors('nomor_kk');
    }

    public function test_nik_yang_sama_di_kk_berbeda_tidak_dicek_dobel(): void
    {
        $penumpang = [['nama' => 'Siti Aminah', 'nik' => '6271014505900002']];

        $this->daftar(['nomor_kk' => '6271010101090001', 'penumpang' => $penumpang])->assertSessionHasNoErrors();
        $this->daftar(['nomor_kk' => '6271010101090002', 'penumpang' => $penumpang])->assertSessionHasNoErrors();
    }
}
