<?php

namespace App\Http\Controllers;

use App\Enums\StatusPendaftaran;
use App\Models\Pendaftaran;
use App\Models\Penumpang;
use App\Support\KodePendaftaran;
use App\Support\QrKode;
use App\Support\Samarkan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/** Halaman status pendaftaran, dibuka dengan kode pendaftaran. */
class StatusController extends Controller
{
    public function cari(Request $request): Response|RedirectResponse
    {
        $kode = KodePendaftaran::rapikan((string) $request->query('kode', ''));

        return $kode === ''
            ? Inertia::render('status/cari', ['tidakDitemukan' => false])
            : redirect("/status/{$kode}");
    }

    public function show(Request $request, string $kode): Response|HttpResponse
    {
        $pendaftaran = Pendaftaran::with(['rute', 'penumpang'])
            ->where('kode', KodePendaftaran::rapikan($kode))
            ->first();

        if (! $pendaftaran) {
            return Inertia::render('status/cari', ['tidakDitemukan' => true])
                ->toResponse($request)
                ->setStatusCode(404);
        }

        $diterima = $pendaftaran->status === StatusPendaftaran::Diterima;
        $diarsipkan = $pendaftaran->program->diarsipkan();
        $nomorBis = $pendaftaran->nomorBisDiumumkan();

        // Hanya kolom yang ditampilkan: tanpa nomor KK, NIK, atau WhatsApp; email tersamar (ADR 0005).
        return Inertia::render('status/lihat', [
            'kode' => $pendaftaran->kode,
            'status' => ['nilai' => $pendaftaran->status->value, 'label' => $pendaftaran->status->label()],
            'alasanPenolakan' => $pendaftaran->status === StatusPendaftaran::Ditolak ? $pendaftaran->alasan_penolakan : null,
            'rute' => $pendaftaran->rute->nama,
            'email' => $pendaftaran->email ? Samarkan::email($pendaftaran->email) : null,
            'penumpang' => $pendaftaran->penumpang->map(fn (Penumpang $p) => [
                'nama' => $p->nama,
                'usia' => $p->usiaBerlaku(),
                'balita' => $p->balita(),
            ])->all(),
            // null kalau belum diterima; nomor null kalau belum diumumkan.
            'bis' => $diterima ? ['nomor' => $nomorBis] : null,
            // Hanya untuk pendaftaran diterima di program yang belum diarsipkan; link null kalau belum diisi.
            'grupWhatsapp' => $diterima && ! $diarsipkan
                ? ['link' => $pendaftaran->program->grupWhatsapp($pendaftaran->rute_id)]
                : null,
            'diarsipkan' => $diarsipkan,
            'qr' => $nomorBis !== null && ! $diarsipkan ? QrKode::svg($pendaftaran->kode) : null,
            'bisaDikirimUlang' => $pendaftaran->bisaDikirimUlang(),
        ]);
    }
}
