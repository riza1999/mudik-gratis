<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Penumpang;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

class PendaftaranTest extends TestCase
{
    use PendaftaranTerbuka;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
    }

    public function test_pendaftar_mengirim_formulir_lalu_melihat_halaman_status_menunggu(): void
    {
        $kode = $this->kodeDari($this->daftar());
        $status = $this->halamanStatus($kode);

        $this->assertSame($kode, $status['kode']);
        $this->assertSame('Sampit', $status['rute']);
        $this->assertStatusPendaftaran($kode, 'Menunggu verifikasi');
        $this->assertPenumpangDiStatus($kode, [['Siti Aminah', 36, false]]);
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

        $respons = $this->get('/status/ZZZZ2222')
            ->assertNotFound()
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->component('status/cari')->where('tidakDitemukan', true));

        $this->assertTanpaDataPribadi($respons, 'Siti Aminah', 'Sampit');
    }

    public function test_halaman_cek_status_tanpa_kode_menampilkan_formulir_cari(): void
    {
        $this->get('/status')->assertOk()
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->component('status/cari')->where('tidakDitemukan', false));
    }

    /** @return array<string, array{string|null}> */
    public static function keputusan(): array
    {
        return ['menunggu' => [null], 'diterima' => ['terima'], 'ditolak' => ['tolak']];
    }

    #[DataProvider('keputusan')]
    public function test_status_tidak_menampilkan_nomor_kk_nik_atau_whatsapp(?string $keputusan): void
    {
        $kode = $this->kodeDari($this->daftar());
        if ($keputusan) {
            $this->actingAs(User::factory()->peran(Peran::Verifikator)->create())
                ->post("/verifikator/pendaftaran/{$kode}/{$keputusan}", ['alasan' => 'kk_tidak_terbaca'])
                ->assertSessionHasNoErrors();
            $this->post('/logout');
        }

        // Termasuk bentuk tersamar: halaman status tidak membawa nomor itu dalam bentuk apa pun.
        $this->assertTanpaDataPribadi(
            $this->get("/status/{$kode}")->assertOk(),
            '6271010101090001', '6271014505900002', '81234567890', '627101******0001', '627101******0002', '0812****7890',
        );
    }

    public function test_pesan_berhasil_sampai_ke_halaman_status_setelah_mengirim(): void
    {
        $kode = $this->kodeDari($this->daftar());

        $this->assertSame(
            'Pendaftaran terkirim. Simpan kode pendaftaran Anda untuk mengecek status.',
            $this->halamanStatus($kode)['pesan'],
        );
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

        $this->assertKuota('Sampit', 40);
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
            'penumpang.0.nama' => 'Nama penumpang 1 wajib diisi.',
            'penumpang.0.nik' => 'NIK penumpang 1 tidak valid. Periksa 16 digit dan tanggal lahirnya.',
        ]);
    }

    public function test_penumpang_yang_mendaftar_tampil_menunggu_verifikasi(): void
    {
        $this->assertKuota('Sampit', 40);

        $this->daftar();

        $teks = '40 kursi kosong, 1 orang menunggu verifikasi';
        $this->assertKuota('Sampit', 40, 1);
        $this->assertPilihanRute('Sampit', false, $teks);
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

        // Tanpa program, halaman hanya menampilkan bahwa pendaftaran tidak dibuka.
        $this->assertNull($this->formulirPendaftaran()['program']);
        $this->daftar()->assertRedirect('/daftar')->assertSessionHasErrors('formulir');

        Storage::disk('kk')->assertDirectoryEmpty('/');
        $this->assertKuota('Sampit', 40);
    }

    public function test_formulir_menolak_pengiriman_setelah_tutup_manual(): void
    {
        $this->actingAs($this->admin)->post($this->urlProgram('/tutup'));
        $this->post('/logout');

        $this->daftar()->assertSessionHasErrors('formulir');
        $this->assertKuota('Sampit', 40);
    }

    /** Unggahan dari file sungguhan, supaya tipe file dikenali dari isinya (bukan dari nama). */
    private static function unggahanAsli(string $nama, string $isi): UploadedFile
    {
        $lokasi = tempnam(sys_get_temp_dir(), 'kk');
        file_put_contents($lokasi, $isi);

        return new UploadedFile($lokasi, $nama, null, null, true);
    }
}
