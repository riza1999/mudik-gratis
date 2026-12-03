<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusPendaftaran;
use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\Program;
use App\Models\Rute;
use Inertia\Inertia;
use Inertia\Response;

/** Dasbor admin: ringkasan setiap rute di program aktif. */
class DasborController extends Controller
{
    public function __invoke(): Response
    {
        $program = Program::aktif();
        $jumlah = Pendaftaran::jumlahPerRuteDanStatus($program);

        return Inertia::render('admin/dasbor', [
            'program' => $program ? [
                'nama' => $program->nama,
                'jadwal' => $program->statusJadwal()->label(),
                'ditutupManual' => $program->ditutup_manual,
            ] : null,
            'daftarStatus' => StatusPendaftaran::pilihan(),
            'daftarRute' => Rute::semua()->map(function (Rute $rute) use ($jumlah) {
                $perStatus = $jumlah->get($rute->id, collect());

                return [
                    'id' => $rute->id,
                    'nama' => $rute->nama,
                    'pendaftar' => $perStatus->sum(),
                    'status' => collect(StatusPendaftaran::cases())
                        ->mapWithKeys(fn (StatusPendaftaran $s) => [$s->value => $perStatus->get($s->value, 0)]),
                    'kursiTerpakai' => $rute->kursiTerpakai(),
                    'kuota' => $rute->kuota(),
                    'sisaKuota' => $rute->sisaKuota(),
                ];
            })->values(),
        ]);
    }
}
