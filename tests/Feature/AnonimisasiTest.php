<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\HalamanAdmin;
use Tests\Concerns\PembagianSampit;
use Tests\TestCase;

/** Data pribadi dihapus 90 hari setelah keberangkatan (7 Maret 2027 + 90 hari = 5 Juni 2027). */
class AnonimisasiTest extends TestCase
{
    use HalamanAdmin, PembagianSampit;

    private string $kode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPembagianSampit();
        $this->kode = $this->daftarKeluarga('Keluarga A', 2);
        $this->terima($this->kode);
    }

    private function jalankan(string $waktu): void
    {
        $this->travelTo($waktu);
        $this->artisan('program:anonimkan')->assertSuccessful();
    }

    private function assertDianonimkan(): void
    {
        $this->actingAs($this->admin);
        $detail = $this->detailAdmin($this->kode);
        $this->assertNull($detail['pendaftaran']['nomorKk']);
        $this->assertNull($detail['pendaftaran']['whatsapp']);
        $this->assertNull($detail['penumpang'][0]['nik']);
        $this->assertNull($detail['tautanWhatsapp']);
        $this->assertTanpaDataPribadi($this->get("/admin/pendaftaran/{$this->kode}"), 'Keluarga A', '6271011505850001', '6271010101090001', '81234567890', 'wa.me');
        $this->assertTanpaDataPribadi($this->get("/status/{$this->kode}")->assertOk(), 'Keluarga A');
        $this->assertNull($this->halamanStatus($this->kode)['email']);
        $this->assertTanpaDataPribadi($this->get("/status/{$this->kode}"), 'siti@example.test');
        $this->assertContains(41, array_column($this->halamanStatus($this->kode)['penumpang'], 'usia'));
        $this->assertSame([], Storage::disk('kk')->allFiles());
    }

    public function test_sebelum_90_hari_data_pribadi_tetap_ada(): void
    {
        $this->jalankan('2027-06-04 23:59');

        $this->actingAs($this->admin);
        $detail = $this->detailAdmin($this->kode);
        $this->assertSame('Keluarga A', $detail['pendaftaran']['nama']);
        $this->assertSame('6271011505850001', $detail['penumpang'][0]['nik']);
        $this->assertCount(1, Storage::disk('kk')->allFiles());
    }

    public function test_hari_ke_90_program_yang_belum_diarsipkan_diarsipkan_dan_dianonimkan(): void
    {
        $url = $this->urlProgram();

        $this->jalankan('2027-06-05 00:30');

        $this->assertDianonimkan();
        $this->assertSame([1, 0, 1, 0, 2, 9, 7], $this->ringkasanArsip($url, 'Sampit'));
        $halaman = $this->halamanAdmin($url, 'admin/arsip');
        $this->assertSame('5 Juni 2027', $halaman['program']['dianonimkanPada']);
        $this->assertSame(['(dihapus)'], array_column($halaman['daftar'], 'nama'));
        $this->assertTanpaDataPribadi($this->get($url), 'Keluarga A');
        $this->assertNull($this->beranda()['program']);
    }

    public function test_program_yang_sudah_diarsipkan_ikut_dianonimkan(): void
    {
        $this->actingAs($this->admin)->post($this->urlProgram('/tutup'));
        $this->post($this->urlProgram('/arsip'))->assertSessionHasNoErrors();
        $this->post('/logout');

        $this->jalankan('2027-06-05 00:30');

        $this->assertDianonimkan();
    }

    public function test_program_disiapkan_tidak_diarsipkan_atau_dianonimkan(): void
    {
        $this->actingAs($this->admin);
        // Tanggal keliru: sudah lebih dari 90 hari saat tugas berjalan.
        $url = $this->buatProgramDisiapkan([
            'nama' => 'Rencana', 'buka_pada' => '2027-01-01T08:00',
            'tutup_pada' => '2027-01-02T08:00', 'tanggal_berangkat' => '2027-01-03',
        ]);
        $this->post('/logout');

        $this->jalankan('2027-06-05 00:30');

        $this->actingAs($this->admin);
        $this->assertSame('disiapkan', $this->programAdmin($url)['program']['status']);
    }

    public function test_anonimisasi_tercatat_sekali_di_log_audit(): void
    {
        $this->jalankan('2027-06-05 00:30');
        $this->jalankan('2027-06-06 00:30');

        $this->actingAs($this->admin);
        $this->assertSame(['1 pendaftaran dianonimkan'], array_column($this->logAdmin('?aksi=anonimkan_data'), 'ringkasan'));
    }

    public function test_anonimisasi_dijadwalkan_setiap_hari(): void
    {
        $jadwal = collect(app(Schedule::class)->events())
            ->first(fn ($tugas) => str_contains((string) $tugas->command, 'program:anonimkan'));

        $this->assertSame('30 0 * * *', $jadwal?->expression);
    }
}
