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

    /** @return array<string, mixed> */
    protected function halamanAdmin(string $url, string $komponen): array
    {
        return $this->get($url)->assertOk()
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->component($komponen))
            ->inertiaProps();
    }
}
