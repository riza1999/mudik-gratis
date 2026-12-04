<?php

namespace Tests\Concerns;

use Inertia\Testing\AssertableInertia;

/** Memeriksa data yang sampai ke halaman verifikator, lewat HTTP. Pengguna harus sudah login. */
trait HalamanVerifikator
{
    /** @return array<string, array{id: int, sisaKuota: int, menunggu: int, terlama: string|null, antrean: list<array<string, mixed>>}> ringkasan per nama rute, beserta halaman pertama antreannya */
    protected function antreanVerifikator(): array
    {
        $daftar = $this->halamanVerifikator('/verifikator', 'verifikator/antrean')['daftarRute'];

        return array_column(array_map(
            fn (array $rute) => $rute + ['antrean' => $this->antreanRute($rute['id'])['antrean']],
            $daftar,
        ), null, 'nama');
    }

    /** @return array<string, mixed> props halaman antrean satu rute */
    protected function antreanRute(int $rute, int $halaman = 1): array
    {
        return $this->halamanVerifikator("/verifikator/rute/{$rute}?page={$halaman}", 'verifikator/rute');
    }

    /** @return list<string> nama pendaftar hasil pencarian */
    protected function cariVerifikator(string $kata): array
    {
        return array_column($this->halamanVerifikator('/verifikator?cari='.urlencode($kata), 'verifikator/cari')['hasil'], 'nama');
    }

    /** @return array<string, mixed> props halaman detail */
    protected function detailVerifikator(string $kode): array
    {
        return $this->halamanVerifikator("/verifikator/pendaftaran/{$kode}", 'verifikator/pendaftaran');
    }

    /** @return array<string, mixed> */
    private function halamanVerifikator(string $url, string $komponen): array
    {
        return $this->get($url)->assertOk()
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->component($komponen))
            ->inertiaProps();
    }
}
