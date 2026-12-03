<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Bis;
use App\Models\Pendaftaran;
use App\Models\User;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

class KoreksiUsiaTest extends TestCase
{
    use PendaftaranTerbuka;

    private const DEWASA = ['nama' => 'Siti Aminah', 'nik' => '6271014505900002'];   // 36 th

    private const BALITA = ['nama' => 'Dimas Santoso', 'nik' => '6271011006250004']; // 1 th

    private User $verifikator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
        $this->verifikator = User::factory()->peran(Peran::Verifikator)->create();
    }

    /** Id penumpang hanya dipakai untuk menyusun URL; perilaku diperiksa lewat halaman. */
    private function urlKoreksi(string $kode, string $namaPenumpang): string
    {
        $pendaftaran = Pendaftaran::where('kode', $kode)->firstOrFail();
        $penumpang = $pendaftaran->penumpang()->where('nama', $namaPenumpang)->firstOrFail();

        return "/verifikator/pendaftaran/{$kode}/penumpang/{$penumpang->id}/usia";
    }

    /** @return array{usia: int, balita: bool, usiaNik: int|null} */
    private function usiaDiDetail(string $kode, string $nama): array
    {
        $penumpang = array_column($this->detailVerifikator($kode)['penumpang'], null, 'nama')[$nama];

        return ['usia' => $penumpang['usia'], 'balita' => $penumpang['balita'], 'usiaNik' => $penumpang['usiaNik']];
    }

    public function test_koreksi_usia_balita_menjadi_bukan_balita_memakai_kursi(): void
    {
        $kode = $this->kodeDari($this->daftar(['penumpang' => [self::DEWASA, self::BALITA]]));
        $this->diterimaVerifikator($kode);
        $this->assertKuota('Sampit', 39);

        $this->actingAs($this->verifikator)->post($this->urlKoreksi($kode, 'Dimas Santoso'), ['usia' => 5])
            ->assertRedirect("/verifikator/pendaftaran/{$kode}")->assertSessionHasNoErrors();

        $this->assertSame(['usia' => 5, 'balita' => false, 'usiaNik' => 1], $this->usiaDiDetail($kode, 'Dimas Santoso'));
        $this->post('/logout');
        $this->assertContains(['nama' => 'Dimas Santoso', 'usia' => 5, 'balita' => false], $this->halamanStatus($kode)['penumpang']);
        $this->assertNotContains(true, array_column($this->halamanStatus($kode)['penumpang'], 'balita'));
        $this->assertKuota('Sampit', 38);
    }

    public function test_koreksi_usia_dewasa_menjadi_balita_mengembalikan_kursi(): void
    {
        $kode = $this->kodeDari($this->daftar(['penumpang' => [self::DEWASA]]));

        $this->actingAs($this->verifikator)->post($this->urlKoreksi($kode, 'Siti Aminah'), ['usia' => 1])
            ->assertSessionHasNoErrors();
        $this->post('/logout');

        $this->assertPenumpangDiStatus($kode, [['Siti Aminah', 1, true]]);
        $this->assertKuota('Sampit', 40);
    }

    public function test_usia_koreksi_harus_angka_wajar(): void
    {
        $kode = $this->kodeDari($this->daftar());

        foreach (['', '-1', '121', 'lima'] as $usia) {
            $this->actingAs($this->verifikator)->post($this->urlKoreksi($kode, 'Siti Aminah'), ['usia' => $usia])
                ->assertSessionHasErrors('usia');
        }
    }

    public function test_koreksi_yang_membuat_kuota_terlampaui_ditolak(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/bis/'.Bis::where('nomor', 'S-01')->value('id'), ['nomor' => 'S-01', 'kapasitas' => 2]);
        $this->post('/logout');
        $kode = $this->kodeDari($this->daftar(['penumpang' => [self::DEWASA, self::BALITA]]));
        $lain = $this->kodeDari($this->daftar(['nomor_kk' => '6271010101090002', 'penumpang' => [self::DEWASA]]));
        $this->diterimaVerifikator($kode);
        $this->diterimaVerifikator($lain);

        $this->actingAs($this->verifikator)->post($this->urlKoreksi($kode, 'Dimas Santoso'), ['usia' => 5])
            ->assertSessionHasErrors(['usia' => 'Koreksi ini membuat Dimas Santoso memakai kursi, tetapi rute Sampit sudah penuh.']);

        $this->assertSame(['usia' => 1, 'balita' => true, 'usiaNik' => null], $this->usiaDiDetail($kode, 'Dimas Santoso'));
    }

    public function test_penumpang_harus_milik_pendaftaran_di_url(): void
    {
        $kodeA = $this->kodeDari($this->daftar());
        $kodeB = $this->kodeDari($this->daftar(['nomor_kk' => '6271010101090002']));

        $urlPenumpangA = $this->urlKoreksi($kodeA, 'Siti Aminah');
        $this->actingAs($this->verifikator)
            ->post(str_replace($kodeA, $kodeB, $urlPenumpangA), ['usia' => 5])
            ->assertNotFound();
    }

    public function test_koreksi_usia_hanya_oleh_verifikator(): void
    {
        $kode = $this->kodeDari($this->daftar());

        $this->actingAs($this->admin)->post($this->urlKoreksi($kode, 'Siti Aminah'), ['usia' => 5])->assertForbidden();
    }

    public function test_usia_tidak_bisa_dikoreksi_setelah_pendaftaran_ditolak(): void
    {
        $kode = $this->kodeDari($this->daftar());
        $url = $this->urlKoreksi($kode, 'Siti Aminah');
        $this->actingAs($this->verifikator)->post("/verifikator/pendaftaran/{$kode}/tolak", ['alasan' => 'kk_tidak_terbaca']);

        $this->post($url, ['usia' => 5])
            ->assertSessionHasErrors(['usia' => 'Usia hanya bisa dikoreksi untuk pendaftaran yang menunggu atau diterima.']);

        $this->assertSame(36, $this->usiaDiDetail($kode, 'Siti Aminah')['usia']);
    }
}
