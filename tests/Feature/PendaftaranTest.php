<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Penumpang;
use App\Models\Rute;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PendaftaranTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->peran(Peran::Admin)->create();
        $this->actingAs($admin)->post('/admin/program', [
            'nama' => 'Mudik Gratis Lebaran 2027',
            'buka_pada' => '2027-02-01T08:00',
            'tutup_pada' => '2027-02-28T16:00',
            'tanggal_berangkat' => '2027-03-07',
        ])->assertSessionHasNoErrors();
        $this->post('/admin/bis', ['rute_id' => $this->idRute('Sampit'), 'nomor' => 'S-01', 'kapasitas' => 40])
            ->assertSessionHasNoErrors();
        $this->post('/logout');

        $this->travelTo(Carbon::parse('2027-02-10 09:00'));
    }

    private function idRute(string $nama): int
    {
        return Rute::where('nama', $nama)->value('id');
    }

    /**
     * @param  array<string, mixed>  $ubah
     * @return TestResponse<\Symfony\Component\HttpFoundation\Response>
     */
    private function daftar(array $ubah = []): TestResponse
    {
        return $this->post('/daftar', [
            'nomor_kk' => '6271010101090001',
            'nama_pendaftar' => 'Siti Aminah',
            'nomor_whatsapp' => '0812-3456-7890',
            'rute_id' => $this->idRute('Sampit'),
            'penumpang' => [['nama' => 'Siti Aminah', 'nik' => '6271014505900002']],
            'file_kk' => UploadedFile::fake()->create('kk.pdf', 300, 'application/pdf'),
            'setuju_pdp' => '1',
            ...$ubah,
        ]);
    }

    public function test_pendaftar_mengirim_formulir_lalu_melihat_halaman_status_menunggu(): void
    {
        $respons = $this->daftar()->assertSessionHasNoErrors();

        $kode = $this->kodeDari($respons);
        $this->get("/status/{$kode}")
            ->assertOk()
            ->assertSee($kode)
            ->assertSee('Menunggu verifikasi')
            ->assertSee('Palangkaraya → Sampit')
            ->assertSee('Siti Aminah');
    }

    public function test_kode_pendaftaran_acak_pendek_dan_berbeda_setiap_pendaftaran(): void
    {
        $kodeA = $this->kodeDari($this->daftar());
        $kodeB = $this->kodeDari($this->daftar(['nomor_kk' => '6271010101090002']));

        $this->assertMatchesRegularExpression('/^[2-9A-HJKMNP-Z]{8}$/', $kodeA);
        $this->assertMatchesRegularExpression('/^[2-9A-HJKMNP-Z]{8}$/', $kodeB);
        $this->assertNotSame($kodeA, $kodeB);
    }

    public function test_kode_bisa_diketik_dengan_huruf_kecil_dan_spasi(): void
    {
        $kode = $this->kodeDari($this->daftar());
        $diketik = strtolower(substr($kode, 0, 4).' '.substr($kode, 4));

        $this->get('/status?kode='.urlencode($diketik))->assertRedirect("/status/{$kode}");
    }

    public function test_kode_salah_menampilkan_tidak_ditemukan_tanpa_data(): void
    {
        $this->daftar();

        $this->get('/status/ZZZZ2222')
            ->assertNotFound()
            ->assertSee('Kode pendaftaran tidak ditemukan')
            ->assertDontSee('Siti Aminah')
            ->assertDontSee('Sampit');
    }

    public function test_status_tidak_menampilkan_nomor_kk_nik_atau_whatsapp(): void
    {
        $kode = $this->kodeDari($this->daftar());

        $this->get("/status/{$kode}")
            ->assertDontSee('6271010101090001')
            ->assertDontSee('6271014505900002')
            ->assertDontSee('81234567890');
    }

    /** @return array<string, array{\Closure(): UploadedFile}> */
    public static function fileKkDiterima(): array
    {
        return [
            'jpg' => [fn () => UploadedFile::fake()->image('kk.jpg')],
            'png' => [fn () => UploadedFile::fake()->image('kk.png')],
            'pdf tepat 5 MB' => [fn () => UploadedFile::fake()->create('kk.pdf', 5120, 'application/pdf')],
        ];
    }

    #[DataProvider('fileKkDiterima')]
    public function test_file_kk_jpg_png_pdf_sampai_5_mb_diterima(\Closure $file): void
    {
        $this->daftar(['file_kk' => $file()])->assertSessionHasNoErrors();
    }

    /** @return array<string, array{\Closure(): UploadedFile, string}> */
    public static function fileKkDitolak(): array
    {
        return [
            'lebih dari 5 MB' => [fn () => UploadedFile::fake()->create('kk.pdf', 5121, 'application/pdf'), 'Ukuran file KK maksimal 5 MB.'],
            'dokumen word' => [fn () => UploadedFile::fake()->create('kk.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'), 'File KK harus berformat JPG, PNG, atau PDF.'],
            'teks berganti nama jadi pdf' => [fn () => self::unggahanAsli('kk.pdf', 'ini teks biasa, bukan pdf'), 'File KK harus berformat JPG, PNG, atau PDF.'],
        ];
    }

    #[DataProvider('fileKkDitolak')]
    public function test_file_kk_lain_ditolak_dengan_pesan_jelas(\Closure $file, string $pesan): void
    {
        $this->daftar(['file_kk' => $file()])->assertSessionHasErrors(['file_kk' => $pesan]);

        Storage::disk('kk')->assertDirectoryEmpty('/');
    }

    public function test_file_kk_disimpan_terenkripsi_di_luar_folder_publik(): void
    {
        $isiAsli = '%PDF-1.4 isi KK keluarga Siti Aminah';
        $this->daftar(['file_kk' => self::unggahanAsli('kk.pdf', $isiAsli)])
            ->assertSessionHasNoErrors();

        $berkas = Storage::disk('kk')->allFiles();
        $this->assertCount(1, $berkas);
        $tersimpan = (string) Storage::disk('kk')->get($berkas[0]);
        $this->assertStringNotContainsString('Siti Aminah', $tersimpan);
        $this->assertStringNotContainsString('%PDF', $tersimpan);

        $this->get('/storage/'.$berkas[0])->assertNotFound();
        $this->get('/'.$berkas[0])->assertNotFound();
    }

    public function test_file_kk_dihapus_lagi_kalau_penyimpanan_data_gagal(): void
    {
        Penumpang::creating(fn () => throw new \RuntimeException('database bermasalah'));

        $this->withoutExceptionHandling();
        try {
            $this->daftar();
            $this->fail('Pengiriman seharusnya gagal.');
        } catch (\RuntimeException $e) {
            $this->assertSame('database bermasalah', $e->getMessage());
        }

        Storage::disk('kk')->assertDirectoryEmpty('/');
    }

    public function test_pengiriman_tanpa_persetujuan_pdp_ditolak(): void
    {
        $this->daftar(['setuju_pdp' => null])
            ->assertSessionHasErrors(['setuju_pdp' => 'Anda harus menyetujui pernyataan pemrosesan data pribadi.']);

        $this->get('/')->assertSeeInOrder(['Sampit', '40 kursi']);
    }

    public function test_isian_tidak_valid_ditolak_dengan_pesan_jelas(): void
    {
        $this->daftar([
            'nomor_kk' => '12345',
            'nomor_whatsapp' => '12',
            'penumpang' => [['nama' => '', 'nik' => '62710145059000']],
        ])->assertSessionHasErrors([
            'nomor_kk' => 'Nomor KK harus 16 digit angka.',
            'nomor_whatsapp',
            'penumpang.0.nama',
            'penumpang.0.nik' => 'NIK harus 16 digit angka.',
        ]);
    }

    public function test_sisa_kuota_rute_berkurang_sebanyak_penumpang_yang_menunggu(): void
    {
        $this->get('/')->assertSeeInOrder(['Sampit', '40 kursi', 'Buntok']);

        $this->daftar();

        $this->get('/')->assertSeeInOrder(['Sampit', '39 kursi', 'Buntok']);
        $this->get('/daftar')->assertSeeInOrder(['Sampit', 'sisa 39 kursi']);
    }

    /** @return array<string, array{string}> */
    public static function jamDiLuarJadwal(): array
    {
        return [
            'belum dibuka' => ['2027-01-31 12:00'],
            'sudah ditutup' => ['2027-02-28 16:00'],
        ];
    }

    #[DataProvider('jamDiLuarJadwal')]
    public function test_formulir_menolak_pengiriman_di_luar_jadwal(string $jam): void
    {
        $this->travelTo(Carbon::parse($jam));

        $this->get('/daftar')->assertOk()->assertSee('Pendaftaran sedang tidak dibuka')->assertDontSee('Kirim pendaftaran');
        $this->daftar()->assertRedirect('/daftar')->assertSessionHasErrors('formulir');

        Storage::disk('kk')->assertDirectoryEmpty('/');
        $this->get('/')->assertSeeInOrder(['Sampit', '40 kursi']);
    }

    public function test_formulir_menolak_pengiriman_setelah_tutup_manual(): void
    {
        $this->actingAs(User::where('peran', 'admin')->firstOrFail())->post('/admin/program/tutup');
        $this->post('/logout');

        $this->daftar()->assertSessionHasErrors('formulir');
        $this->get('/')->assertSeeInOrder(['Sampit', '40 kursi']);
    }

    /** Unggahan dari file sungguhan, supaya tipe file dikenali dari isinya (bukan dari nama). */
    private static function unggahanAsli(string $nama, string $isi): UploadedFile
    {
        $lokasi = tempnam(sys_get_temp_dir(), 'kk');
        file_put_contents($lokasi, $isi);

        return new UploadedFile($lokasi, $nama, null, null, true);
    }

    /** @param TestResponse<\Symfony\Component\HttpFoundation\Response> $respons */
    private function kodeDari(TestResponse $respons): string
    {
        $respons->assertRedirect();
        $this->assertSame(1, preg_match('#/status/([A-Z0-9]+)$#', (string) $respons->headers->get('Location'), $cocok));

        return $cocok[1];
    }
}
