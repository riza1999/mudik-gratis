<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

class HalamanDepanTest extends TestCase
{
    use PendaftaranTerbuka;

    public function test_halaman_depan_bisa_dibuka_tanpa_login(): void
    {
        $this->assertNull($this->beranda()['program']);
    }

    public function test_beranda_tidak_membawa_data_pribadi_pendaftar(): void
    {
        $this->siapkanPendaftaranTerbuka();
        $this->daftar()->assertSessionHasNoErrors();

        $this->assertTanpaDataPribadi(
            $this->get('/')->assertOk(),
            'Siti Aminah', '6271010101090001', '6271014505900002', '081234567890', '6281234567890', '0812-3456-7890',
        );
    }

    public function test_beranda_hanya_membawa_nama_dan_peran_akun_yang_masuk(): void
    {
        $this->assertNull($this->beranda()['pengguna']);

        $this->actingAs(User::factory()->peran(Peran::Verifikator)->create(['name' => 'Vera']));

        $this->assertSame(['nama' => 'Vera', 'peran' => Peran::Verifikator->label()], $this->beranda()['pengguna']);
    }
}
