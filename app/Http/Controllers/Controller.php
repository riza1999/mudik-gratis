<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

abstract class Controller
{
    /**
     * Data navigasi halaman untuk komponen NavigasiHalaman.
     *
     * @template TItem
     *
     * @param  LengthAwarePaginator<int, TItem>  $daftar
     * @return array{kini: int, terakhir: int, sebelumnya: string|null, berikutnya: string|null}
     */
    protected function halaman(LengthAwarePaginator $daftar): array
    {
        return [
            'kini' => $daftar->currentPage(),
            'terakhir' => $daftar->lastPage(),
            'sebelumnya' => $daftar->previousPageUrl(),
            'berikutnya' => $daftar->nextPageUrl(),
        ];
    }
}
