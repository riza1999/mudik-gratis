<?php

namespace Tests\Concerns;

use Inertia\Testing\AssertableInertia;

/** Memeriksa data yang sampai ke halaman verifikator, lewat HTTP. Pengguna harus sudah login. */
trait HalamanVerifikator
{
    /** @return array<string, array{sisaKuota: int, antrean: list<array<string, mixed>>}> antrean per nama rute */
    protected function antreanVerifikator(): array
    {
        return array_column($this->halamanVerifikator('/verifikator', 'verifikator/antrean')['daftarRute'], null, 'nama');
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
