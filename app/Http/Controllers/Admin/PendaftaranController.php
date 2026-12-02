<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusPendaftaran;
use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\Program;
use App\Models\Rute;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin melihat pendaftaran di program aktif dan menghubungi pendaftar lewat wa.me. */
class PendaftaranController extends Controller
{
    public function index(Request $request): View
    {
        $rute = Rute::query()->find($request->integer('rute') ?: null);
        $status = StatusPendaftaran::tryFrom((string) $request->query('status', ''));

        $daftar = Pendaftaran::query()
            ->with('rute')
            ->withCount('penumpang')
            ->where('program_id', Program::aktif()?->id)
            ->when($rute, fn ($q) => $q->where('rute_id', $rute->id))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('diajukan_pada')
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.pendaftaran-daftar', [
            'daftar' => $daftar,
            'rute' => $rute,
            'status' => $status,
            'daftarRute' => Rute::query()->orderBy('urutan')->get(),
            'daftarStatus' => StatusPendaftaran::cases(),
        ]);
    }

    public function show(Pendaftaran $pendaftaran): View
    {
        return view('admin.pendaftaran', ['pendaftaran' => $pendaftaran->load(['rute', 'penumpang'])]);
    }
}
