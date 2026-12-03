<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusPendaftaran;
use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\Program;
use App\Models\Rute;
use Inertia\Inertia;
use Inertia\Response;

/** Admin membaca program yang sudah diarsipkan. Tidak ada aksi ubah. */
class ArsipController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/arsip-daftar', [
            'daftar' => Program::query()->whereNotNull('diarsipkan_pada')->orderByDesc('tanggal_berangkat')->get()
                ->map(fn (Program $program) => [
                    'id' => $program->id,
                    'nama' => $program->nama,
                    'tanggalBerangkat' => $program->tanggal_berangkat->translatedFormat('j F Y'),
                ]),
        ]);
    }

    public function show(Program $program): Response
    {
        abort_unless($program->diarsipkan(), 404);

        $daftar = Pendaftaran::query()->with('rute')->withCount('penumpang')
            ->where('program_id', $program->id)->orderBy('rute_id')->orderBy('id')->paginate(50);

        return Inertia::render('admin/arsip', [
            'program' => [
                'nama' => $program->nama,
                'diarsipkanPada' => $program->diarsipkan_pada?->translatedFormat('j F Y H.i'),
                'dianonimkanPada' => $program->dianonimkan_pada?->translatedFormat('j F Y'),
                'bukaPada' => $program->buka_pada->translatedFormat('j F Y H.i'),
                'tutupPada' => $program->tutup_pada->translatedFormat('j F Y H.i'),
                'tanggalBerangkat' => $program->tanggal_berangkat->translatedFormat('j F Y'),
            ],
            'daftarStatus' => StatusPendaftaran::pilihan(),
            'daftarRute' => Rute::ringkasan($program),
            // Hanya kolom yang ditampilkan: tanpa NIK, nomor KK, atau WhatsApp.
            'daftar' => collect($daftar->items())->map(fn (Pendaftaran $p) => [
                'kode' => $p->kode,
                'nama' => $p->nama_pendaftar,
                'rute' => $p->rute->nama,
                'jumlahPenumpang' => $p->penumpang_count,
                'status' => $p->status->labelSingkat(),
                'bis' => $p->nomor_bis_arsip,
            ]),
            'halaman' => $this->halaman($daftar),
        ]);
    }
}
