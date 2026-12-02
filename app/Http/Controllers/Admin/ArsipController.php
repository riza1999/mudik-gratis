<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusPendaftaran;
use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\Program;
use App\Models\Rute;
use Illuminate\View\View;

/** Admin membaca program yang sudah diarsipkan. Tidak ada aksi ubah. */
class ArsipController extends Controller
{
    public function index(): View
    {
        return view('admin.arsip-daftar', [
            'daftar' => Program::query()->whereNotNull('diarsipkan_pada')->orderByDesc('tanggal_berangkat')->get(),
        ]);
    }

    public function show(Program $program): View
    {
        abort_unless($program->diarsipkan(), 404);

        return view('admin.arsip', [
            'program' => $program,
            'daftarRute' => Rute::semua($program),
            'jumlah' => Pendaftaran::jumlahPerRuteDanStatus($program),
            'daftarStatus' => StatusPendaftaran::cases(),
            'daftar' => Pendaftaran::query()->with('rute')->withCount('penumpang')
                ->where('program_id', $program->id)->orderBy('rute_id')->orderBy('id')->paginate(50),
        ]);
    }
}
