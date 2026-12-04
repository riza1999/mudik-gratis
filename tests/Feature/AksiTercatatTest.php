<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Bis;
use App\Models\Pendaftaran;
use App\Models\User;
use Tests\Concerns\HalamanAdmin;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

/** Setiap aksi admin dan verifikator muncul di log audit (dibaca admin di /admin/log). */
class AksiTercatatTest extends TestCase
{
    use HalamanAdmin, PendaftaranTerbuka;

    private User $verifikator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
        $this->admin->update(['name' => 'Kepala Bidang']);
        $this->verifikator = User::factory()->peran(Peran::Verifikator)->create(['name' => 'Vera Verifikator']);
    }

    /** @param list<string> $urutan */
    private function lihatDiLog(array $urutan, string $saring = ''): void
    {
        $this->actingAs($this->admin);
        $this->assertLogBerurutan($urutan, $saring);
    }

    public function test_pembuatan_dan_perubahan_program_tercatat(): void
    {
        $this->lihatDiLog(['Kepala Bidang', 'Buat program', 'Program Mudik Gratis Lebaran 2027', 'buka 2027-02-01 08:00, tutup 2027-02-28 16:00, berangkat 2027-03-07']);

        $this->actingAs($this->admin)->put($this->urlProgram(), [
            'nama' => 'Mudik Gratis Lebaran 2027',
            'buka_pada' => '2027-02-01T08:00',
            'tutup_pada' => '2027-02-28T16:00',
            'tanggal_berangkat' => '2027-03-06',
        ])->assertSessionHasNoErrors();

        $this->lihatDiLog(['Kepala Bidang', 'Ubah program', 'Program Mudik Gratis Lebaran 2027', 'tanggal keberangkatan: 2027-03-07 → 2027-03-06']);
    }

    public function test_aktivasi_dan_penghapusan_program_tercatat(): void
    {
        $this->actingAs($this->admin);
        $url = $this->buatProgramDisiapkan([
            'nama' => 'Mudik Gratis Natal 2027', 'buka_pada' => '2027-11-01T08:00',
            'tutup_pada' => '2027-12-01T16:00', 'tanggal_berangkat' => '2027-12-20',
        ]);
        $this->delete($url)->assertSessionHasNoErrors();

        $this->lihatDiLog(['Kepala Bidang', 'Hapus program', 'Program Mudik Gratis Natal 2027']);
        $this->lihatDiLog(['Kepala Bidang', 'Aktifkan program', 'Program Mudik Gratis Lebaran 2027']);
    }

    public function test_tutup_manual_dan_pembatalannya_tercatat(): void
    {
        $this->actingAs($this->admin)->post($this->urlProgram('/tutup'));
        $this->post($this->urlProgram('/buka-kembali'));

        $this->lihatDiLog(['Batalkan tutup manual', 'Program Mudik Gratis Lebaran 2027', 'Tutup manual', 'Program Mudik Gratis Lebaran 2027']);
    }

    public function test_perubahan_bis_tercatat(): void
    {
        $this->actingAs($this->admin)->post($this->urlProgram('/bis'), ['rute_id' => $this->idRute('Sampit'), 'nomor' => 'S-02', 'kapasitas' => 5]);
        $this->put('/admin/bis/'.Bis::where('nomor', 'S-01')->value('id'), ['nomor' => 'S-01', 'kapasitas' => 35]);
        $this->delete('/admin/bis/'.Bis::where('nomor', 'S-02')->value('id'));

        $this->lihatDiLog([
            'Hapus bis', 'Bis S-02 (Sampit, Mudik Gratis Lebaran 2027)', 'kapasitas 5',
            'Ubah bis', 'Bis S-01 (Sampit, Mudik Gratis Lebaran 2027)', 'kapasitas: 40 → 35',
            'Tambah bis', 'Bis S-02 (Sampit, Mudik Gratis Lebaran 2027)', 'kapasitas 5',
        ]);
    }

    public function test_pengelolaan_akun_tercatat_tanpa_kata_sandi(): void
    {
        $this->actingAs($this->admin)->post('/admin/akun', [
            'name' => 'Budi', 'username' => 'budi', 'peran' => 'verifikator', 'password' => 'rahasia123',
        ]);
        $budi = User::where('username', 'budi')->firstOrFail();
        $this->patch("/admin/akun/{$budi->id}/aktif", ['aktif' => '0']);
        $this->patch("/admin/akun/{$budi->id}/aktif", ['aktif' => '1']);
        $this->put("/admin/akun/{$budi->id}/password", ['password' => 'barubaru99']);

        $this->lihatDiLog([
            'Ganti kata sandi', 'Akun budi',
            'Aktifkan akun', 'Akun budi',
            'Nonaktifkan akun', 'Akun budi',
            'Buat akun', 'Akun budi', 'Verifikator',
        ]);
        $this->assertTanpaDataPribadi($this->get('/admin/log'), 'rahasia123', 'barubaru99');
    }

    public function test_log_tidak_memuat_nama_atau_nik_penumpang(): void
    {
        $kode = $this->kodeDari($this->daftar(['penumpang' => [['nama' => 'Dimas Santoso', 'nik' => '6271011006250004']]]));
        $dimas = Pendaftaran::where('kode', $kode)->firstOrFail()->penumpang()->value('id');
        $this->actingAs($this->verifikator)->post("/verifikator/pendaftaran/{$kode}/penumpang/{$dimas}/usia", ['usia' => 5]);
        $this->post('/logout');

        $this->actingAs($this->admin);
        $this->assertStringContainsString('Koreksi usia', $this->isiLog());
        $this->assertTanpaDataPribadi($this->get('/admin/log'), 'Dimas', '6271011006250004');
    }

    public function test_keputusan_verifikator_koreksi_usia_dan_buka_file_kk_tercatat(): void
    {
        $kodeA = $this->kodeDari($this->daftar([
            'penumpang' => [['nama' => 'Siti Aminah', 'nik' => '6271014505900002'], ['nama' => 'Dimas Santoso', 'nik' => '6271011006250004']],
        ]));
        $kodeB = $this->kodeDari($this->daftar(['nomor_kk' => '6271010101090002']));
        $dimas = Pendaftaran::where('kode', $kodeA)->firstOrFail()->penumpang()->where('nama', 'Dimas Santoso')->value('id');

        $this->actingAs($this->verifikator);
        $this->get("/kk/{$kodeA}")->assertOk();
        $this->post("/verifikator/pendaftaran/{$kodeA}/penumpang/{$dimas}/usia", ['usia' => 5])->assertSessionHasNoErrors();
        $this->post("/verifikator/pendaftaran/{$kodeA}/terima")->assertSessionHasNoErrors();
        $this->post("/verifikator/pendaftaran/{$kodeB}/tolak", ['alasan' => 'kk_tidak_terbaca', 'catatan' => 'Terpotong.'])->assertSessionHasNoErrors();
        $this->post('/logout');

        $this->lihatDiLog([
            'Vera Verifikator', 'Tolak pendaftaran', "Pendaftaran {$kodeB}", 'File KK tidak terbaca atau buram (dengan keterangan)',
            'Vera Verifikator', 'Terima pendaftaran', "Pendaftaran {$kodeA}",
            'Vera Verifikator', 'Koreksi usia', "Pendaftaran {$kodeA}", 'penumpang 2: 1 → 5 tahun',
            'Vera Verifikator', 'Buka file KK', "Pendaftaran {$kodeA}",
        ]);
    }

    public function test_keputusan_yang_gagal_tidak_tercatat(): void
    {
        $kode = $this->kodeDari($this->daftar());
        $this->actingAs($this->verifikator)->post("/verifikator/pendaftaran/{$kode}/terima");
        $this->post("/verifikator/pendaftaran/{$kode}/tolak", ['alasan' => 'kk_tidak_terbaca'])->assertSessionHasErrors('pendaftaran');
        $this->post('/logout');

        $this->actingAs($this->admin);
        $this->assertSame(["Pendaftaran {$kode}"], array_column($this->logAdmin('?aksi=terima'), 'objek'));
        $this->assertSame([], $this->logAdmin('?aksi=tolak'));
    }

    public function test_teks_bebas_penolakan_tidak_masuk_log(): void
    {
        $kode = $this->kodeDari($this->daftar());
        $this->actingAs($this->verifikator)->post("/verifikator/pendaftaran/{$kode}/tolak", [
            'alasan' => 'lainnya', 'catatan' => 'NIK Siti 6271014505900002 tidak ada di KK.',
        ])->assertSessionHasNoErrors();
        $this->post('/logout');

        $this->actingAs($this->admin);
        $this->assertStringContainsString('Lainnya (dengan keterangan)', $this->isiLog('?aksi=tolak'));
        $this->assertTanpaDataPribadi($this->get('/admin/log?aksi=tolak'), '6271014505900002', 'Siti');
    }

    public function test_aksi_tanpa_perubahan_tidak_dicatat(): void
    {
        $kode = $this->kodeDari($this->daftar());
        $penumpang = Pendaftaran::where('kode', $kode)->firstOrFail()->penumpang()->value('id');

        $this->actingAs($this->admin)->post($this->urlProgram('/buka-kembali'));
        $this->put('/admin/bis/'.Bis::where('nomor', 'S-01')->value('id'), ['nomor' => 'S-01', 'kapasitas' => 40]);
        $this->actingAs($this->verifikator)->post("/verifikator/pendaftaran/{$kode}/penumpang/{$penumpang}/usia", ['usia' => 36]);
        $this->post('/logout');

        $this->actingAs($this->admin);
        $this->assertSame([], $this->logAdmin('?aksi=batalkan_tutup_manual'));
        $this->assertSame([], $this->logAdmin('?aksi=ubah_bis'));
        $this->assertSame([], $this->logAdmin('?aksi=koreksi_usia'));
    }
}
