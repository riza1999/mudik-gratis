<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Pendaftaran;
use App\Models\Penumpang;
use App\Models\Program;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\HalamanAdmin;
use Tests\Concerns\PembagianSampit;
use Tests\TestCase;

/** Arsip program: hanya-baca, tanpa file KK. */
class ArsipProgramTest extends TestCase
{
    use HalamanAdmin, PembagianSampit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPembagianSampit();
    }

    /** Keluarga A diterima di S-01, pendaftaran ditutup, lalu pembagian diumumkan. */
    private function keluargaDiumumkan(): string
    {
        $kode = $this->daftarKeluarga('Keluarga A', 2, 1);
        $this->terima($kode);
        $this->actingAs($this->admin)->post($this->urlRute())->assertSessionHasNoErrors();
        $this->tutupPendaftaran();
        $this->post($this->urlRute().'/umumkan')->assertSessionHasNoErrors();

        return $kode;
    }

    private function arsipkan(): string
    {
        $url = '/admin/arsip/'.Program::query()->value('id');
        $this->actingAs($this->admin)->post('/admin/program/arsip')->assertSessionHasNoErrors()->assertRedirect($url);

        return $url;
    }

    public function test_program_yang_pendaftarannya_masih_buka_tidak_bisa_diarsipkan(): void
    {
        $this->actingAs($this->admin)->post('/admin/program/arsip')->assertSessionHasErrors('program');

        $this->assertSame('Mudik Gratis Lebaran 2027', $this->programAdmin()['program']['nama']);
        $this->assertSame([], $this->halamanAdmin('/admin/arsip', 'admin/arsip-daftar')['daftar']);
    }

    public function test_mengarsipkan_mengalihkan_ke_halaman_arsip_dengan_pesan(): void
    {
        $this->actingAs($this->admin)->post('/admin/program/tutup');
        $url = '/admin/arsip/'.Program::query()->value('id');

        $this->post('/admin/program/arsip', [], ['X-Inertia' => 'true'])->assertRedirect($url);

        $this->assertSame('Program diarsipkan dan file KK dihapus.', $this->halamanAdmin($url, 'admin/arsip')['pesan']);
    }

    public function test_program_arsip_bisa_dibaca_dengan_ringkasan_per_rute(): void
    {
        $kode = $this->keluargaDiumumkan();

        $url = $this->arsipkan();

        $this->assertSame(
            [['id' => Program::query()->value('id'), 'nama' => 'Mudik Gratis Lebaran 2027', 'tanggalBerangkat' => '7 Maret 2027']],
            $this->halamanAdmin('/admin/arsip', 'admin/arsip-daftar')['daftar'],
        );
        // Pendaftar 1, menunggu 0, diterima 1, ditolak 0, kursi 2, kuota 9, tersisa 7.
        $this->assertSame([1, 0, 1, 0, 2, 9, 7], $this->ringkasanArsip($url, 'Sampit'));
        $halaman = $this->halamanAdmin($url, 'admin/arsip');
        $this->assertSame('Mudik Gratis Lebaran 2027', $halaman['program']['nama']);
        $this->assertSame('7 Maret 2027', $halaman['program']['tanggalBerangkat']);
        $this->assertNull($halaman['program']['dianonimkanPada']);
        $this->assertSame(
            [['kode' => $kode, 'nama' => 'Keluarga A', 'rute' => 'Sampit', 'jumlahPenumpang' => 3, 'status' => 'Diterima', 'bis' => 'S-01']],
            $halaman['daftar'],
        );
        // NIK, nomor KK, dan WhatsApp tidak ikut di halaman arsip.
        $pendaftaran = Pendaftaran::query()->where('kode', $kode)->firstOrFail();
        $respons = $this->get($url);
        foreach ([$pendaftaran->nomor_kk, $pendaftaran->nomor_whatsapp, $pendaftaran->nomorWhatsappLokal(), ...$pendaftaran->penumpang()->get()->pluck('nik')] as $rahasia) {
            $respons->assertDontSee($rahasia);
        }
        $detail = $this->detailAdmin($kode);
        $this->assertSame('Keluarga A', $detail['pendaftaran']['nama']);
        $this->assertSame(['id' => Program::query()->value('id'), 'nama' => 'Mudik Gratis Lebaran 2027'], $detail['arsip']);
        $this->assertNull($detail['fileKk']);
        $this->assertNull($detail['tautanWhatsapp']);
    }

    public function test_mengarsipkan_menghapus_semua_file_kk(): void
    {
        $kode = $this->keluargaDiumumkan();
        $this->assertCount(1, Storage::disk('kk')->allFiles());

        $this->arsipkan();

        $this->assertSame([], Storage::disk('kk')->allFiles());
        $this->get("/kk/{$kode}")->assertNotFound();
    }

    public function test_program_arsip_tidak_bisa_diubah(): void
    {
        $this->keluargaDiumumkan();
        $this->arsipkan();

        $this->put('/admin/program', [
            'nama' => 'Diganti', 'buka_pada' => '2027-02-01T08:00',
            'tutup_pada' => '2027-02-28T16:00', 'tanggal_berangkat' => '2027-03-07',
        ])->assertNotFound();
        $this->post('/admin/program/buka-kembali')->assertNotFound();
    }

    public function test_verifikator_tidak_bisa_memutuskan_pendaftaran_di_arsip(): void
    {
        $kode = $this->daftarKeluarga('Keluarga B', 1);
        $this->actingAs($this->admin)->post('/admin/program/tutup');
        $this->arsipkan();

        $this->actingAs($this->verifikator);
        $this->get("/verifikator/pendaftaran/{$kode}")->assertNotFound();
        $this->post("/verifikator/pendaftaran/{$kode}/terima")->assertNotFound();
        $this->post("/verifikator/pendaftaran/{$kode}/tolak", ['alasan' => 'lainnya', 'catatan' => 'x'])->assertNotFound();
        $this->assertStatusPendaftaran($kode, 'Menunggu verifikasi');
    }

    public function test_pembagian_check_in_dan_koreksi_usia_berhenti_setelah_arsip(): void
    {
        $kode = $this->keluargaDiumumkan();
        $idPenumpang = Penumpang::query()->value('id');
        $this->arsipkan();

        $this->post($this->urlRute())->assertNotFound();
        $this->post($this->urlRute().'/umumkan')->assertNotFound();
        $this->put("/admin/pendaftaran/{$kode}/bis", ['bis_id' => $this->idBis('S-02')])->assertNotFound();

        $this->actingAs($this->verifikator)
            ->post("/verifikator/pendaftaran/{$kode}/penumpang/{$idPenumpang}/usia", ['usia' => 30])->assertNotFound();

        $this->actingAs(User::factory()->peran(Peran::PetugasCheckin)->create())
            ->put("/checkin/penumpang/{$idPenumpang}", ['kehadiran' => 'hadir'])->assertNotFound();
    }

    public function test_nomor_bis_dan_kuota_arsip_tidak_berubah_saat_bis_diubah_kemudian(): void
    {
        $kode = $this->keluargaDiumumkan();
        $url = $this->arsipkan();

        $this->delete('/admin/bis/'.$this->idBis('S-01'))->assertSessionHasNoErrors();

        $this->assertSame([1, 0, 1, 0, 2, 9, 7], $this->ringkasanArsip($url, 'Sampit'));
        $this->assertSame('S-01', $this->halamanAdmin($url, 'admin/arsip')['daftar'][0]['bis']);
        $status = $this->halamanStatus($kode);
        $this->assertSame(['nomor' => 'S-01'], $status['bis']);
        $this->assertTrue($status['diarsipkan']);
        $this->assertNull($status['qr']);
    }

    public function test_setelah_arsip_admin_membuat_program_baru(): void
    {
        $this->keluargaDiumumkan();
        $this->arsipkan();

        $this->post('/admin/program', [
            'nama' => 'Mudik Gratis Natal 2027', 'buka_pada' => '2027-11-01T08:00',
            'tutup_pada' => '2027-12-01T16:00', 'tanggal_berangkat' => '2027-12-20',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Mudik Gratis Natal 2027', $this->beranda()['program']['nama']);
        $this->assertSame([], $this->daftarPendaftaranAdmin());
    }

    public function test_arsip_tercatat_di_log_audit(): void
    {
        $this->keluargaDiumumkan();
        $this->arsipkan();

        $this->assertLogBerurutan(['Program Mudik Gratis Lebaran 2027', '1 file KK dihapus'], '?aksi=arsip_program');
    }

    public function test_hanya_admin_yang_bisa_mengarsipkan_dan_membuka_arsip(): void
    {
        $this->actingAs(User::factory()->peran(Peran::Verifikator)->create());

        $this->post('/admin/program/arsip')->assertForbidden();
        $this->get('/admin/arsip')->assertForbidden();
    }
}
