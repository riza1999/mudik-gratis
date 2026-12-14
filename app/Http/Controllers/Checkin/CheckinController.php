<?php

namespace App\Http\Controllers\Checkin;

use App\Enums\AksiAudit;
use App\Enums\Kehadiran;
use App\Http\Controllers\Controller;
use App\Models\Bis;
use App\Models\Pembagian;
use App\Models\Pendaftaran;
use App\Models\Penumpang;
use App\Models\Program;
use App\Models\Rute;
use App\Support\Audit;
use App\Support\KodePendaftaran;
use App\Support\Samarkan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Petugas check-in memilih bis lalu menandai kehadiran penumpangnya. */
class CheckinController extends Controller
{
    public function index(): Response
    {
        $program = Program::aktif();

        return Inertia::render('checkin/beranda', [
            'daftarRute' => Rute::dilayani($program)->get()
                ->filter(fn (Rute $rute) => Pembagian::untuk($program, $rute->id)?->diumumkan())
                ->map(fn (Rute $rute) => [
                    'nama' => $rute->nama,
                    'bis' => $rute->bisBerurutan($program)->map(fn (Bis $bis) => [
                        'id' => $bis->id,
                        'nomor' => $bis->nomor,
                        'ringkasan' => $this->ringkasan($bis->perKeluarga($program)),
                    ])->all(),
                ])->values(),
        ]);
    }

    public function show(Request $request, Bis $bis): Response
    {
        $program = $this->pastikanDiumumkan($bis);
        $semua = $bis->perKeluarga($program);
        $cari = $this->kataCari($request);
        $daftar = $cari === '' ? $semua : $semua->filter(fn (Pendaftaran $p) => $this->cocok($p, $cari));

        // Hanya kolom yang tampil; semuanya terbaca di browser (ADR 0005).
        return Inertia::render('checkin/bis', [
            'bis' => ['id' => $bis->id, 'nomor' => $bis->nomor, 'rute' => $bis->rute->nama],
            'cari' => $cari,
            'ringkasan' => $this->ringkasan($semua),
            'manifest' => "/checkin/bis/{$bis->id}/manifest.pdf",
            'daftar' => $daftar->map(fn (Pendaftaran $p) => [
                'kode' => $p->kode,
                'nama' => $p->nama_pendaftar,
                'penumpang' => $p->penumpang->map(fn (Penumpang $penumpang) => [
                    'id' => $penumpang->id,
                    'nama' => $penumpang->nama,
                    'usia' => $penumpang->usiaBerlaku(),
                    'balita' => $penumpang->balita(),
                    'nik' => Samarkan::nik($penumpang->nik),
                    'kehadiran' => $penumpang->kehadiran?->value,
                ])->values(),
            ])->values(),
        ]);
    }

    /**
     * Membuka keluarga dari kode hasil pindai QR atau ketikan manual, di bis yang sedang dipilih.
     */
    public function pindai(Request $request, Bis $bis): RedirectResponse
    {
        $program = $this->pastikanDiumumkan($bis);
        $masukan = $request->query('kode');
        $masukan = is_string($masukan) ? trim($masukan) : '';
        $keHalamanBis = redirect("/checkin/bis/{$bis->id}");
        if ($masukan === '') {
            return $keHalamanBis;
        }
        // QR asing tanpa huruf atau angka tetap harus dijawab "tidak ditemukan".
        $kode = KodePendaftaran::rapikan($masukan) ?: $masukan;

        $pendaftaran = Pendaftaran::query()->where('program_id', $program->id)->where('kode', $kode)->first();
        if (! $pendaftaran) {
            return $keHalamanBis->withErrors(['kode' => "Kode {$kode} tidak ditemukan."]);
        }

        $bisTerdaftar = $pendaftaran->bisDiumumkan();
        if (! $bisTerdaftar) {
            return $keHalamanBis->withErrors(['kode' => "Pendaftaran {$kode} tidak punya bis yang sudah diumumkan."]);
        }
        if (! $bisTerdaftar->is($bis)) {
            return $keHalamanBis->withErrors(['kode' => "Pendaftaran {$kode} terdaftar di bis {$bisTerdaftar->nomor} ({$bisTerdaftar->rute->nama}), bukan bis ini."]);
        }

        return redirect("/checkin/bis/{$bis->id}?cari={$kode}");
    }

    /** Menandai satu penumpang hadir atau tidak hadir; tandanya boleh diubah lagi. */
    public function tandai(Request $request, Penumpang $penumpang): RedirectResponse
    {
        $pendaftaran = $penumpang->pendaftaran;
        $bis = $this->bisCheckin($pendaftaran);
        $data = $request->validate(['kehadiran' => ['required', Rule::enum(Kehadiran::class)]]);

        DB::transaction(function () use ($pendaftaran, $penumpang, $data) {
            Program::kunciBelumDiarsipkan($pendaftaran->program_id);
            // Dibaca ulang setelah kunci: penerimaannya bisa baru saja dicabut admin.
            $this->bisCheckin($pendaftaran->refresh());
            $this->catatKehadiran($pendaftaran, $penumpang, Kehadiran::from($data['kehadiran']));
        });

        return $this->kembali($request, $bis);
    }

    public function hadirSemua(Request $request, Bis $bis, Pendaftaran $pendaftaran): RedirectResponse
    {
        abort_unless($this->bisCheckin($pendaftaran)->is($bis), 404);

        DB::transaction(function () use ($pendaftaran) {
            Program::kunciBelumDiarsipkan($pendaftaran->program_id);
            $this->bisCheckin($pendaftaran->refresh());
            foreach ($pendaftaran->penumpang as $penumpang) {
                $this->catatKehadiran($pendaftaran, $penumpang, Kehadiran::Hadir);
            }
        });

        return $this->kembali($request, $bis);
    }

    /**
     * Bis tempat pendaftaran ini di-check-in: diterima di program aktif, di bis yang sudah diumumkan.
     */
    private function bisCheckin(Pendaftaran $pendaftaran): Bis
    {
        $bis = $pendaftaran->program_id === Program::aktif()?->id ? $pendaftaran->bisDiumumkan() : null;

        return $bis ?? abort(404);
    }

    /** Panggil di dalam transaksi. */
    private function catatKehadiran(Pendaftaran $pendaftaran, Penumpang $penumpang, Kehadiran $kehadiran): void
    {
        // Dibaca ulang dengan kunci: petugas lain bisa menandai penumpang yang sama bersamaan.
        $penumpang = Penumpang::query()->lockForUpdate()->findOrFail($penumpang->id);
        $semula = $penumpang->kehadiran;
        if ($semula === $kehadiran) {
            return;
        }
        $penumpang->update(['kehadiran' => $kehadiran]);
        // Urutan penumpang, bukan nama: log tidak memuat data pribadi.
        Audit::catat(AksiAudit::CheckIn, $pendaftaran->namaDiLog(), sprintf(
            'penumpang %d: %s → %s', $penumpang->urutan(), mb_strtolower($semula?->label() ?? 'belum'), mb_strtolower($kehadiran->label()),
        ));
    }

    /** Kembali ke daftar bis dengan pencarian yang sama; posisi gulir dijaga di browser. */
    private function kembali(Request $request, Bis $bis): RedirectResponse
    {
        $cari = $this->kataCari($request);

        return redirect("/checkin/bis/{$bis->id}".($cari === '' ? '' : '?'.http_build_query(['cari' => $cari])));
    }

    /** Kata pencarian dari query atau form; yang bukan teks (mis. `cari[]=x`) diabaikan. */
    private function kataCari(Request $request): string
    {
        $cari = $request->input('cari');

        return is_string($cari) ? trim($cari) : '';
    }

    /** Cocok kalau kode pendaftaran sama, atau nama pendaftar atau penumpang memuat kata yang dicari. */
    private function cocok(Pendaftaran $pendaftaran, string $cari): bool
    {
        return $pendaftaran->kode === KodePendaftaran::rapikan($cari)
            || $pendaftaran->penumpang->pluck('nama')->push($pendaftaran->nama_pendaftar)
                ->contains(fn (string $nama) => mb_stripos($nama, $cari) !== false);
    }

    /**
     * Jumlah penumpang (termasuk balita) per tanda kehadiran.
     *
     * @param  Collection<int, Pendaftaran>  $daftar
     * @return array{hadir: int, tidakHadir: int, belum: int}
     */
    private function ringkasan(Collection $daftar): array
    {
        $penumpang = $daftar->toBase()->flatMap(fn (Pendaftaran $p) => $p->penumpang);

        return [
            'hadir' => $penumpang->where('kehadiran', Kehadiran::Hadir)->count(),
            'tidakHadir' => $penumpang->where('kehadiran', Kehadiran::TidakHadir)->count(),
            'belum' => $penumpang->whereNull('kehadiran')->count(),
        ];
    }

    /** Check-in hanya untuk bis program aktif, di rute yang pembagiannya sudah diumumkan. */
    private function pastikanDiumumkan(Bis $bis): Program
    {
        $program = Program::aktif();
        abort_unless($program?->id === $bis->program_id && Pembagian::untuk($program, $bis->rute_id)?->diumumkan(), 404);

        return $program;
    }
}
