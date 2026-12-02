<?php

namespace App\Http\Controllers;

use App\Models\Pendaftaran;
use App\Support\KodePendaftaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Halaman status pendaftaran, dibuka dengan kode pendaftaran. */
class StatusController extends Controller
{
    public function cari(Request $request): View|RedirectResponse
    {
        $kode = KodePendaftaran::rapikan((string) $request->query('kode', ''));

        return $kode === '' ? view('pendaftaran.cari') : redirect("/status/{$kode}");
    }

    public function show(string $kode): View|Response
    {
        $pendaftaran = Pendaftaran::with(['rute', 'penumpang'])
            ->where('kode', KodePendaftaran::rapikan($kode))
            ->first();

        if (! $pendaftaran) {
            return response()->view('pendaftaran.cari', ['tidakDitemukan' => true], 404);
        }

        return view('pendaftaran.status', ['pendaftaran' => $pendaftaran, 'nomorBis' => $pendaftaran->nomorBisDiumumkan()]);
    }
}
