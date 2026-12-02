<?php

namespace App\Http\Controllers\Verifikator;

use App\Support\Audit;
use App\Enums\AksiAudit;
use App\Enums\AlasanPenolakan;
use App\Enums\StatusPendaftaran;
use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\Penumpang;
use App\Models\Program;
use App\Models\Rute;
use App\Support\KodePendaftaran;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Verifikator memeriksa pendaftaran menunggu beserta file KK-nya. */
class VerifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));
        if ($cari !== '') {
            return view('verifikator.cari', ['cari' => $cari, 'hasil' => $this->cariPendaftaran($cari)]);
        }

        $menunggu = Pendaftaran::query()
            ->with('penumpang')
            ->where('program_id', Program::aktif()?->id)
            ->where('status', StatusPendaftaran::Menunggu)
            ->orderBy('diajukan_pada')
            ->orderBy('id')
            ->get()
            ->groupBy('rute_id');

        return view('verifikator.antrean', [
            'daftarRute' => Rute::query()->orderBy('urutan')->get(),
            'menungguPerRute' => $menunggu,
        ]);
    }

    public function show(Pendaftaran $pendaftaran): View
    {
        $this->pastikanBelumDiarsipkan($pendaftaran);

        return view('verifikator.pendaftaran', [
            'pendaftaran' => $pendaftaran->load(['rute', 'penumpang']),
            'pilihanAlasan' => AlasanPenolakan::cases(),
        ]);
    }

    /**
     * Usia koreksi menggantikan hasil hitung NIK. Baris rute dikunci (seperti saat mendaftar),
     * dan koreksi yang membuat balita memakai kursi ditolak kalau rute sudah penuh atau bisnya
     * yang sudah diumumkan sudah penuh.
     */
    public function koreksiUsia(Request $request, Pendaftaran $pendaftaran, Penumpang $penumpang): RedirectResponse
    {
        abort_unless($penumpang->pendaftaran_id === $pendaftaran->id, 404);
        $this->pastikanBelumDiarsipkan($pendaftaran);
        $data = $request->validate(['usia' => ['required', 'integer', 'min:0', 'max:120']], [
            'usia.*' => 'Usia koreksi harus angka 0 sampai 120.',
        ]);

        DB::transaction(function () use ($pendaftaran, $penumpang, $data) {
            Program::kunciBelumDiarsipkan($pendaftaran->program_id);
            $rute = Rute::query()->lockForUpdate()->findOrFail($pendaftaran->rute_id);
            // Dibaca ulang setelah kunci: status atau usia bisa berubah oleh verifikator lain.
            $pendaftaran->refresh();
            $penumpang->refresh();
            if (! $pendaftaran->memakaiKuota()) {
                throw ValidationException::withMessages(['usia' => 'Usia hanya bisa dikoreksi untuk pendaftaran yang menunggu atau diterima.']);
            }

            $program = $pendaftaran->program;
            $semulaBalita = $penumpang->balita();
            $usiaSemula = $penumpang->usiaBerlaku();
            $penumpang->usia_koreksi = (int) $data['usia'];
            if ($semulaBalita && ! $penumpang->balita()) {
                $awalPesan = "Koreksi ini membuat {$penumpang->nama} memakai kursi, tetapi";
                if ($rute->sisaKuotaTerkini($program) < 1) {
                    throw ValidationException::withMessages(['usia' => "{$awalPesan} rute {$rute->nama} sudah penuh."]);
                }
                $bis = $pendaftaran->bisDiumumkan();
                if ($bis && $bis->kursiTerisi($program) >= $bis->kapasitas) {
                    throw ValidationException::withMessages(['usia' => "{$awalPesan} bis {$bis->nomor} yang sudah diumumkan sudah penuh."]);
                }
            }

            if ($usiaSemula === $penumpang->usiaBerlaku()) {
                return;
            }
            $penumpang->save();
            // Urutan penumpang, bukan nama: log tidak ikut dianonimkan, jadi tidak memuat data pribadi.
            Audit::catat(AksiAudit::KoreksiUsia, $pendaftaran->namaDiLog(), "penumpang {$penumpang->urutan()}: {$usiaSemula} → {$penumpang->usia_koreksi} tahun");
        });

        return redirect("/verifikator/pendaftaran/{$pendaftaran->kode}")
            ->with('pesan', "Usia {$penumpang->nama} dikoreksi menjadi {$data['usia']} tahun.");
    }

    public function terima(Request $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        $this->pastikanBelumDiarsipkan($pendaftaran);

        return $this->putuskan($request, $pendaftaran, StatusPendaftaran::Diterima, null, null);
    }

    public function tolak(Request $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        $this->pastikanBelumDiarsipkan($pendaftaran);

        $data = $request->validate([
            'alasan' => ['required', Rule::enum(AlasanPenolakan::class)],
            'catatan' => ['nullable', 'string', 'max:500', 'required_if:alasan,'.AlasanPenolakan::Lainnya->value],
        ], [
            'alasan.required' => 'Pilih alasan penolakan.',
            'alasan.enum' => 'Pilih alasan penolakan dari daftar.',
            'catatan.required_if' => 'Tuliskan alasannya kalau memilih Lainnya.',
        ]);

        $alasan = AlasanPenolakan::from($data['alasan']);

        return $this->putuskan($request, $pendaftaran, StatusPendaftaran::Ditolak, $alasan->teks($data['catatan'] ?? null), $alasan->teksLog($data['catatan'] ?? null));
    }

    /** Program arsip hanya-baca, dan verifikator hanya bekerja di program aktif. */
    private function pastikanBelumDiarsipkan(Pendaftaran $pendaftaran): void
    {
        abort_if($pendaftaran->program->diarsipkan(), 404);
    }

    /**
     * Mencari di program aktif lewat kode pendaftaran, nomor KK, nama pendaftar, atau nama penumpang.
     *
     * @return Collection<int, Pendaftaran>
     */
    private function cariPendaftaran(string $cari): Collection
    {
        // LIKE tidak membedakan huruf besar-kecil di SQLite maupun collation bawaan MySQL.
        // % dan _ dibuang supaya tidak menjadi wildcard (tanda escape LIKE berbeda antar database).
        $nama = str_replace(['%', '_'], '', $cari);
        $pola = $nama === '' ? null : '%'.$nama.'%';

        return Pendaftaran::query()
            ->with('rute')
            ->where('program_id', Program::aktif()?->id)
            ->where(fn ($q) => $q
                ->where('kode', KodePendaftaran::rapikan($cari))
                ->orWhere('nomor_kk', $cari)
                ->when($pola, fn ($q) => $q
                    ->orWhere('nama_pendaftar', 'like', $pola)
                    ->orWhereHas('penumpang', fn ($p) => $p->where('nama', 'like', $pola))))
            ->orderBy('created_at')
            ->limit(50)
            ->get();
    }

    /**
     * Status hanya diubah kalau masih menunggu, dalam satu UPDATE bersyarat, supaya dua
     * verifikator tidak bisa memutuskan pendaftaran yang sama dengan hasil bertentangan.
     * Formulir keputusan membawa versi data yang dilihat verifikator; kalau pendaftaran sudah
     * dikirim ulang sejak halaman dibuka, keputusan ditolak.
     */
    private function putuskan(Request $request, Pendaftaran $pendaftaran, StatusPendaftaran $status, ?string $alasanPenolakan, ?string $ringkasanLog): RedirectResponse
    {
        $versi = $request->input('versi');
        $berubah = DB::transaction(function () use ($pendaftaran, $status, $alasanPenolakan, $ringkasanLog, $versi) {
            Program::kunciBelumDiarsipkan($pendaftaran->program_id);
            $berubah = Pendaftaran::query()
                ->whereKey($pendaftaran->getKey())
                ->where('status', StatusPendaftaran::Menunggu)
                ->when(is_string($versi), fn ($q) => $q->where('diajukan_pada', $versi))
                ->update(['status' => $status, 'alasan_penolakan' => $alasanPenolakan, 'updated_at' => now()]);
            if ($berubah > 0) {
                Audit::catat($status === StatusPendaftaran::Diterima ? AksiAudit::Terima : AksiAudit::Tolak, $pendaftaran->namaDiLog(), $ringkasanLog);
            }

            return $berubah;
        });

        if ($berubah === 0) {
            $pendaftaran->refresh();

            return back()->withErrors(['pendaftaran' => $pendaftaran->status === StatusPendaftaran::Menunggu
                ? 'Pendaftaran ini sudah dikirim ulang dengan data baru. Muat ulang halaman sebelum memutuskan.'
                : "Status pendaftaran ini sudah berubah menjadi {$pendaftaran->status->label()}. Muat ulang halaman sebelum memutuskan."]);
        }

        return redirect('/verifikator')->with('pesan', "Pendaftaran {$pendaftaran->kode} {$status->label()}.");
    }
}
