<?php

namespace Tests\Feature;

use App\Models\Pendaftaran;
use App\Models\Penumpang;
use Carbon\Carbon;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

class PanduanTest extends TestCase
{
    use PendaftaranTerbuka;

    /** @return array<string, mixed> */
    private function panduan(): array
    {
        return $this->get('/panduan')->assertOk()
            ->assertInertia(fn ($halaman) => $halaman->component('panduan'))
            ->inertiaProps();
    }

    public function test_panduan_bisa_dibuka_tanpa_program_aktif(): void
    {
        $this->assertFalse($this->panduan()['pendaftaranBuka']);
    }

    public function test_panduan_tahu_pendaftaran_sedang_buka(): void
    {
        $this->siapkanPendaftaranTerbuka();

        $this->assertTrue($this->panduan()['pendaftaranBuka']);

        $this->travelTo(Carbon::parse('2027-03-01 09:00'));
        $this->assertFalse($this->panduan()['pendaftaranBuka']);
    }

    public function test_panduan_memakai_aturan_yang_sama_dengan_formulir(): void
    {
        $props = $this->panduan();

        $this->assertSame(Pendaftaran::MAKS_PENUMPANG, $props['maksPenumpang']);
        $this->assertSame(Penumpang::BATAS_USIA_BALITA, $props['batasUsiaBalita']);
    }

    public function test_panduan_menampilkan_kontak_bantuan_dari_konfigurasi(): void
    {
        config(['app.kontak_bantuan' => '6285111606665']);

        $this->assertSame(['teks' => '0851-1160-6665', 'whatsapp' => '6285111606665'], $this->panduan()['kontakBantuan']);
    }

    public function test_panduan_tanpa_kontak_bantuan_kalau_tidak_diatur(): void
    {
        config(['app.kontak_bantuan' => null]);

        $this->assertNull($this->panduan()['kontakBantuan']);
    }
}
