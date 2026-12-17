<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Bis;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

class KirimUlangTest extends TestCase
{
    use PendaftaranTerbuka;

    private const DEWASA = ['nama' => 'Siti Aminah', 'nik' => '6271014505900002'];

    private const ANAK = ['nama' => 'Rani Santoso', 'nik' => '6271015203180003'];

    private User $verifikator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
        $this->actingAs($this->admin)
            ->post($this->urlProgram('/bis'), ['rute_id' => $this->idRute('Buntok'), 'nomor' => 'B-01', 'kapasitas' => 30]);
        $this->post('/logout');
        $this->verifikator = User::factory()->peran(Peran::Verifikator)->create();
    }

    private function daftarLaluDitolak(string $nomorKk = '6271010101090001'): string
    {
        $kode = $this->kodeDari($this->daftar(['nomor_kk' => $nomorKk]));
        $this->actingAs($this->verifikator)
            ->post("/verifikator/pendaftaran/{$kode}/tolak", ['alasan' => 'data_tidak_sesuai_kk', 'catatan' => 'Nama di KK berbeda.'])
            ->assertSessionHasNoErrors();
        $this->post('/logout');

        return $kode;
    }

    /**
     * @param  array<string, mixed>  $ubah
     * @return TestResponse<Response>
     */
    private function kirimUlang(string $kode, array $ubah = []): TestResponse
    {
        return $this->put("/status/{$kode}", [
            'nomor_kk' => '6271010101090001',
            'nama_pendaftar' => 'Siti Aminah Rahman',
            'nomor_whatsapp' => '081234567890',
            'email' => 'siti@example.test',
            'rute_id' => $this->idRute('Buntok'),
            'penumpang' => [self::DEWASA, self::ANAK],
            'setuju_pdp' => '1',
            ...$ubah,
        ]);
    }

    public function test_halaman_status_ditolak_menawarkan_kirim_ulang_tanpa_membocorkan_nomor_lengkap(): void
    {
        $kode = $this->daftarLaluDitolak();

        $status = $this->halamanStatus($kode);
        $this->assertTrue($status['bisaDikirimUlang']);
        $this->assertStringContainsString('Nama di KK berbeda.', $status['alasanPenolakan']);
        $this->assertSame([
            'kode' => $kode,
            'alasanPenolakan' => $status['alasanPenolakan'],
            'namaPendaftar' => 'Siti Aminah',
            'ruteId' => $this->idRute('Sampit'),
            'nomorKkSamar' => '627101******0001',
            'whatsappSamar' => '0812****7890',
            'emailSamar' => 's***@example.test',
            'penumpang' => [['nama' => 'Siti Aminah', 'nikSamar' => '627101******0002']],
        ], $this->formulirKirimUlang($kode)['semula']);
        $this->assertTanpaDataPribadi($this->get("/status/{$kode}/kirim-ulang"), '6271010101090001', '6271014505900002', '81234567890');
    }

    public function test_formulir_pendaftaran_baru_tidak_membawa_data_lama(): void
    {
        $this->daftarLaluDitolak();

        $this->assertNull($this->formulirPendaftaran()['semula']);
    }

    public function test_pendaftaran_ditutup_saat_memperbaiki_pesannya_sampai_ke_halaman_status(): void
    {
        $kode = $this->daftarLaluDitolak();
        $this->travelTo(Carbon::parse('2027-03-01 09:00'));

        $this->from("/status/{$kode}/kirim-ulang")->followingRedirects()
            ->put("/status/{$kode}", ['nama_pendaftar' => 'Siti Aminah'])
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->component('status/lihat')
                ->where('errors.formulir', 'Pendaftaran sedang tidak dibuka.'));
    }

    public function test_kode_huruf_kecil_bisa_dipakai_untuk_kirim_ulang(): void
    {
        $kode = $this->daftarLaluDitolak();

        $this->get('/status/'.strtolower($kode).'/kirim-ulang')->assertOk();
        $this->kirimUlang(strtolower($kode))->assertSessionHasNoErrors();
    }

    public function test_keputusan_dari_halaman_verifikator_yang_basi_ditolak(): void
    {
        $kode = $this->kodeDari($this->daftar());
        $this->actingAs($this->verifikator);
        $versiLama = $this->detailVerifikator($kode)['pendaftaran']['versi'];
        $this->post("/verifikator/pendaftaran/{$kode}/tolak", ['alasan' => 'kk_tidak_terbaca', 'versi' => $versiLama]);
        $this->post('/logout');

        $this->travel(1)->minutes();
        $this->kirimUlang($kode)->assertSessionHasNoErrors();

        $this->actingAs($this->verifikator)->post("/verifikator/pendaftaran/{$kode}/terima", ['versi' => $versiLama])
            ->assertSessionHasErrors(['pendaftaran' => 'Pendaftaran ini sudah dikirim ulang dengan data baru. Muat ulang halaman sebelum memutuskan.']);
        $this->post('/logout');
        $this->assertStatusPendaftaran($kode, 'Menunggu verifikasi');
    }

    public function test_kirim_ulang_mengubah_data_penumpang_dan_rute_lalu_kembali_menunggu(): void
    {
        $kode = $this->daftarLaluDitolak();

        $this->kirimUlang($kode)->assertRedirect("/status/{$kode}")->assertSessionHasNoErrors();

        $this->assertStatusPendaftaran($kode, 'Menunggu verifikasi');
        $this->assertNull($this->halamanStatus($kode)['alasanPenolakan']);
        $this->assertSame('Buntok', $this->halamanStatus($kode)['rute']);
        $this->assertPenumpangDiStatus($kode, [['Siti Aminah', 36, false], ['Rani Santoso', 8, false]]);
        $this->assertKuota('Sampit', 40);
        $this->assertKuota('Buntok', 30, 2);
    }

    public function test_kirim_ulang_masuk_antrean_verifikator_lagi_di_belakang(): void
    {
        $kode = $this->daftarLaluDitolak();
        $this->travel(10)->minutes();
        $kodeLain = $this->kodeDari($this->daftar(['nomor_kk' => '6271010101090002', 'nama_pendaftar' => 'Pendaftar Lain', 'rute_id' => $this->idRute('Buntok')]));
        $this->travel(10)->minutes();

        $this->kirimUlang($kode)->assertSessionHasNoErrors();

        $this->actingAs($this->verifikator);

        // Kirim ulang pindah ke Buntok, di belakang yang diajukan sesudah pendaftaran pertamanya.
        $this->assertSame([$kodeLain, $kode], array_column($this->antreanVerifikator()['Buntok']['antrean'], 'kode'));
    }

    public function test_kirim_ulang_boleh_mengganti_file_kk_atau_mempertahankannya(): void
    {
        $kode = $this->daftarLaluDitolak();
        $this->assertCount(1, Storage::disk('kk')->allFiles());

        $this->kirimUlang($kode)->assertSessionHasNoErrors();
        $this->assertCount(1, Storage::disk('kk')->allFiles());

        $this->actingAs($this->verifikator)->post("/verifikator/pendaftaran/{$kode}/tolak", ['alasan' => 'kk_tidak_terbaca']);
        $this->post('/logout');
        $fileBaru = UploadedFile::fake()->image('kk-baru.png', 30, 30);
        $isiBaru = (string) file_get_contents($fileBaru->getPathname());

        $this->kirimUlang($kode, ['file_kk' => $fileBaru])->assertSessionHasNoErrors();

        $this->assertCount(1, Storage::disk('kk')->allFiles(), 'File KK lama dihapus setelah diganti.');
        $this->assertSame($isiBaru, $this->actingAs($this->verifikator)->get("/kk/{$kode}")->getContent());
    }

    public function test_kirim_ulang_memakai_kuota_lagi_dan_ditolak_kalau_rute_tidak_cukup(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/bis/'.Bis::where('nomor', 'B-01')->value('id'), ['nomor' => 'B-01', 'kapasitas' => 1]);
        $this->post('/logout');
        $kode = $this->daftarLaluDitolak();

        $this->kirimUlang($kode)->assertSessionHasErrors([
            'rute_id' => 'Kuota rute Buntok tidak cukup: sisa 1 kursi, pendaftaran ini butuh 2 kursi.',
        ]);

        $this->assertStatusPendaftaran($kode, 'Ditolak');
        $this->assertSame('Sampit', $this->halamanStatus($kode)['rute']);
    }

    public function test_kirim_ulang_mematuhi_aturan_satu_kk_satu_pendaftaran_aktif(): void
    {
        $kode = $this->daftarLaluDitolak();
        $this->daftar(['nomor_kk' => '6271010101090002'])->assertSessionHasNoErrors();

        $this->kirimUlang($kode, ['nomor_kk' => '6271010101090002'])->assertSessionHasErrors('nomor_kk');

        $this->daftar(['nomor_kk' => '6271010101090001'])->assertSessionHasNoErrors();
        $this->kirimUlang($kode)->assertSessionHasErrors('nomor_kk');
    }

    public function test_hanya_pendaftaran_ditolak_yang_bisa_dikirim_ulang(): void
    {
        $kode = $this->kodeDari($this->daftar());

        $this->assertFalse($this->halamanStatus($kode)['bisaDikirimUlang']);
        $this->get("/status/{$kode}/kirim-ulang")->assertRedirect("/status/{$kode}");
        $this->kirimUlang($kode)->assertSessionHasErrors(['formulir' => 'Hanya pendaftaran yang ditolak yang bisa diperbaiki dan dikirim ulang.']);
    }

    public function test_kirim_ulang_ditolak_saat_pendaftaran_tidak_buka(): void
    {
        $kode = $this->daftarLaluDitolak();
        $this->travelTo(Carbon::parse('2027-03-01 09:00'));

        $this->assertFalse($this->halamanStatus($kode)['bisaDikirimUlang']);
        $this->kirimUlang($kode)->assertSessionHasErrors(['formulir' => 'Pendaftaran sedang tidak dibuka.']);
        $this->assertStatusPendaftaran($kode, 'Ditolak');
    }

    public function test_kirim_ulang_tetap_wajib_persetujuan_pdp_dan_validasi_penumpang(): void
    {
        $kode = $this->daftarLaluDitolak();

        $this->kirimUlang($kode, [
            'setuju_pdp' => null,
            'penumpang' => [['nama' => 'Salah', 'nik' => '6271013102900001']],
        ])->assertSessionHasErrors(['setuju_pdp', 'penumpang.0.nik']);
    }
}
