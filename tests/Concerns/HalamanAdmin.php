<?php

namespace Tests\Concerns;

use Inertia\Testing\AssertableInertia;

/** Memeriksa data yang sampai ke halaman admin, lewat HTTP. Pengguna harus sudah login sebagai admin. */
trait HalamanAdmin
{
    /** @return array<string, mixed> props dasbor */
    protected function dasborAdmin(): array
    {
        return $this->halamanAdmin('/admin', 'admin/dasbor');
    }

    /** @return list<string> nama pendaftar di daftar pendaftaran */
    protected function daftarPendaftaranAdmin(string $saringan = ''): array
    {
        return array_column($this->halamanAdmin("/admin/pendaftaran{$saringan}", 'admin/pendaftaran-daftar')['daftar'], 'nama');
    }

    /** @return array<string, mixed> props halaman detail */
    protected function detailAdmin(string $kode): array
    {
        return $this->halamanAdmin("/admin/pendaftaran/{$kode}", 'admin/pendaftaran');
    }

    /** @return array<string, mixed> props halaman program dan jadwal */
    protected function programAdmin(): array
    {
        return $this->halamanAdmin('/admin/program', 'admin/program');
    }

    /** @return array<string, array<string, int>> nama rute => (nomor bis => kapasitas) */
    protected function bisAdmin(): array
    {
        return array_map(
            fn (array $rute) => array_column($rute['bis'], 'kapasitas', 'nomor'),
            array_column($this->halamanAdmin('/admin/bis', 'admin/bis')['daftarRute'], null, 'nama'),
        );
    }

    /** @return array<string, array<string, mixed>> akun petugas per username */
    protected function akunAdmin(): array
    {
        return array_column($this->halamanAdmin('/admin/akun', 'admin/akun')['daftarAkun'], null, 'username');
    }

    /** @return array<string, mixed> props halaman pembagian satu rute */
    protected function pembagianAdmin(string $url): array
    {
        return $this->halamanAdmin($url, 'admin/pembagian');
    }

    /**
     * Isi pembagian satu rute, diringkas: kunci "nomor terisi/kapasitas" => nama pendaftar.
     *
     * @return array<string, list<string>>
     */
    protected function isiBis(string $url): array
    {
        $isi = [];
        foreach ($this->pembagianAdmin($url)['daftarBis'] as $bis) {
            $isi["{$bis['nomor']} {$bis['terisi']}/{$bis['kapasitas']}"] = array_column($bis['pendaftaran'], 'nama');
        }

        return $isi;
    }

    /** @return list<string> nama pendaftar yang diterima tetapi belum punya bis */
    protected function tidakMuat(string $url): array
    {
        return array_column($this->pembagianAdmin($url)['tidakMuat'], 'nama');
    }

    /** @return array<string, mixed> */
    protected function halamanAdmin(string $url, string $komponen): array
    {
        return $this->get($url)->assertOk()
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->component($komponen))
            ->inertiaProps();
    }
}
