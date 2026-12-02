<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Pendaftaran;
use App\Models\User;
use Tests\Concerns\PembagianSampit;
use Tests\TestCase;

/** Check-in per bis. Rute Sampit: S-01 (5 kursi) dan S-02 (4 kursi). */
class CheckinTest extends TestCase
{
    use PembagianSampit;

    private User $petugas;

    /** @var array<string, string> nama keluarga => kode pendaftaran */
    private array $kode = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPembagianSampit();
        $this->petugas = User::factory()->peran(Peran::PetugasCheckin)->create(['username' => 'petugas1']);
    }

    /** A (3 dewasa, 1 balita) dan C (2 dewasa) → S-01; B (3 dewasa) → S-02. */
    private function umumkanTigaKeluarga(): void
    {
        foreach (['A' => [3, 1], 'B' => [3, 0], 'C' => [2, 0]] as $nama => [$dewasa, $balita]) {
            $this->kode[$nama] = $this->daftarKeluarga("Keluarga {$nama}", $dewasa, $balita);
            $this->terima($this->kode[$nama]);
        }
        $this->actingAs($this->admin)->post($this->urlRute())->assertSessionHasNoErrors();
        $this->post($this->urlRute().'/umumkan')->assertSessionHasNoErrors();
        $this->actingAs($this->petugas);
    }

    private function urlBis(string $nomor = 'S-01'): string
    {
        return '/checkin/bis/'.$this->idBis($nomor);
    }

    public function test_petugas_memilih_bis_lalu_melihat_penumpang_per_keluarga(): void
    {
        $this->umumkanTigaKeluarga();

        $this->get('/checkin')->assertSeeInOrder(['Sampit', 'S-01', 'S-02'])->assertSee($this->urlBis());

        $this->get($this->urlBis())
            ->assertOk()
            ->assertSeeInOrder([
                'Keluarga A', $this->kode['A'], 'Keluarga A dewasa', '41 tahun', '627101******0001',
                'Keluarga A balita', '1 tahun', 'balita',
            ])
            ->assertDontSee('6271011505850001')   // NIK lengkap
            ->assertDontSee('Keluarga B')
            ->assertDontSee('6281234567890')
            ->assertDontSee('081234567890')
            ->assertDontSee('/kk/');
    }

    public function test_petugas_menandai_hadir_dan_tidak_hadir_serta_mengubahnya(): void
    {
        $this->umumkanTigaKeluarga();
        $url = $this->urlKehadiran($this->kode['A'], 'Keluarga A balita');
        $this->get($this->urlBis())->assertSee('Hadir 0 · Tidak hadir 0 · Belum 6');

        $this->put($url, ['kehadiran' => 'hadir'])
            ->assertSessionHasNoErrors()
            ->assertRedirect($this->urlBis().'#'.$this->kode['A']);
        $this->get($this->urlBis())->assertSee('Hadir 1 · Tidak hadir 0 · Belum 5');

        $this->put($url, ['kehadiran' => 'tidak_hadir'])->assertSessionHasNoErrors();
        $this->get($this->urlBis())->assertSee('Hadir 0 · Tidak hadir 1 · Belum 5');
        $this->get('/checkin')->assertSeeInOrder(['S-01', 'Hadir 0 · Tidak hadir 1 · Belum 5', 'S-02', 'Hadir 0 · Tidak hadir 0 · Belum 3']);

        $this->put($url, ['kehadiran' => 'mungkin'])->assertSessionHasErrors('kehadiran');

        // Tercatat atas nama petugas, tanpa nama atau NIK penumpang.
        $this->actingAs($this->admin)->get('/admin/log')
            ->assertSeeInOrder(['petugas1', 'Check-in', "Pendaftaran {$this->kode['A']}", 'penumpang 4: hadir → tidak hadir'])
            ->assertSee('penumpang 4: belum → hadir')
            ->assertDontSee('Keluarga A balita');
    }

    public function test_hadir_semua_menandai_semua_penumpang_satu_pendaftaran(): void
    {
        $this->umumkanTigaKeluarga();
        $this->put($this->urlKehadiran($this->kode['A'], 'Keluarga A balita'), ['kehadiran' => 'tidak_hadir']);

        $this->post($this->urlBis()."/pendaftaran/{$this->kode['A']}/hadir-semua")
            ->assertSessionHasNoErrors()
            ->assertRedirect($this->urlBis().'#'.$this->kode['A']);

        // Keluarga C di bis yang sama tidak ikut ditandai.
        $this->get($this->urlBis())->assertSee('Hadir 4 · Tidak hadir 0 · Belum 2');
    }

    public function test_petugas_mencari_lewat_nama_atau_kode(): void
    {
        $this->umumkanTigaKeluarga();

        foreach (['keluarga c', 'C dewasa', strtolower($this->kode['C'])] as $cari) {
            $this->get($this->urlBis().'?cari='.urlencode($cari))
                ->assertSee($this->kode['C'])
                ->assertDontSee($this->kode['A'])
                ->assertSee('Belum 6');   // ringkasan tetap seluruh bis
        }
        $this->get($this->urlBis().'?cari=zzz')->assertSee('Tidak ada yang cocok')->assertDontSee($this->kode['A']);
        // Pencarian tetap aktif setelah menandai.
        $this->put($this->urlKehadiran($this->kode['C'], 'Keluarga C dewasa'), ['kehadiran' => 'hadir', 'cari' => 'C dewasa'])
            ->assertRedirect($this->urlBis().'?cari=C+dewasa#'.$this->kode['C']);
    }

    public function test_pencarian_yang_bukan_teks_diabaikan(): void
    {
        $this->umumkanTigaKeluarga();

        $this->get($this->urlBis().'?cari[]=x')->assertOk()->assertSee($this->kode['A']);
        $this->put($this->urlKehadiran($this->kode['A'], 'Keluarga A dewasa'), ['kehadiran' => 'hadir', 'cari' => ['x']])
            ->assertRedirect($this->urlBis().'#'.$this->kode['A']);
    }

    public function test_check_in_hanya_untuk_rute_yang_pembagiannya_diumumkan(): void
    {
        $a = $this->daftarKeluarga('Keluarga A', 2);
        $this->terima($a);
        $this->actingAs($this->admin)->post($this->urlRute());   // draf, belum diumumkan
        $this->actingAs($this->petugas);

        $this->get('/checkin')->assertSee('Belum ada pembagian bis yang diumumkan.')->assertDontSee('S-01');
        $this->get($this->urlBis())->assertNotFound();
        $this->put($this->urlKehadiran($a, 'Keluarga A dewasa'), ['kehadiran' => 'hadir'])->assertNotFound();
        $this->post($this->urlBis()."/pendaftaran/{$a}/hadir-semua")->assertNotFound();
    }

    public function test_hadir_semua_hanya_untuk_pendaftaran_di_bis_itu(): void
    {
        $this->umumkanTigaKeluarga();

        $this->post($this->urlBis()."/pendaftaran/{$this->kode['B']}/hadir-semua")->assertNotFound();
        $this->get($this->urlBis('S-02'))->assertSee('Hadir 0 · Tidak hadir 0 · Belum 3');
    }

    public function test_check_in_hanya_untuk_petugas_dan_petugas_tidak_bisa_membuka_yang_lain(): void
    {
        $this->umumkanTigaKeluarga();
        $a = $this->kode['A'];

        $this->get("/kk/{$a}")->assertForbidden();
        $this->get("/admin/pendaftaran/{$a}")->assertForbidden();
        $this->get($this->urlRute())->assertForbidden();
        $this->put("/admin/pendaftaran/{$a}/bis", ['bis_id' => $this->idBis('S-02')])->assertForbidden();

        $this->post($this->urlRute())->assertForbidden();
        $this->post($this->urlRute().'/umumkan')->assertForbidden();

        $url = $this->urlKehadiran($a, 'Keluarga A dewasa');
        foreach ([$this->admin, $this->verifikator] as $bukanPetugas) {
            $this->actingAs($bukanPetugas)->get($this->urlBis())->assertForbidden();
            $this->put($url, ['kehadiran' => 'hadir'])->assertForbidden();
        }
    }

    /** Id penumpang hanya dipakai untuk menyusun URL; perilaku diperiksa lewat halaman. */
    private function urlKehadiran(string $kode, string $nama): string
    {
        $penumpang = Pendaftaran::where('kode', $kode)->firstOrFail()->penumpang()->where('nama', $nama)->firstOrFail();

        return "/checkin/penumpang/{$penumpang->id}";
    }
}
