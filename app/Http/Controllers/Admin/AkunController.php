<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Support\Facades\DB;
use App\Support\Audit;
use App\Enums\AksiAudit;
use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\LogAudit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Admin mengelola akun verifikator dan petugas check-in. Akun admin tidak dikelola di sini. */
class AkunController extends Controller
{
    private const PERAN_YANG_DIKELOLA = [Peran::Verifikator, Peran::PetugasCheckin];

    private const PESAN = [
        'username.unique' => 'Username ini sudah dipakai.',
        'username.alpha_dash' => 'Username hanya boleh huruf, angka, - dan _.',
        'password.min' => 'Kata sandi minimal 8 karakter.',
    ];

    public function index(): Response
    {
        $loginTerakhir = LogAudit::where('aksi', AksiAudit::Login)
            ->selectRaw('user_id, max(dicatat_pada) as terakhir')
            ->groupBy('user_id')
            ->pluck('terakhir', 'user_id');
        $waktu = 'j M Y H.i';

        return Inertia::render('admin/akun', [
            'daftarAkun' => User::whereIn('peran', self::PERAN_YANG_DIKELOLA)->orderBy('name')->get()->map(fn (User $akun) => [
                'id' => $akun->id,
                'nama' => $akun->name,
                'username' => $akun->username,
                'peran' => $akun->peran->label(),
                'peranNilai' => $akun->peran->value,
                'aktif' => $akun->aktif,
                'dibuat' => $akun->created_at?->translatedFormat($waktu),
                'loginTerakhir' => isset($loginTerakhir[$akun->id]) ? Carbon::parse($loginTerakhir[$akun->id])->translatedFormat($waktu) : null,
            ])->values(),
            'pilihanPeran' => array_map(fn (Peran $p) => ['nilai' => $p->value, 'label' => $p->label()], self::PERAN_YANG_DIKELOLA),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            ...User::aturanAkunBaru(),
            'peran' => $this->aturanPeran(),
        ], self::PESAN);

        DB::transaction(function () use ($data) {
            $akun = User::create($data);
            Audit::catat(AksiAudit::BuatAkun, $akun->namaDiLog(), $akun->peran->label());
        });

        return redirect('/admin/akun')->with('pesan', "Akun {$data['username']} dibuat.");
    }

    public function ubahAktif(Request $request, User $akun): RedirectResponse
    {
        $this->pastikanDikelola($akun);
        $data = $request->validate(['aktif' => ['required', 'boolean']]);

        DB::transaction(function () use ($akun, $data) {
            $akun->update(['aktif' => (bool) $data['aktif']]);
            if ($akun->wasChanged('aktif')) {
                Audit::catat($akun->aktif ? AksiAudit::AktifkanAkun : AksiAudit::NonaktifkanAkun, $akun->namaDiLog());
            }
        });

        return redirect('/admin/akun')->with('pesan', $akun->aktif
            ? "Akun {$akun->username} diaktifkan."
            : "Akun {$akun->username} dinonaktifkan.");
    }

    public function gantiPassword(Request $request, User $akun): RedirectResponse
    {
        $this->pastikanDikelola($akun);
        $data = $request->validate(['password' => ['required', 'string', 'min:8']], self::PESAN);

        DB::transaction(function () use ($akun, $data) {
            $akun->update(['password' => $data['password']]);
            Audit::catat(AksiAudit::GantiKataSandi, $akun->namaDiLog());
        });

        return redirect('/admin/akun')->with('pesan', "Kata sandi {$akun->username} diganti.");
    }

    public function ubahPeran(Request $request, User $akun): RedirectResponse
    {
        $this->pastikanDikelola($akun);
        $data = $request->validate(['peran' => $this->aturanPeran()]);

        DB::transaction(function () use ($akun, $data) {
            $akun->update(['peran' => $data['peran']]);
            if ($akun->wasChanged('peran')) {
                Audit::catat(AksiAudit::UbahPeran, $akun->namaDiLog(), Audit::perubahan($akun, ['peran' => 'peran']));
            }
        });

        return redirect('/admin/akun')->with('pesan', "Peran {$akun->username} sekarang {$akun->peran->label()}.");
    }

    /** @return list<mixed> */
    private function aturanPeran(): array
    {
        return ['required', Rule::in(array_map(fn (Peran $peran) => $peran->value, self::PERAN_YANG_DIKELOLA))];
    }

    private function pastikanDikelola(User $akun): void
    {
        abort_unless(in_array($akun->peran, self::PERAN_YANG_DIKELOLA, true), 404);
    }
}
