<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Bis;
use App\Models\Rute;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\HalamanAdmin;
use Tests\TestCase;

class BisTest extends TestCase
{
    use HalamanAdmin;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->peran(Peran::Admin)->create();
        $this->actingAs($this->admin);
        $this->buatProgramAktif([
            'nama' => 'Mudik Gratis Lebaran 2027',
            'buka_pada' => '2027-02-01T08:00',
            'tutup_pada' => '2027-02-28T16:00',
            'tanggal_berangkat' => '2027-03-07',
        ]);
    }

    /** Id hanya dipakai untuk menyusun URL; perilaku diperiksa lewat halaman. */
    private function idRute(string $nama): int
    {
        return Rute::where('nama', $nama)->value('id');
    }

    private function tambahBis(string $rute, string $nomor, int $kapasitas): void
    {
        $this->actingAs($this->admin)->post($this->urlProgram('/bis'), [
            'rute_id' => $this->idRute($rute),
            'nomor' => $nomor,
            'kapasitas' => $kapasitas,
        ])->assertRedirect($this->urlProgram())->assertSessionHasNoErrors();
    }

    private function idBis(string $nomor): int
    {
        return Bis::where('nomor', $nomor)->value('id');
    }

    public function test_rute_tanpa_bis_tampil_penuh(): void
    {
        $this->assertSame(
            ['Pangkalan Bun' => 0, 'Sampit' => 0, 'Buntok' => 0, 'Kuala Kurun' => 0],
            array_column($this->beranda()['rute'], 'sisaKuota', 'nama'),
        );
    }

    public function test_kuota_rute_adalah_jumlah_kapasitas_bisnya(): void
    {
        $this->tambahBis('Sampit', 'S-01', 40);
        $this->tambahBis('Sampit', 'S-02', 30);
        $this->tambahBis('Buntok', 'B-01', 25);

        $this->assertSame(
            ['Pangkalan Bun' => [], 'Sampit' => ['S-01' => 40, 'S-02' => 30], 'Buntok' => ['B-01' => 25], 'Kuala Kurun' => []],
            $this->bisAdmin(),
        );

        $this->post('/logout');
        $this->assertSame(
            ['Pangkalan Bun' => 0, 'Sampit' => 70, 'Buntok' => 25, 'Kuala Kurun' => 0],
            array_column($this->beranda()['rute'], 'sisaKuota', 'nama'),
        );
    }

    public function test_bis_tampil_dalam_urutan_nomor_alami(): void
    {
        $this->tambahBis('Sampit', 'S-10', 40);
        $this->tambahBis('Sampit', 'S-2', 30);

        $this->assertSame(['S-2', 'S-10'], array_keys($this->bisAdmin()['Sampit']));
    }

    public function test_admin_mengubah_kapasitas_bis(): void
    {
        $this->tambahBis('Sampit', 'S-01', 40);

        $this->put('/admin/bis/'.$this->idBis('S-01'), ['nomor' => 'S-01', 'kapasitas' => 45])
            ->assertRedirect($this->urlProgram())->assertSessionHasNoErrors();

        $this->assertKuota('Sampit', 45);
    }

    public function test_admin_menghapus_bis(): void
    {
        $this->tambahBis('Sampit', 'S-01', 40);
        $this->tambahBis('Sampit', 'S-02', 30);

        $this->delete('/admin/bis/'.$this->idBis('S-02'))->assertRedirect($this->urlProgram());

        $this->get($this->urlProgram())->assertInertia(fn (AssertableInertia $halaman) => $halaman->where('pesan', 'Bis S-02 dihapus.'));
        $this->assertSame(['S-01' => 40], $this->bisAdmin()['Sampit']);
        $this->assertKuota('Sampit', 40);
    }

    public function test_nomor_bis_tidak_boleh_dobel_dalam_satu_rute(): void
    {
        $this->tambahBis('Sampit', 'S-01', 40);

        $this->post($this->urlProgram('/bis'), ['rute_id' => $this->idRute('Sampit'), 'nomor' => 'S-01', 'kapasitas' => 30])
            ->assertSessionHasErrors('nomor');

        $this->tambahBis('Buntok', 'S-01', 30);
    }

    public function test_kapasitas_harus_bilangan_bulat_positif(): void
    {
        foreach ([0, -5, 'empat puluh'] as $kapasitas) {
            $this->actingAs($this->admin)
                ->post($this->urlProgram('/bis'), ['rute_id' => $this->idRute('Sampit'), 'nomor' => 'S-09', 'kapasitas' => $kapasitas])
                ->assertSessionHasErrors('kapasitas');
        }
    }
}
