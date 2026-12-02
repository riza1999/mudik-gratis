<?php

namespace Tests\Feature;

use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

/** Keberangkatan 7 Maret 2027. */
class PenumpangTest extends TestCase
{
    use PendaftaranTerbuka;

    private const AYAH = ['nama' => 'Budi Santoso', 'nik' => '6271011505850001'];     // 15 Mei 1985, 41 th

    private const IBU = ['nama' => 'Siti Aminah', 'nik' => '6271014505900002'];       // 5 Mei 1990, 36 th

    private const ANAK = ['nama' => 'Rani Santoso', 'nik' => '6271015203180003'];     // 12 Mar 2018, 8 th

    private const BALITA = ['nama' => 'Dimas Santoso', 'nik' => '6271011006250004'];  // 10 Jun 2025, 1 th

    private const TEPAT_DUA_TAHUN = ['nama' => 'Ayu Santoso', 'nik' => '6271014703250005']; // 7 Mar 2025, 2 th

    private const KOSONG = ['nama' => '', 'nik' => ''];

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
    }

    public function test_formulir_menyediakan_lima_baris_penumpang_dan_menjelaskan_balita(): void
    {
        $this->get('/daftar')
            ->assertSee('Penumpang 1')
            ->assertSee('Penumpang 5')
            ->assertDontSee('Penumpang 6')
            ->assertSee('Balita (di bawah 2 tahun pada tanggal keberangkatan) tidak memakai kursi, tetapi tetap dihitung dalam batas 5 penumpang.');
    }

    public function test_pendaftaran_dengan_beberapa_penumpang_menampilkan_usia_di_halaman_status(): void
    {
        $kode = $this->kodeDari($this->daftar([
            'penumpang' => [self::AYAH, self::IBU, self::ANAK, self::BALITA, self::KOSONG],
        ]));

        $this->get("/status/{$kode}")->assertSeeInOrder([
            'Budi Santoso', '41 tahun',
            'Siti Aminah', '36 tahun',
            'Rani Santoso', '8 tahun',
            'Dimas Santoso', '1 tahun', 'balita, tidak memakai kursi',
        ]);
    }

    public function test_baris_penumpang_kosong_diabaikan(): void
    {
        $kode = $this->kodeDari($this->daftar([
            'penumpang' => [self::KOSONG, self::IBU, self::KOSONG, self::KOSONG, self::KOSONG],
        ]));

        $this->get("/status/{$kode}")->assertSee('Siti Aminah')->assertSee('36 tahun');
    }

    public function test_lima_penumpang_diterima(): void
    {
        $this->daftar(['penumpang' => [self::AYAH, self::IBU, self::ANAK, self::BALITA, self::AYAH]])
            ->assertSessionHasNoErrors();
    }

    public function test_lebih_dari_lima_penumpang_ditolak(): void
    {
        $this->daftar(['penumpang' => [self::AYAH, self::IBU, self::ANAK, self::BALITA, self::AYAH, self::IBU]])
            ->assertSessionHasErrors(['penumpang' => 'Maksimal 5 penumpang dalam satu pendaftaran.']);
    }

    public function test_tanpa_penumpang_ditolak(): void
    {
        $this->daftar(['penumpang' => [self::KOSONG, self::KOSONG]])
            ->assertSessionHasErrors(['penumpang' => 'Isi minimal 1 penumpang.']);
    }

    public function test_nik_tidak_valid_ditolak_dengan_pesan_per_penumpang(): void
    {
        $this->daftar(['penumpang' => [
            self::AYAH,
            ['nama' => 'Tanggal Salah', 'nik' => '6271013102900001'],
            ['nama' => 'Kurang Digit', 'nik' => '627101150590000'],
            ['nama' => '', 'nik' => '6271015203180003'],
        ]])->assertSessionHasErrors([
            'penumpang.1.nik' => 'NIK penumpang 2 tidak valid. Periksa 16 digit dan tanggal lahirnya.',
            'penumpang.2.nik' => 'NIK penumpang 3 tidak valid. Periksa 16 digit dan tanggal lahirnya.',
            'penumpang.3.nama' => 'Nama penumpang 4 wajib diisi.',
        ])->assertSessionDoesntHaveErrors('penumpang.0.nik');
    }

    public function test_balita_tidak_memakai_kursi_di_sisa_kuota(): void
    {
        $this->daftar(['penumpang' => [self::AYAH, self::IBU, self::BALITA]])->assertSessionHasNoErrors();

        $this->get('/')->assertSeeInOrder(['Sampit', '40 kursi kosong, 2 orang menunggu verifikasi', 'Buntok']);
    }

    public function test_penumpang_tepat_2_tahun_bukan_balita_dan_memakai_kursi(): void
    {
        $kode = $this->kodeDari($this->daftar(['penumpang' => [self::IBU, self::TEPAT_DUA_TAHUN]]));

        $this->get("/status/{$kode}")->assertSeeInOrder(['Ayu Santoso', '2 tahun'])->assertDontSee('balita, tidak memakai kursi');
        $this->get('/')->assertSeeInOrder(['Sampit', '40 kursi kosong, 2 orang menunggu verifikasi', 'Buntok']);
    }

    public function test_usia_dihitung_ulang_saat_admin_mengubah_tanggal_keberangkatan(): void
    {
        $kode = $this->kodeDari($this->daftar(['penumpang' => [self::IBU, self::TEPAT_DUA_TAHUN]]));

        $this->actingAs($this->admin)->put('/admin/program', [
            'nama' => 'Mudik Gratis Lebaran 2027',
            'buka_pada' => '2027-02-01T08:00',
            'tutup_pada' => '2027-02-28T16:00',
            'tanggal_berangkat' => '2027-03-06',
        ])->assertSessionHasNoErrors();
        $this->post('/logout');

        $this->get("/status/{$kode}")->assertSeeInOrder(['Ayu Santoso', '1 tahun', 'balita, tidak memakai kursi']);
        $this->get('/')->assertSeeInOrder(['Sampit', '40 kursi kosong, 1 orang menunggu verifikasi', 'Buntok']);
    }

    public function test_isian_penumpang_yang_dirusak_ditolak_tanpa_galat_server(): void
    {
        $this->daftar(['penumpang' => [['nama' => ['x'], 'nik' => ['6271014505900002']]]])
            ->assertSessionHasErrors(['penumpang.0.nama', 'penumpang.0.nik']);
        $this->daftar(['penumpang' => 'bukan daftar'])
            ->assertSessionHasErrors('penumpang');
    }
}
