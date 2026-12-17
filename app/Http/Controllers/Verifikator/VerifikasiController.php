<?php

namespace App\Http\Controllers\Verifikator;

use App\Support\Audit;
use App\Support\NotifikasiEmail;
use App\Enums\AksiAudit;
use App\Enums\AlasanPenolakan;
use App\Enums\JenisNotifikasi;
use App\Enums\StatusPendaftaran;
use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\Penumpang;
use App\Models\Program;
use App\Models\Rute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Verifikator memeriksa pendaftaran menunggu beserta file KK-nya. Terima, tolak, dan koreksi usia
 * juga dipakai admin lewat rute /admin.
 */
class VerifikasiController extends Controller
{
    /** Ringkasan antrean per rute, atau hasil pencarian kalau ada kata cari. Hanya kolom yang tampil (ADR 0005). */
    public function index(Request $request): Response
    {
        $cari = $request->query('cari');
        $cari = is_string($cari) ? trim($cari) : '';
        if ($cari !== '') {
            return Inertia::render('verifikator/cari', [
                'cari' => $cari,
                'hasil' => $this->cariPendaftaran($cari)->map(fn (Pendaftaran $p) => [
                    'kode' => $p->kode,
                    'nama' => $p->nama_pendaftar,
                    'rute' => $p->rute->nama,
                    'status' => $p->status->label(),
                ])->values(),
            ]);
        }

        $menunggu = $this->menunggu()
            ->selectRaw('rute_id, count(*) as jumlah, min(diajukan_pada) as terlama')
            ->groupBy('rute_id')
            ->toBase()
            ->get()
            ->keyBy('rute_id');

        return Inertia::render('verifikator/antrean', [
            'daftarRute' => Rute::semua()->map(fn (Rute $rute) => [
                'id' => $rute->id,
                'nama' => $rute->nama,
                'sisaKuota' => $rute->sisaKuota(),
                'menunggu' => (int) ($menunggu->get($rute->id)->jumlah ?? 0),
                'terlama' => $menunggu->has($rute->id)
                    ? Carbon::parse($menunggu->get($rute->id)->terlama)->translatedFormat('j M H.i')
                    : null,
            ])->values(),
        ]);
    }

    /** Antrean satu rute, dari yang paling lama diajukan; nomor antrean berlanjut antarhalaman. */
    public function rute(int $rute): Response
    {
        $rute = Rute::semua()->firstWhere('id', $rute) ?? abort(404);
        $daftar = $this->menunggu()
            ->where('rute_id', $rute->id)
            ->withCount('penumpang')
            ->orderBy('diajukan_pada')
            ->orderBy('id')
            ->paginate(50);

        return Inertia::render('verifikator/rute', [
            'rute' => ['nama' => $rute->nama, 'sisaKuota' => $rute->sisaKuota()],
            'menunggu' => $daftar->total(),
            'antrean' => collect($daftar->items())->map(fn (Pendaftaran $p, int $i) => [
                'nomor' => $daftar->firstItem() + $i,
                'kode' => $p->kode,
                'nama' => $p->nama_pendaftar,
                'jumlahPenumpang' => $p->penumpang_count,
                'diajukan' => $p->diajukan_pada->translatedFormat('j M H.i'),
            ]),
            'halaman' => $this->halaman($daftar),
        ]);
    }

    /** @return Builder<Pendaftaran> pendaftaran menunggu di program aktif */
    private function menunggu(): Builder
    {
        return Pendaftaran::query()
            ->where('program_id', Program::aktif()?->id)
            ->where('status', StatusPendaftaran::Menunggu);
    }

    /** Nomor KK, NIK, dan WhatsApp tampil utuh: verifikator mencocokkannya dengan file KK. */
    public function show(Pendaftaran $pendaftaran): Response
    {
        $this->pastikanBelumDiarsipkan($pendaftaran);
        $pendaftaran->load(['rute', 'penumpang']);

        return Inertia::render('verifikator/pendaftaran', [
            'pendaftaran' => [
                'kode' => $pendaftaran->kode,
                'nama' => $pendaftaran->nama_pendaftar,
                'status' => $pendaftaran->status->label(),
                'menunggu' => $pendaftaran->status === StatusPendaftaran::Menunggu,
                'usiaBisaDikoreksi' => $pendaftaran->aktif(),
                'rute' => $pendaftaran->rute->nama,
                'ruteId' => $pendaftaran->rute_id,
                'sisaKuota' => max(0, $pendaftaran->rute->sisaKuotaTerkini($pendaftaran->program)),
                'nomorKk' => $pendaftaran->nomor_kk,
                'whatsapp' => $pendaftaran->nomor_whatsapp,
                'alasanPenolakan' => $pendaftaran->alasan_penolakan,
                'versi' => $pendaftaran->versi(),
            ],
            'tautanWhatsapp' => $pendaftaran->tautanWhatsapp(),
            'penumpang' => $pendaftaran->penumpang->map(fn (Penumpang $p) => [
                'id' => $p->id,
                'nama' => $p->nama,
                'nik' => $p->nik,
                'usia' => $p->usiaBerlaku(),
                'balita' => $p->balita(),
                // Hanya terisi kalau usianya dikoreksi.
                'usiaNik' => $p->usia_koreksi === null ? null : $p->usia,
            ])->values(),
            'pilihanAlasan' => AlasanPenolakan::pilihan(),
            'fileKk' => "/kk/{$pendaftaran->kode}",
        ]);
    }

    /**
     * Usia koreksi menggantikan hasil hitung NIK. Baris rute dikunci (seperti saat mendaftar),
     * dan pada pendaftaran diterima, koreksi yang membuat balita memakai kursi ditolak kalau rute
     * sudah penuh atau bisnya yang sudah diumumkan sudah penuh.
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
            if (! $pendaftaran->aktif()) {
                throw ValidationException::withMessages(['usia' => 'Usia hanya bisa dikoreksi untuk pendaftaran yang menunggu atau diterima.']);
            }

            $program = $pendaftaran->program;
            $semulaBalita = $penumpang->balita();
            $usiaSemula = $penumpang->usiaBerlaku();
            $penumpang->usia_koreksi = (int) $data['usia'];
            if ($pendaftaran->status === StatusPendaftaran::Diterima && $semulaBalita && ! $penumpang->balita()) {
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

        $awalan = $request->is('admin/*') ? '/admin' : '/verifikator';

        return redirect("{$awalan}/pendaftaran/{$pendaftaran->kode}")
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
            'alasan' => ['required', Rule::enum(AlasanPenolakan::class)->only(AlasanPenolakan::untukTolak())],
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
     * Mencari di program aktif.
     *
     * @return Collection<int, Pendaftaran>
     */
    private function cariPendaftaran(string $cari): Collection
    {
        return Pendaftaran::query()
            ->with('rute')
            ->where('program_id', Program::aktif()?->id)
            ->cocok($cari)
            ->orderBy('created_at')
            ->limit(50)
            ->get();
    }

    /**
     * Menerima memakai kuota. Panggil di dalam transaksi setelah program dikunci (kirim ulang
     * mengunci baris yang sama, jadi rute dan penumpang tidak berubah di tengah jalan). Pendaftaran
     * yang sudah diputuskan atau dikirim ulang dilewati; pesannya ditangani putuskan().
     */
    private function pastikanKursiCukup(Pendaftaran $pendaftaran, mixed $versi): void
    {
        // Rute dikunci sebelum bacaan biasa apa pun (lihat PengajuanPendaftaran::simpan).
        $terkini = Pendaftaran::query()->lockForUpdate()->findOrFail($pendaftaran->id);
        $rute = Rute::query()->lockForUpdate()->findOrFail($terkini->rute_id);
        if ($terkini->status !== StatusPendaftaran::Menunggu
            || (is_string($versi) && $terkini->versi() !== $versi)) {
            return;
        }

        // Tanpa bis, pendaftaran berisi balita saja pun tidak bisa ditempatkan.
        if ($rute->kuotaTerkini($terkini->program) === 0) {
            throw ValidationException::withMessages(['pendaftaran' => "Tidak bisa diterima: rute {$rute->nama} belum punya bis."]);
        }

        $perlu = $terkini->kursiTerpakai();
        $sisa = max(0, $rute->sisaKuotaTerkini($terkini->program));
        if ($perlu > $sisa) {
            throw ValidationException::withMessages(['pendaftaran' => "Tidak bisa diterima: sisa kuota rute {$rute->nama} {$sisa} kursi, pendaftaran ini butuh {$perlu} kursi."]);
        }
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
            if ($status === StatusPendaftaran::Diterima) {
                $this->pastikanKursiCukup($pendaftaran, $versi);
            }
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

        $pendaftaran->refresh();
        NotifikasiEmail::kirim($status === StatusPendaftaran::Diterima ? JenisNotifikasi::Diterima : JenisNotifikasi::Ditolak, $pendaftaran);

        $pesan = "Pendaftaran {$pendaftaran->kode} {$status->label()}.";
        // Admin tidak punya antrean, jadi tetap di detail, yang sudah punya tombol WhatsApp.
        if ($request->is('admin/*')) {
            return redirect("/admin/pendaftaran/{$pendaftaran->kode}")->with('pesan', $pesan);
        }

        // Verifikator kembali ke antrean, jadi tombolnya ikut di pesan hasil keputusan. Flash Inertia
        // hanya sampai ke halaman berikutnya dan tidak tersimpan di riwayat browser.
        Inertia::flash('hubungi', $pendaftaran->tautanWhatsapp());

        return redirect("/verifikator/rute/{$pendaftaran->rute_id}")->with('pesan', $pesan);
    }
}
