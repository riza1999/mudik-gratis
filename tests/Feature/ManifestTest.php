<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use OpenSpout\Reader\XLSX\Reader;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\PembagianSampit;
use Tests\TestCase;
use ZipArchive;

/** Manifest per rute dan per bis. Rute Sampit: S-01 (5 kursi) dan S-02 (4 kursi). */
class ManifestTest extends TestCase
{
    use PembagianSampit;

    /** @var array<string, string> nama keluarga => kode pendaftaran */
    private array $kode = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPembagianSampit();
    }

    /** A (3 dewasa, 1 balita) → S-01; B (3 dewasa) → S-02. */
    private function buatPembagian(bool $umumkan = true): void
    {
        foreach (['A' => [3, 1], 'B' => [3, 0]] as $nama => [$dewasa, $balita]) {
            $this->kode[$nama] = $this->daftarKeluarga("Keluarga {$nama}", $dewasa, $balita);
            $this->terima($this->kode[$nama]);
        }
        $this->actingAs($this->admin)->post($this->urlRute())->assertSessionHasNoErrors();
        if ($umumkan) {
            $this->tutupPendaftaran();
            $this->post($this->urlRute().'/umumkan')->assertSessionHasNoErrors();
        }
    }

    private function urlManifest(): string
    {
        return '/admin/manifest/'.$this->idRute('Sampit');
    }

    private function urlManifestBis(string $format, string $nomor = 'S-01'): string
    {
        return '/admin/manifest/bis/'.$this->idBis($nomor).'/'.$format;
    }

    private function petugas(): User
    {
        return User::factory()->peran(Peran::PetugasCheckin)->create();
    }

    public function test_admin_melihat_manifest_per_bis(): void
    {
        $this->buatPembagian();

        $this->get($this->urlManifest())
            ->assertOk()
            ->assertSeeInOrder([
                'S-01', $this->kode['A'], 'Keluarga A dewasa', '41', '627101******0001',
                $this->kode['A'], 'Keluarga A balita', '1', 'Balita', '627101******0004',
                'S-02', $this->kode['B'], 'Keluarga B dewasa',
            ])
            ->assertDontSee('6271011505850001')
            ->assertSee($this->urlManifest().'/pdf')
            ->assertSee($this->urlManifest().'/xlsx')
            ->assertSee($this->urlManifestBis('pdf'))
            ->assertSee($this->urlManifestBis('xlsx'));

        $this->get($this->urlRute())->assertSee($this->urlManifest());
    }

    public function test_excel_per_rute_dan_per_bis(): void
    {
        $this->buatPembagian();

        $baris = $this->bacaExcel($this->get($this->urlManifest().'/xlsx'));
        $this->assertSame(['Bis', 'No', 'Kode pendaftaran', 'Nama penumpang', 'Usia', 'Balita', 'NIK'], $baris[0]);
        $this->assertCount(8, $baris);
        $this->assertSame(['S-01', 4, $this->kode['A'], 'Keluarga A balita', 1, 'Balita', '627101******0004'], $baris[4]);
        $this->assertSame(['S-02', 1, $this->kode['B'], 'Keluarga B dewasa', 41, '', '627101******0001'], $baris[5]);

        $baris = $this->bacaExcel($this->get($this->urlManifestBis('xlsx', 'S-02')));
        $this->assertCount(4, $baris);
        $this->assertSame(['S-02', 'S-02', 'S-02'], array_column(array_slice($baris, 1), 0));
    }

    public function test_nama_yang_diawali_sama_dengan_tidak_jadi_rumus_excel(): void
    {
        $this->terima($this->daftarKeluarga('=1+1', 1));
        $this->actingAs($this->admin)->post($this->urlRute());
        $this->tutupPendaftaran();
        $this->post($this->urlRute().'/umumkan')->assertSessionHasNoErrors();

        $baris = $this->bacaExcel($this->get($this->urlManifest().'/xlsx'));

        $this->assertSame('=1+1 dewasa', $baris[1][3]);
    }

    public function test_pdf_per_rute_dan_per_bis_punya_kolom_kehadiran(): void
    {
        $this->buatPembagian();

        $teks = $this->bacaPdf($this->get($this->urlManifestBis('pdf')));
        foreach (['S-01', 'Sampit', 'Hadir', 'Tanda tangan', $this->kode['A'], 'Keluarga A balita', 'Balita', '627101******0004'] as $isi) {
            $this->assertStringContainsString($isi, $teks);
        }
        $this->assertStringNotContainsString('Keluarga B', $teks);
        $this->assertStringNotContainsString('6271011505850001', $teks);

        $teks = $this->bacaPdf($this->get($this->urlManifest().'/pdf'));
        $this->assertStringContainsString('Keluarga A dewasa', $teks);
        $this->assertStringContainsString('Keluarga B dewasa', $teks);
    }

    public function test_ekspor_hanya_setelah_pembagian_diumumkan(): void
    {
        $this->buatPembagian(umumkan: false);

        foreach ([
            $this->urlManifest(), $this->urlManifest().'/pdf', $this->urlManifest().'/xlsx',
            $this->urlManifestBis('pdf'), $this->urlManifestBis('xlsx'),
        ] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->get($this->urlRute())->assertDontSee($this->urlManifest());
        $this->actingAs($this->petugas())->get('/checkin/bis/'.$this->idBis('S-01').'/manifest.pdf')->assertNotFound();
    }

    public function test_petugas_mengunduh_pdf_per_bis_saja(): void
    {
        $this->buatPembagian();
        $this->actingAs($this->petugas());
        $url = '/checkin/bis/'.$this->idBis('S-01').'/manifest.pdf';

        $this->assertSame($url, $this->get('/checkin/bis/'.$this->idBis('S-01'))->inertiaProps('manifest'));
        $this->assertStringContainsString('Keluarga A dewasa', $this->bacaPdf($this->get($url)));

        $this->get($this->urlManifest())->assertForbidden();
        $this->get($this->urlManifest().'/xlsx')->assertForbidden();
        $this->get($this->urlManifestBis('pdf'))->assertForbidden();
        $this->actingAs($this->verifikator)->get($url)->assertForbidden();
        $this->get($this->urlManifest().'/pdf')->assertForbidden();
    }

    public function test_unduhan_manifest_tercatat_di_log_audit(): void
    {
        $this->buatPembagian();
        $this->get($this->urlManifest().'/xlsx')->assertOk();
        $this->get($this->urlManifestBis('pdf'))->assertOk();

        $this->get('/admin/log')
            ->assertSee('Unduh manifest')
            ->assertSee('Pembagian Sampit')
            ->assertSee('Bis S-01 (Sampit)')
            ->assertSee('Excel')
            ->assertSee('PDF');
    }

    /**
     * @param  TestResponse<Response>  $respons
     * @return list<list<mixed>>
     */
    private function bacaExcel(TestResponse $respons): array
    {
        $respons->assertOk()->assertDownload();
        $file = (string) tempnam(sys_get_temp_dir(), 'manifest');
        file_put_contents($file, $respons->streamedContent());

        $reader = new Reader;
        $reader->open($file);
        $baris = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $baris[] = array_values($row->toArray());
            }
        }
        $reader->close();

        $zip = new ZipArchive;
        $zip->open($file);
        $this->assertStringNotContainsString('<f>', (string) $zip->getFromName('xl/worksheets/sheet1.xml'));
        $zip->close();
        unlink($file);

        return $baris;
    }

    /**
     * Teks yang tercetak di PDF: semua string di dalam content stream yang terkompresi.
     *
     * @param  TestResponse<Response>  $respons
     */
    private function bacaPdf(TestResponse $respons): string
    {
        $respons->assertOk()->assertDownload()->assertHeader('content-type', 'application/pdf');
        $pdf = (string) $respons->getContent();
        $this->assertStringStartsWith('%PDF', $pdf);

        preg_match_all('/stream\r?\n(.*?)\nendstream/s', $pdf, $stream);
        $isi = implode("\n", array_map(fn (string $s) => (string) @gzuncompress($s), $stream[1]));
        preg_match_all('/\(((?:\\\\.|[^\\\\)])*)\)/s', $isi, $teks);

        return stripslashes(implode(' ', $teks[1]));
    }
}
