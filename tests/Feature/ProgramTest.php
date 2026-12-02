<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProgramTest extends TestCase
{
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
        $this->get('/')->assertOk()->assertSee('Belum ada program mudik gratis');
    }

    public function test_admin_membuat_program_yang_tampil_di_halaman_depan_dengan_empat_rute(): void
    {
        $this->buatProgram();

        $this->get('/')
            ->assertOk()
            ->assertSee('Mudik Gratis Lebaran 2027')
            ->assertSee('1 Februari 2027 08.00')
            ->assertSee('28 Februari 2027 16.00')
            ->assertSee('7 Maret 2027')
            ->assertSeeInOrder(['Pangkalan Bun', 'Sampit', 'Buntok', 'Kuala Kurun']);
    }

    public function test_hanya_boleh_ada_satu_program_aktif(): void
    {
        $this->buatProgram();

        $this->actingAs($this->admin)->post('/admin/program', [...self::PROGRAM, 'nama' => 'Program Kedua'])
            ->assertSessionHasErrors('nama');

        $this->get('/')->assertSee('Mudik Gratis Lebaran 2027')->assertDontSee('Program Kedua');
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

        $this->get('/')
            ->assertSee('Mudik Gratis Natal 2027')
            ->assertSee('20 Desember 2027')
            ->assertDontSee('Lebaran');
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
            'sebelum jadwal buka' => ['2027-02-01 07:59:59', 'Pendaftaran belum dibuka'],
            'tepat jadwal buka' => ['2027-02-01 08:00:00', 'Pendaftaran dibuka sampai 28 Februari 2027 16.00'],
            'di antara jadwal' => ['2027-02-15 12:00:00', 'Pendaftaran dibuka sampai 28 Februari 2027 16.00'],
            'tepat jadwal tutup' => ['2027-02-28 16:00:00', 'Pendaftaran sudah ditutup'],
            'setelah jadwal tutup' => ['2027-03-01 09:00:00', 'Pendaftaran sudah ditutup'],
        ];
    }

    #[DataProvider('jamDanStatus')]
    public function test_status_pendaftaran_mengikuti_jadwal(string $jam, string $pesan): void
    {
        $this->buatProgram();

        $this->travelTo(Carbon::parse($jam));

        $this->get('/')->assertSee($pesan);
    }

    public function test_admin_menutup_pendaftaran_manual_sebelum_jadwal_tutup(): void
    {
        $this->travelTo(Carbon::parse('2027-02-15 12:00'));
        $this->buatProgram();
        $this->get('/')->assertSee('Pendaftaran dibuka');

        $this->actingAs($this->admin)->post('/admin/program/tutup')->assertRedirect('/admin/program');
        $this->post('/logout');

        $this->get('/')->assertSee('Pendaftaran sudah ditutup')->assertDontSee('Pendaftaran dibuka');
    }

    public function test_keberangkatan_boleh_di_hari_yang_sama_dengan_jadwal_tutup(): void
    {
        $this->buatProgram(['tanggal_berangkat' => '2027-02-28']);

        $this->get('/')->assertSee('28 Februari 2027');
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

        $this->get('/')->assertSee('Pendaftaran dibuka sampai 28 Februari 2027 16.00');
    }

    public function test_tutup_manual_ditolak_sebelum_pendaftaran_dibuka(): void
    {
        $this->travelTo(Carbon::parse('2027-01-15 12:00'));
        $this->buatProgram();

        $this->actingAs($this->admin)->get('/admin/program')->assertDontSee('Tutup pendaftaran sekarang');
        $this->post('/admin/program/tutup')->assertSessionHasErrors('program');
        $this->post('/logout');

        $this->get('/')->assertSee('Pendaftaran belum dibuka');
    }
}
