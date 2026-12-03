<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Pendaftaran;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\HalamanAdmin;
use Tests\Concerns\PembagianSampit;
use Tests\TestCase;

/** Check-in per bis. Rute Sampit: S-01 (5 kursi) dan S-02 (4 kursi). */
class CheckinTest extends TestCase
{
    use HalamanAdmin, PembagianSampit;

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
    private function umumkanTigaKeluarga(?\Closure $sebelumDitutup = null): void
    {
        foreach (['A' => [3, 1], 'B' => [3, 0], 'C' => [2, 0]] as $nama => [$dewasa, $balita]) {
            $this->kode[$nama] = $this->daftarKeluarga("Keluarga {$nama}", $dewasa, $balita);
            $this->terima($this->kode[$nama]);
        }
        $this->actingAs($this->admin)->post($this->urlRute())->assertSessionHasNoErrors();
        if ($sebelumDitutup) {
            $sebelumDitutup();
            $this->actingAs($this->admin);
        }
        $this->tutupPendaftaran();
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

        $rute = $this->daftarRute();
        $this->assertSame(['Sampit'], array_column($rute, 'nama'));
        $this->assertSame(['S-01', 'S-02'], array_column($rute[0]['bis'], 'nomor'));
        $this->assertSame($this->idBis('S-01'), $rute[0]['bis'][0]['id']);

        $respons = $this->get($this->urlBis())->assertOk();
        $halaman = $this->halamanBis();
        $this->assertSame(['id' => $this->idBis('S-01'), 'nomor' => 'S-01', 'rute' => 'Sampit'], $halaman['bis']);
        $this->assertSame(['Keluarga A', 'Keluarga C'], array_column($halaman['daftar'], 'nama'));
        $this->assertSame($this->kode['A'], $halaman['daftar'][0]['kode']);
        $dewasa = $halaman['daftar'][0]['penumpang'][0];
        $this->assertSame(
            ['Keluarga A dewasa', 41, false, '627101******0001', null],
            [$dewasa['nama'], $dewasa['usia'], $dewasa['balita'], $dewasa['nik'], $dewasa['kehadiran']],
        );
        $balita = $halaman['daftar'][0]['penumpang'][3];
        $this->assertSame(['Keluarga A balita', 1, true], [$balita['nama'], $balita['usia'], $balita['balita']]);

        // NIK lengkap, nomor KK, dan WhatsApp tidak sampai ke browser; file KK tidak ditautkan.
        $this->assertTanpaDataPribadi($respons, '6271011505850001', '6271011006250004', '6271010101090001', '6281234567890', '081234567890', '/kk/');
        $this->assertTanpaDataPribadi($this->get('/checkin'), '6271011505850001', '6281234567890', 'Keluarga A');
    }

    public function test_petugas_menandai_hadir_dan_tidak_hadir_serta_mengubahnya(): void
    {
        $this->umumkanTigaKeluarga();
        $url = $this->urlKehadiran($this->kode['A'], 'Keluarga A balita');
        $this->assertRingkasan([0, 0, 6]);

        $this->put($url, ['kehadiran' => 'hadir'])
            ->assertSessionHasNoErrors()
            ->assertRedirect($this->urlBis());
        $this->assertRingkasan([1, 0, 5]);
        $this->assertSame('hadir', $this->halamanBis()['daftar'][0]['penumpang'][3]['kehadiran']);

        $this->put($url, ['kehadiran' => 'tidak_hadir'])->assertSessionHasNoErrors();
        $this->assertRingkasan([0, 1, 5]);
        $this->assertSame(
            [['hadir' => 0, 'tidakHadir' => 1, 'belum' => 5], ['hadir' => 0, 'tidakHadir' => 0, 'belum' => 3]],
            array_column($this->daftarRute()[0]['bis'], 'ringkasan'),
        );

        $this->put($url, ['kehadiran' => 'mungkin'])->assertSessionHasErrors('kehadiran');

        // Tercatat atas nama petugas, tanpa nama atau NIK penumpang.
        $this->actingAs($this->admin);
        $this->assertLogBerurutan([$this->petugas->name, 'Check-in', "Pendaftaran {$this->kode['A']}", 'penumpang 4: hadir → tidak hadir']);
        $this->assertStringContainsString('penumpang 4: belum → hadir', $this->isiLog());
        $this->assertTanpaDataPribadi($this->get('/admin/log'), 'Keluarga A balita');
    }

    public function test_hadir_semua_menandai_semua_penumpang_satu_pendaftaran(): void
    {
        $this->umumkanTigaKeluarga();
        $this->put($this->urlKehadiran($this->kode['A'], 'Keluarga A balita'), ['kehadiran' => 'tidak_hadir']);

        $this->post($this->urlBis()."/pendaftaran/{$this->kode['A']}/hadir-semua")
            ->assertSessionHasNoErrors()
            ->assertRedirect($this->urlBis());

        // Keluarga C di bis yang sama tidak ikut ditandai.
        $this->assertRingkasan([4, 0, 2]);
    }

    public function test_petugas_mencari_lewat_nama_atau_kode(): void
    {
        $this->umumkanTigaKeluarga();

        foreach (['keluarga c', 'C dewasa', strtolower($this->kode['C'])] as $cari) {
            $halaman = $this->halamanBis('?cari='.urlencode($cari));
            $this->assertSame([$this->kode['C']], array_column($halaman['daftar'], 'kode'));
            $this->assertSame(6, $halaman['ringkasan']['belum']);   // ringkasan tetap seluruh bis
        }
        $halaman = $this->halamanBis('?cari=zzz');
        $this->assertSame(['zzz', []], [$halaman['cari'], $halaman['daftar']]);
        // Pencarian tetap aktif setelah menandai.
        $this->put($this->urlKehadiran($this->kode['C'], 'Keluarga C dewasa'), ['kehadiran' => 'hadir', 'cari' => 'C dewasa'])
            ->assertRedirect($this->urlBis().'?cari=C+dewasa');
    }

    public function test_pencarian_yang_bukan_teks_diabaikan(): void
    {
        $this->umumkanTigaKeluarga();

        $this->assertContains($this->kode['A'], array_column($this->halamanBis('?cari[]=x')['daftar'], 'kode'));
        $this->put($this->urlKehadiran($this->kode['A'], 'Keluarga A dewasa'), ['kehadiran' => 'hadir', 'cari' => ['x']])
            ->assertRedirect($this->urlBis());
    }

    public function test_kode_hasil_pindai_membuka_keluarga_di_bis_yang_dipilih(): void
    {
        $this->umumkanTigaKeluarga();
        $a = $this->kode['A'];

        // Kode yang diketik manual boleh huruf kecil dan berspasi.
        foreach ([$a, ' '.strtolower(substr($a, 0, 4)).' '.substr($a, 4)] as $masukan) {
            $this->get($this->urlBis().'/pindai?kode='.urlencode($masukan))
                ->assertSessionHasNoErrors()
                ->assertRedirect($this->urlBis().'?cari='.$a);
        }
    }

    public function test_pindai_keluarga_bis_lain_memperingatkan_dengan_nomor_bis_yang_benar(): void
    {
        $this->umumkanTigaKeluarga();

        $respons = $this->from($this->urlBis())->followingRedirects()
            ->get($this->urlBis().'/pindai?kode='.$this->kode['B']);

        $respons->assertInertia(fn (AssertableInertia $halaman) => $halaman->component('checkin/bis')
            ->where('errors.kode', "Pendaftaran {$this->kode['B']} terdaftar di bis S-02 (Sampit), bukan bis ini."));
        $this->assertTanpaDataPribadi($respons, 'Keluarga B');
    }

    public function test_pindai_kode_yang_tidak_dikenal_atau_tanpa_bis(): void
    {
        $tanpaBis = '';
        $this->umumkanTigaKeluarga(function () use (&$tanpaBis) {
            $tanpaBis = $this->daftarKeluarga('Keluarga D', 1);
            $this->actingAs($this->verifikator)
                ->post("/verifikator/pendaftaran/{$tanpaBis}/tolak", ['alasan' => 'kk_tidak_terbaca'])
                ->assertSessionHasNoErrors();
        });

        foreach ([
            'ZZZZZZZZ' => 'Kode ZZZZZZZZ tidak ditemukan.',
            '---' => 'Kode --- tidak ditemukan.',
            $tanpaBis => "Pendaftaran {$tanpaBis} tidak punya bis yang sudah diumumkan.",
        ] as $kode => $pesan) {
            $this->followingRedirects()->get($this->urlBis().'/pindai?kode='.$kode)
                ->assertInertia(fn (AssertableInertia $halaman) => $halaman->where('errors.kode', $pesan));
        }
        foreach (['', '?kode=', '?kode[]=x'] as $kosong) {
            $this->get($this->urlBis().'/pindai'.$kosong)->assertRedirect($this->urlBis());
        }
    }

    public function test_halaman_bis_mengirim_id_bis_untuk_pindai(): void
    {
        $this->umumkanTigaKeluarga();

        // Pemindai dan isian kode ada di komponen React; yang dikirim server hanya id bis untuk URL pindai.
        $this->get($this->urlBis())->assertInertia(fn (AssertableInertia $halaman) => $halaman->component('checkin/bis')
            ->where('bis.id', $this->idBis('S-01')));
    }

    public function test_check_in_hanya_untuk_rute_yang_pembagiannya_diumumkan(): void
    {
        $a = $this->daftarKeluarga('Keluarga A', 2);
        $this->terima($a);
        $this->actingAs($this->admin)->post($this->urlRute());   // draf, belum diumumkan
        $this->actingAs($this->petugas);

        $this->assertSame([], $this->daftarRute());
        $this->get($this->urlBis())->assertNotFound();
        $this->get($this->urlBis()."/pindai?kode={$a}")->assertNotFound();
        $this->put($this->urlKehadiran($a, 'Keluarga A dewasa'), ['kehadiran' => 'hadir'])->assertNotFound();
        $this->post($this->urlBis()."/pendaftaran/{$a}/hadir-semua")->assertNotFound();
    }

    public function test_hadir_semua_hanya_untuk_pendaftaran_di_bis_itu(): void
    {
        $this->umumkanTigaKeluarga();

        $this->post($this->urlBis()."/pendaftaran/{$this->kode['B']}/hadir-semua")->assertNotFound();
        $this->assertRingkasan([0, 0, 3], 'S-02');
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
            $this->get($this->urlBis()."/pindai?kode={$a}")->assertForbidden();
            $this->put($url, ['kehadiran' => 'hadir'])->assertForbidden();
        }
    }

    /** @return list<array{nama: string, bis: list<array<string, mixed>>}> */
    private function daftarRute(): array
    {
        return $this->get('/checkin')->assertOk()
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->component('checkin/beranda'))
            ->inertiaProps('daftarRute');
    }

    /** @return array<string, mixed> props halaman bis */
    private function halamanBis(string $query = '', string $nomor = 'S-01'): array
    {
        return $this->get($this->urlBis($nomor).$query)->assertOk()
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->component('checkin/bis'))
            ->inertiaProps();
    }

    /** @param array{int, int, int} $harapan hadir, tidak hadir, belum */
    private function assertRingkasan(array $harapan, string $nomor = 'S-01'): void
    {
        $this->assertSame($harapan, array_values($this->halamanBis(nomor: $nomor)['ringkasan']));
    }

    /** Id penumpang hanya dipakai untuk menyusun URL; perilaku diperiksa lewat halaman. */
    private function urlKehadiran(string $kode, string $nama): string
    {
        $penumpang = Pendaftaran::where('kode', $kode)->firstOrFail()->penumpang()->where('nama', $nama)->firstOrFail();

        return "/checkin/penumpang/{$penumpang->id}";
    }
}
