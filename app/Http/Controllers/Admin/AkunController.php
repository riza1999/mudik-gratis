<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Admin mengelola akun verifikator dan petugas check-in. Akun admin tidak dikelola di sini. */
class AkunController extends Controller
{
    private const PERAN_YANG_DIKELOLA = [Peran::Verifikator, Peran::PetugasCheckin];

    public function index(): View
    {
        return view('admin.akun', [
            'daftarAkun' => User::whereIn('peran', self::PERAN_YANG_DIKELOLA)->orderBy('name')->get(),
            'pilihanPeran' => self::PERAN_YANG_DIKELOLA,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            ...User::aturanAkunBaru(),
            'peran' => ['required', Rule::in(array_map(fn (Peran $peran) => $peran->value, self::PERAN_YANG_DIKELOLA))],
        ]);

        User::create($data);

        return redirect('/admin/akun')->with('pesan', "Akun {$data['username']} dibuat.");
    }

    public function ubahAktif(Request $request, User $akun): RedirectResponse
    {
        $this->pastikanDikelola($akun);
        $data = $request->validate(['aktif' => ['required', 'boolean']]);

        $akun->update(['aktif' => (bool) $data['aktif']]);

        return redirect('/admin/akun')->with('pesan', $akun->aktif
            ? "Akun {$akun->username} diaktifkan."
            : "Akun {$akun->username} dinonaktifkan.");
    }

    public function gantiPassword(Request $request, User $akun): RedirectResponse
    {
        $this->pastikanDikelola($akun);
        $data = $request->validate(['password' => ['required', 'string', 'min:8']]);

        $akun->update(['password' => $data['password']]);

        return redirect('/admin/akun')->with('pesan', "Kata sandi {$akun->username} diganti.");
    }

    private function pastikanDikelola(User $akun): void
    {
        abort_unless(in_array($akun->peran, self::PERAN_YANG_DIKELOLA, true), 404);
    }
}
