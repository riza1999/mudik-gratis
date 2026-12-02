<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusJadwal;
use App\Http\Controllers\Controller;
use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin mengatur satu program aktif dan jadwal pendaftarannya. */
class ProgramController extends Controller
{
    public function edit(): View
    {
        return view('admin.program', ['program' => Program::aktif()]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (Program::aktif()) {
            return back()->withErrors(['nama' => 'Sudah ada program aktif. Ubah program itu.']);
        }

        Program::create($this->validasi($request));

        return redirect('/admin/program')->with('pesan', 'Program dibuat.');
    }

    public function update(Request $request): RedirectResponse
    {
        $program = $this->programAktif();
        $program->update($this->validasi($request));
        if ($program->wasChanged('tanggal_berangkat')) {
            $program->hitungUlangUsiaPenumpang();
        }

        return redirect('/admin/program')->with('pesan', 'Program diubah.');
    }

    /** Tutup manual hanya selama pendaftaran sedang buka. */
    public function tutup(): RedirectResponse
    {
        $program = $this->programAktif();
        if ($program->statusJadwal() !== StatusJadwal::Buka) {
            return back()->withErrors(['program' => 'Pendaftaran sedang tidak buka, jadi tidak bisa ditutup.']);
        }

        $program->ditutup_manual = true;
        $program->save();

        return redirect('/admin/program')->with('pesan', 'Pendaftaran ditutup.');
    }

    /** Membatalkan tutup manual; setelah itu status kembali mengikuti jadwal. */
    public function bukaKembali(): RedirectResponse
    {
        $program = $this->programAktif();
        $program->ditutup_manual = false;
        $program->save();

        return redirect('/admin/program')->with('pesan', 'Tutup manual dibatalkan. Pendaftaran kembali mengikuti jadwal.');
    }

    private function programAktif(): Program
    {
        return Program::aktif() ?? abort(404);
    }

    /** @return array<string, mixed> */
    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'buka_pada' => ['required', 'date'],
            'tutup_pada' => ['required', 'date', 'after:buka_pada'],
            // Dibandingkan per hari: keberangkatan boleh di hari yang sama dengan jadwal tutup.
            'tanggal_berangkat' => ['bail', 'required', 'date', function (string $atribut, mixed $nilai, \Closure $gagal) use ($request) {
                $tutup = strtotime((string) $request->input('tutup_pada'));
                if ($tutup !== false && date('Y-m-d', (int) strtotime((string) $nilai)) < date('Y-m-d', $tutup)) {
                    $gagal('Tanggal keberangkatan tidak boleh sebelum hari jadwal tutup.');
                }
            }],
        ], [
            'tutup_pada.after' => 'Jadwal tutup harus setelah jadwal buka.',
        ]);
    }
}
