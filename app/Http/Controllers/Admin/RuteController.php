<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AksiAudit;
use App\Http\Controllers\Controller;
use App\Models\Rute;
use App\Support\Audit;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Admin mengatur daftar induk rute. Rute dipilih per program di halaman programnya. */
class RuteController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/rute', [
            'daftarRute' => Rute::query()->orderBy('urutan')->get()->map(fn (Rute $rute) => [
                'id' => $rute->id,
                'nama' => $rute->nama,
                'dipakai' => $rute->dipakai(),
            ])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        DB::transaction(function () use ($data) {
            // Rute baru di urutan paling akhir.
            $rute = Rute::create([...$data, 'urutan' => Rute::query()->lockForUpdate()->max('urutan') + 1]);
            Audit::catat(AksiAudit::TambahRute, $rute->namaDiLog());
        });

        return $this->keDaftar("Rute {$data['nama']} ditambahkan.");
    }

    public function update(Request $request, Rute $rute): RedirectResponse
    {
        $data = $this->validasi($request, $rute);

        DB::transaction(function () use ($rute, $data) {
            $rute->update($data);
            $perubahan = Audit::perubahan($rute, ['nama' => 'nama']);
            if ($perubahan) {
                Audit::catat(AksiAudit::UbahRute, $rute->namaDiLog(), $perubahan);
            }
        });

        return $this->keDaftar("Rute {$rute->nama} diubah.");
    }

    public function destroy(Rute $rute): RedirectResponse
    {
        DB::transaction(function () use ($rute) {
            // Dikunci: program tidak bisa memilih rute ini di antara pemeriksaan dan penghapusan.
            Rute::query()->lockForUpdate()->findOrFail($rute->id);
            if ($rute->dipakai()) {
                throw ValidationException::withMessages(['rute' => "Rute {$rute->nama} tidak bisa dihapus: sudah dipakai program."]);
            }
            $rute->delete();
            Audit::catat(AksiAudit::HapusRute, $rute->namaDiLog());
        });

        return $this->keDaftar("Rute {$rute->nama} dihapus.");
    }

    /** @return array{nama: string} */
    private function validasi(Request $request, ?Rute $rute = null): array
    {
        // Huruf besar-kecil diabaikan, juga di SQLite yang membandingkan apa adanya.
        $unik = function (string $kolom, string $nama, Closure $gagal) use ($rute) {
            if (Rute::query()->whereRaw('lower(nama) = ?', [mb_strtolower($nama)])->whereKeyNot($rute->id ?? 0)->exists()) {
                $gagal('Nama rute ini sudah ada.');
            }
        };

        return $request->validate(['nama' => ['bail', 'required', 'string', 'max:50', $unik]]);
    }

    private function keDaftar(string $pesan): RedirectResponse
    {
        return redirect('/admin/rute')->with('pesan', $pesan);
    }
}
