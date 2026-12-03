<?php

namespace Tests\Feature;

use App\Enums\Peran;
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

    /** @param array<string, string> $ubah */
    private function buatProgram(array $ubah = []): void
    {
        $this->actingAs($this->admin)->post('/admin/program', [...self::PROGRAM, ...$ubah])->assertRedirect('/admin/program')->assertSessionHasNoErrors();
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

    public function test_hanya_boleh_ada_satu_program_aktif(): void
    {
        $this->buatProgram();

        $this->actingAs($this->admin)->post('/admin/program', [...self::PROGRAM, 'nama' => 'Program Kedua'])
            ->assertSessionHasErrors('nama');

        $this->assertSame('Mudik Gratis Lebaran 2027', $this->beranda()['program']['nama']);
    }

    public function test_admin_mengubah_program_aktif(): void
    {
        $this->buatProgram();

        $this->actingAs($this->admin)->put('/admin/program', [
            'nama' => 'Mudik Gratis Natal 2027',
            'buka_pada' => '2027-11-01T08:00',
            'tutup_pada' => '2027-12-01T16:00',
            'tanggal_berangkat' => '2027-12-20',
        ])->assertRedirect('/admin/program')->assertSessionHasNoErrors();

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

        $this->actingAs($this->admin)->post('/admin/program/tutup')->assertRedirect('/admin/program');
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
        $this->actingAs($this->admin)->post('/admin/program/tutup');

        $this->post('/admin/program/buka-kembali')->assertRedirect('/admin/program');
        $this->post('/logout');

        $this->assertStatusJadwal('buka');
        $this->assertSame('28 Februari 2027 16.00', $this->beranda()['program']['tutupPada']);
    }

    public function test_halaman_program_membawa_isian_dan_aksi_sesuai_jadwal(): void
    {
        $this->actingAs($this->admin);
        $this->assertNull($this->programAdmin()['program']);

        $this->travelTo(Carbon::parse('2027-02-15 12:00'));
        $this->buatProgram();
        $this->actingAs($this->admin);

        $halaman = $this->programAdmin();
        $this->assertSame([...self::PROGRAM, 'jadwal' => 'buka', 'ditutupManual' => false], $halaman['program']);
        $this->assertSame([true, false, false], [$halaman['bisaTutup'], $halaman['bisaBukaKembali'], $halaman['bisaArsip']]);

        $this->post('/admin/program/tutup');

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
        $this->post('/admin/program/tutup')->assertSessionHasErrors('program');
        $this->post('/logout');

        $this->assertStatusJadwal('belum_dibuka');
    }
}
