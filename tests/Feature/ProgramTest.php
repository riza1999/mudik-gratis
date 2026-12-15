<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Program;
use App\Models\User;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\HalamanAdmin;
use Tests\TestCase;

class ProgramTest extends TestCase
{
    use HalamanAdmin;

    private const PROGRAM = [
        'nama' => 'Mudik Gratis Lebaran 2027',
        'buka_pada' => '2027-02-01T08:00',
        'tutup_pada' => '2027-02-28T16:00',
        'tanggal_berangkat' => '2027-03-07',
    ];

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->peran(Peran::Admin)->create();
    }

    private const NATAL = [
        'nama' => 'Mudik Gratis Natal 2027',
        'buka_pada' => '2027-02-10T08:00',
        'tutup_pada' => '2027-12-01T16:00',
        'tanggal_berangkat' => '2027-12-20',
    ];

    /** @param array<string, string> $ubah */
    private function buatProgram(array $ubah = []): void
    {
        $this->actingAs($this->admin);
        $this->buatProgramAktif([...self::PROGRAM, ...$ubah]);
        $this->post('/logout');
    }

    public function test_halaman_depan_tanpa_program_menampilkan_pesan(): void
    {
        $beranda = $this->beranda();

        $this->assertNull($beranda['program']);
        $this->assertSame([], $beranda['rute']);
    }

    public function test_admin_membuat_program_yang_tampil_di_halaman_depan_dengan_empat_rute(): void
    {
        $this->buatProgram();

        $beranda = $this->beranda();

        $this->assertSame('Mudik Gratis Lebaran 2027', $beranda['program']['nama']);
        $this->assertSame('1 Februari 2027 08.00', $beranda['program']['bukaPada']);
        $this->assertSame('28 Februari 2027 16.00', $beranda['program']['tutupPada']);
        $this->assertSame('Minggu, 7 Maret 2027', $beranda['program']['tanggalBerangkat']);
        $this->assertSame(['Pangkalan Bun', 'Sampit', 'Buntok', 'Kuala Kurun'], array_column($beranda['rute'], 'nama'));
    }

    public function test_program_disiapkan_tidak_terlihat_publik(): void
    {
        $this->travelTo(Carbon::parse('2027-02-15 12:00'));
        $this->actingAs($this->admin);
        $this->buatProgramDisiapkan(self::PROGRAM);
        $this->post('/logout');

        $this->assertNull($this->beranda()['program']);
        $this->assertNull($this->formulirPendaftaran()['program']);
        $this->actingAs($this->admin);
        $this->assertNull($this->dashboardAdmin()['program']);
    }

    public function test_admin_menyiapkan_beberapa_program_juga_saat_ada_program_aktif(): void
    {
        $this->actingAs($this->admin);
        $this->buatProgramAktif(self::PROGRAM);
        // Jadwal tumpang tindih diterima.
        $this->buatProgramDisiapkan(self::NATAL);
        $this->buatProgramDisiapkan([...self::NATAL, 'nama' => 'Mudik Gratis Lebaran 2028', 'tanggal_berangkat' => '2028-03-01']);

        $this->assertSame(
            ['Mudik Gratis Lebaran 2028' => 'disiapkan', 'Mudik Gratis Natal 2027' => 'disiapkan', 'Mudik Gratis Lebaran 2027' => 'aktif'],
            array_column($this->daftarProgramAdmin(), 'status', 'nama'),
        );
        $this->assertSame('Mudik Gratis Lebaran 2027', $this->beranda()['program']['nama']);
    }

    public function test_aktivasi_ditolak_selama_ada_program_aktif_lain(): void
    {
        $this->actingAs($this->admin);
        $this->buatProgramAktif(self::PROGRAM);
        $url = $this->buatProgramDisiapkan(self::NATAL);

        $this->assertFalse($this->programAdmin($url)['bisaAktifkan']);
        $this->post("{$url}/aktifkan")->assertSessionHasErrors([
            'program' => 'Masih ada program aktif: Mudik Gratis Lebaran 2027. Arsipkan dulu.',
        ]);

        $this->assertSame('disiapkan', $this->programAdmin($url)['program']['status']);
        $this->assertSame('Mudik Gratis Lebaran 2027', $this->beranda()['program']['nama']);
    }

    public function test_aktivasi_ditolak_kalau_jadwal_tutup_sudah_lewat(): void
    {
        $this->travelTo(Carbon::parse('2027-02-28 16:00'));
        $this->actingAs($this->admin);
        $url = $this->buatProgramDisiapkan(self::PROGRAM);

        $this->post("{$url}/aktifkan")->assertSessionHasErrors('program');

        $this->assertNull($this->beranda()['program']);
    }

    public function test_program_aktif_tidak_bisa_diaktifkan_lagi_atau_dihapus(): void
    {
        $this->actingAs($this->admin);
        $url = $this->buatProgramAktif(self::PROGRAM);

        $this->post("{$url}/aktifkan")->assertSessionHasErrors('program');
        $this->delete($url)->assertSessionHasErrors('program');

        $this->assertSame('aktif', $this->programAdmin($url)['program']['status']);
    }

    public function test_program_diarsipkan_tidak_bisa_diaktifkan_atau_dihapus(): void
    {
        $this->actingAs($this->admin);
        $url = $this->buatProgramAktif(self::PROGRAM);
        $this->post("{$url}/tutup");
        $this->post("{$url}/arsip")->assertSessionHasNoErrors();

        $this->post("{$url}/aktifkan")->assertSessionHasErrors('program');
        $this->delete($url)->assertSessionHasErrors('program');

        $this->assertSame(['diarsipkan'], array_column($this->daftarProgramAdmin(), 'status'));
    }

    public function test_admin_mengubah_dan_menghapus_program_disiapkan(): void
    {
        $this->actingAs($this->admin);
        $url = $this->buatProgramDisiapkan(self::PROGRAM);

        $this->put($url, [...self::PROGRAM, 'nama' => 'Ganti Nama'])->assertRedirect($url)->assertSessionHasNoErrors();
        $this->assertSame('Ganti Nama', $this->programAdmin($url)['program']['nama']);

        $this->delete($url)->assertRedirect('/admin/program')->assertSessionHasNoErrors();
        $this->assertSame([], $this->daftarProgramAdmin());
        $this->get($url)->assertNotFound();
    }

    public function test_tutup_buka_kembali_dan_arsip_hanya_untuk_program_aktif(): void
    {
        $this->travelTo(Carbon::parse('2027-02-15 12:00'));
        $this->actingAs($this->admin);
        $url = $this->buatProgramDisiapkan(self::PROGRAM);

        $this->post("{$url}/tutup")->assertNotFound();
        $this->post("{$url}/buka-kembali")->assertNotFound();
        $this->post("{$url}/arsip")->assertNotFound();

        $halaman = $this->programAdmin($url);
        $this->assertSame([false, false, false, true], [$halaman['bisaTutup'], $halaman['bisaBukaKembali'], $halaman['bisaArsip'], $halaman['bisaAktifkan']]);
    }

    public function test_admin_mengubah_program_aktif(): void
    {
        $this->buatProgram();

        $this->actingAs($this->admin)->put($this->urlProgram(), [
            'nama' => 'Mudik Gratis Natal 2027',
            'buka_pada' => '2027-11-01T08:00',
            'tutup_pada' => '2027-12-01T16:00',
            'tanggal_berangkat' => '2027-12-20',
        ])->assertRedirect($this->urlProgram())->assertSessionHasNoErrors();

        $program = $this->beranda()['program'];

        $this->assertSame('Mudik Gratis Natal 2027', $program['nama']);
        $this->assertSame('Senin, 20 Desember 2027', $program['tanggalBerangkat']);
    }

    public function test_jadwal_tutup_harus_setelah_jadwal_buka(): void
    {
        $this->actingAs($this->admin)->post('/admin/program', [
            'nama' => 'Salah Jadwal',
            'buka_pada' => '2027-02-28T16:00',
            'tutup_pada' => '2027-02-01T08:00',
            'tanggal_berangkat' => '2027-03-07',
        ])->assertSessionHasErrors('tutup_pada');
    }

    /** @return array<string, array{string, string}> */
    public static function jamDanStatus(): array
    {
        return [
            'sebelum jadwal buka' => ['2027-02-01 07:59:59', 'belum_dibuka'],
            'tepat jadwal buka' => ['2027-02-01 08:00:00', 'buka'],
            'di antara jadwal' => ['2027-02-15 12:00:00', 'buka'],
            'tepat jadwal tutup' => ['2027-02-28 16:00:00', 'ditutup'],
            'setelah jadwal tutup' => ['2027-03-01 09:00:00', 'ditutup'],
        ];
    }

    #[DataProvider('jamDanStatus')]
    public function test_status_pendaftaran_mengikuti_jadwal(string $jam, string $status): void
    {
        $this->buatProgram();

        $this->travelTo(Carbon::parse($jam));

        $this->assertStatusJadwal($status);
        $this->assertSame('28 Februari 2027 16.00', $this->beranda()['program']['tutupPada']);
    }

    public function test_admin_menutup_pendaftaran_manual_sebelum_jadwal_tutup(): void
    {
        $this->travelTo(Carbon::parse('2027-02-15 12:00'));
        $this->buatProgram();
        $this->assertStatusJadwal('buka');

        $this->actingAs($this->admin)->post($this->urlProgram('/tutup'))->assertRedirect($this->urlProgram());
        $this->post('/logout');

        $this->assertStatusJadwal('ditutup');
    }

    public function test_keberangkatan_boleh_di_hari_yang_sama_dengan_jadwal_tutup(): void
    {
        $this->buatProgram(['tanggal_berangkat' => '2027-02-28']);

        $this->assertSame('Minggu, 28 Februari 2027', $this->beranda()['program']['tanggalBerangkat']);
    }

    public function test_keberangkatan_tidak_boleh_sebelum_hari_jadwal_tutup(): void
    {
        $this->actingAs($this->admin)->post('/admin/program', [...self::PROGRAM, 'tanggal_berangkat' => '2027-02-27'])
            ->assertSessionHasErrors('tanggal_berangkat');
    }

    public function test_admin_membuka_kembali_pendaftaran_yang_ditutup_manual(): void
    {
        $this->travelTo(Carbon::parse('2027-02-15 12:00'));
        $this->buatProgram();
        $this->actingAs($this->admin)->post($this->urlProgram('/tutup'));

        $this->post($this->urlProgram('/buka-kembali'))->assertRedirect($this->urlProgram());
        $this->post('/logout');

        $this->assertStatusJadwal('buka');
        $this->assertSame('28 Februari 2027 16.00', $this->beranda()['program']['tutupPada']);
    }

    public function test_halaman_program_membawa_isian_dan_aksi_sesuai_jadwal(): void
    {
        $this->actingAs($this->admin);
        $this->assertSame([], $this->daftarProgramAdmin());

        $this->travelTo(Carbon::parse('2027-02-15 12:00'));
        $this->buatProgram();
        $this->actingAs($this->admin);

        $halaman = $this->programAdmin();
        $this->assertSame(['id' => Program::query()->value('id'), ...self::PROGRAM, 'status' => 'aktif', 'jadwal' => 'buka', 'ditutupManual' => false], $halaman['program']);
        $this->assertSame([true, false, false], [$halaman['bisaTutup'], $halaman['bisaBukaKembali'], $halaman['bisaArsip']]);

        $this->post($this->urlProgram('/tutup'));

        $halaman = $this->programAdmin();
        $this->assertSame('ditutup', $halaman['program']['jadwal']);
        $this->assertSame([false, true, true], [$halaman['bisaTutup'], $halaman['bisaBukaKembali'], $halaman['bisaArsip']]);
    }

    public function test_tutup_manual_ditolak_sebelum_pendaftaran_dibuka(): void
    {
        $this->travelTo(Carbon::parse('2027-01-15 12:00'));
        $this->buatProgram();

        $this->actingAs($this->admin);
        $this->assertFalse($this->programAdmin()['bisaTutup']);
        $this->post($this->urlProgram('/tutup'))->assertSessionHasErrors('program');
        $this->post('/logout');

        $this->assertStatusJadwal('belum_dibuka');
    }
}
