<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AksiAudit;
use App\Enums\JenisNotifikasi;
use App\Enums\StatusJadwal;
use App\Enums\StatusPendaftaran;
use App\Http\Controllers\Controller;
use App\Models\Bis;
use App\Models\Pembagian;
use App\Models\Pendaftaran;
use App\Models\Program;
use App\Models\Rute;
use App\Support\Audit;
use App\Support\NotifikasiEmail;
use App\Support\PembagianBis;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Admin membuat draf pembagian bis per rute, menyesuaikannya, lalu mengumumkannya. */
class PembagianController extends Controller
{
    public function index(): Response
    {
        $program = Program::aktif();
        $menunggu = $this->jumlahPerRute($program, StatusPendaftaran::Menunggu);
        $diterima = $this->jumlahPerRute($program, StatusPendaftaran::Diterima);
        $pembagian = Pembagian::query()->where('program_id', $program?->id)->get()->keyBy('rute_id');

        return Inertia::render('admin/pembagian-daftar', [
            'daftarRute' => Rute::dilayani($program)->get()->map(fn (Rute $rute) => [
                'id' => $rute->id,
                'nama' => $rute->nama,
                'diterima' => $diterima->get($rute->id, 0),
                'menunggu' => $menunggu->get($rute->id, 0),
                'dibuatPada' => $pembagian->get($rute->id)?->dibuat_pada->translatedFormat('j M H.i'),
                'diumumkanPada' => $pembagian->get($rute->id)?->diumumkan_pada?->translatedFormat('j M H.i'),
            ])->values(),
        ]);
    }

    public function show(Rute $rute): Response
    {
        $program = Program::aktif();
        abort_unless((bool) $program?->melayani($rute->id), 404);
        $diterima = $this->diterima($program, $rute)->get();
        $pembagian = Pembagian::untuk($program, $rute->id);
        $daftarBis = $rute->bisBerurutan($program);

        return Inertia::render('admin/pembagian', [
            'rute' => ['id' => $rute->id, 'nama' => $rute->nama],
            'pembagian' => $pembagian ? [
                'dibuatPada' => $pembagian->dibuat_pada->translatedFormat('j F Y H.i'),
                'diumumkanPada' => $pembagian->diumumkan_pada?->translatedFormat('j F Y H.i'),
            ] : null,
            'daftarBis' => $daftarBis->map(function (Bis $bis) use ($diterima) {
                $isi = $diterima->where('bis_id', $bis->id);

                return [
                    'id' => $bis->id,
                    'nomor' => $bis->nomor,
                    'kapasitas' => $bis->kapasitas,
                    'terisi' => $this->jumlahKursi($isi),
                    'pendaftaran' => $this->ringkas($isi),
                ];
            })->values(),
            // Tanpa draf belum ada penempatan, jadi belum ada yang "tidak muat".
            'tidakMuat' => $pembagian ? $this->ringkas($diterima->whereNull('bis_id')) : [],
            'pesanBlokir' => $this->pesanBlokir($program, $rute),
            'pesanBlokirUmumkan' => $pembagian && ! $pembagian->diumumkan()
                ? $this->pesanBlokirUmumkan($program, $rute, $daftarBis, $diterima) : null,
        ]);
    }

    /**
     * Hanya kolom yang ditampilkan; tanpa NIK, nomor KK, atau WhatsApp.
     *
     * @param  Collection<int, Pendaftaran>  $daftar  dengan penumpang dimuat
     * @return list<array{kode: string, nama: string, kursi: int, penumpang: int}>
     */
    private function ringkas(Collection $daftar): array
    {
        return array_values($daftar->map(fn (Pendaftaran $p) => [
            'kode' => $p->kode,
            'nama' => $p->nama_pendaftar,
            'kursi' => $p->kursiTerpakai(),
            'penumpang' => $p->penumpang->count(),
        ])->all());
    }

    /** Membuat (atau membuat ulang) draf pembagian rute ini. */
    public function store(Rute $rute): RedirectResponse
    {
        $program = Program::aktif() ?? abort(404);

        DB::transaction(function () use ($program, $rute) {
            Program::kunciBelumDiarsipkan($program->id);
            // Kunci rute seperti saat mendaftar: pendaftaran dan perubahan bis tidak bisa menyalip.
            Rute::query()->lockForUpdate()->findOrFail($rute->id);
            abort_unless($program->melayani($rute->id), 404);

            if (Pembagian::untuk($program, $rute->id)?->diumumkan()) {
                $this->tolak($this->pesanTerkunci($rute));
            }
            if ($pesan = $this->pesanBlokir($program, $rute)) {
                $this->tolak($pesan);
            }

            $diterima = $this->diterima($program, $rute)->get();
            $hasil = PembagianBis::bagi(
                $rute->bisBerurutan($program)->map(fn ($bis) => ['id' => $bis->id, 'kapasitas' => $bis->kapasitas])->all(),
                // Waktu daftar = waktu pertama mendaftar; kirim ulang tidak menggesernya.
                $diterima->map(fn (Pendaftaran $p) => ['id' => $p->id, 'kursi' => $p->kursiTerpakai(), 'waktu_daftar' => $p->created_at])->all(),
            );

            Pendaftaran::query()->whereIn('id', $diterima->modelKeys())->update(['bis_id' => null]);
            foreach ($hasil->penempatan as $idPendaftaran => $idBis) {
                Pendaftaran::query()->whereKey($idPendaftaran)->update(['bis_id' => $idBis]);
            }
            Pembagian::query()->updateOrCreate(
                ['program_id' => $program->id, 'rute_id' => $rute->id],
                ['dibuat_pada' => now()],
            );

            Audit::catat(AksiAudit::BuatPembagian, "Pembagian {$rute->nama}", sprintf(
                '%d pendaftaran ditempatkan, %d tidak muat', count($hasil->penempatan), count($hasil->tidakMuat),
            ));
        });

        return redirect("/admin/pembagian/{$rute->id}")->with('pesan', 'Draf pembagian dibuat.');
    }

    /**
     * Memindahkan satu pendaftaran diterima ke bis lain di rute yang sama, atau menempatkan yang belum
     * punya bis. Ditolak setelah diumumkan.
     */
    public function pindah(Request $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        $program = Program::aktif() ?? abort(404);
        abort_unless($pendaftaran->program_id === $program->id, 404);
        $idBis = (int) $request->validate(['bis_id' => ['required', 'integer']])['bis_id'];
        $rute = $pendaftaran->rute;

        DB::transaction(function () use ($program, $rute, $pendaftaran, $idBis) {
            Program::kunciBelumDiarsipkan($program->id);
            Rute::query()->lockForUpdate()->findOrFail($rute->id);
            $this->pastikanBisaDiubah($program, $rute);

            $pendaftaran->refresh()->load(['penumpang', 'bis']);
            if ($pendaftaran->status !== StatusPendaftaran::Diterima) {
                $this->tolak('Hanya pendaftaran diterima yang bisa ditempatkan ke bis.');
            }
            $bis = Bis::query()->where('program_id', $program->id)->where('rute_id', $rute->id)->find($idBis)
                ?? $this->tolak("Bis tujuan harus di rute {$rute->nama}.");
            if ($pendaftaran->bis_id === $bis->id) {
                return;
            }

            $perlu = $pendaftaran->kursiTerpakai();
            $sisa = max(0, $bis->kapasitas - $bis->kursiTerisi($program));
            if ($perlu > $sisa) {
                $this->tolak("Kursi bis {$bis->nomor} tidak cukup: perlu {$perlu}, sisa {$sisa}.");
            }

            $asal = $pendaftaran->bis->nomor ?? 'belum ditempatkan';
            $pendaftaran->forceFill(['bis_id' => $bis->id])->save();
            Audit::catat(AksiAudit::PindahBis, $pendaftaran->namaDiLog(), "{$asal} → {$bis->nomor}");
        });

        return redirect("/admin/pembagian/{$rute->id}")->with('pesan', "Pendaftaran {$pendaftaran->kode} dipindahkan.");
    }

    /** Mengumumkan pembagian rute ini: nomor bis tampil di halaman status dan pembagian terkunci. */
    public function umumkan(Rute $rute): RedirectResponse
    {
        $program = Program::aktif() ?? abort(404);

        DB::transaction(function () use ($program, $rute) {
            Program::kunciBelumDiarsipkan($program->id);
            Rute::query()->lockForUpdate()->findOrFail($rute->id);
            abort_unless($program->melayani($rute->id), 404);
            $pembagian = $this->pastikanBisaDiubah($program, $rute);

            if ($pesan = $this->pesanBlokirUmumkan(
                // Dibaca ulang setelah dikunci: pembukaan kembali tidak bisa menyalip.
                Program::findOrFail($program->id), $rute, $rute->bisBerurutan($program), $this->diterima($program, $rute)->get(),
            )) {
                $this->tolak($pesan);
            }

            $pembagian->update(['diumumkan_pada' => now()]);
            Audit::catat(AksiAudit::UmumkanPembagian, "Pembagian {$rute->nama}");
        });

        // Pengumuman sudah tersimpan: galat di sini dicatat, bukan ditampilkan sebagai pengumuman gagal.
        rescue(fn () => $this->diterima($program, $rute)->get()
            ->each(fn (Pendaftaran $pendaftaran) => NotifikasiEmail::kirim(JenisNotifikasi::BisDiumumkan, $pendaftaran)));

        return redirect("/admin/pembagian/{$rute->id}")->with('pesan', 'Pembagian diumumkan.');
    }

    /** Draf harus ada dan belum diumumkan. */
    private function pastikanBisaDiubah(Program $program, Rute $rute): Pembagian
    {
        $pembagian = $this->pastikanAdaPembagian($program, $rute);
        if ($pembagian->diumumkan()) {
            $this->tolak($this->pesanTerkunci($rute));
        }

        return $pembagian;
    }

    private function pastikanAdaPembagian(Program $program, Rute $rute): Pembagian
    {
        return Pembagian::untuk($program, $rute->id) ?? $this->tolak("Buat pembagian rute {$rute->nama} dulu.");
    }

    private function pesanTerkunci(Rute $rute): string
    {
        return "Pembagian rute {$rute->nama} sudah diumumkan dan tidak bisa diubah.";
    }

    /**
     * Umumkan ditolak selama pendaftaran belum ditutup, ada pendaftaran menunggu di rute ini, ada
     * pendaftaran diterima tanpa bis, atau ada bis yang kelebihan muatan.
     *
     * @param  Collection<int, Bis>  $daftarBis
     * @param  Collection<int, Pendaftaran>  $diterima  dengan penumpang dimuat
     */
    private function pesanBlokirUmumkan(Program $program, Rute $rute, Collection $daftarBis, Collection $diterima): ?string
    {
        if ($program->statusJadwal() !== StatusJadwal::Ditutup) {
            return 'Pembagian belum bisa diumumkan: pendaftaran belum ditutup.';
        }

        if ($menunggu = $this->jumlahMenunggu($program, $rute)) {
            return "Pembagian belum bisa diumumkan: masih ada {$menunggu} pendaftaran menunggu di rute {$rute->nama}.";
        }

        $tanpaBis = $diterima->whereNull('bis_id')->count();
        if ($tanpaBis > 0) {
            return "Pembagian belum bisa diumumkan: {$tanpaBis} pendaftaran diterima belum punya bis.";
        }
        foreach ($daftarBis as $bis) {
            $lebih = $this->jumlahKursi($diterima->where('bis_id', $bis->id)) - $bis->kapasitas;
            if ($lebih > 0) {
                return "Pembagian belum bisa diumumkan: bis {$bis->nomor} kelebihan {$lebih} kursi.";
            }
        }

        return null;
    }

    /** @param  Collection<int, Pendaftaran>  $daftar */
    private function jumlahKursi(Collection $daftar): int
    {
        return (int) $daftar->sum(fn (Pendaftaran $p) => $p->kursiTerpakai());
    }

    private function tolak(string $pesan): never
    {
        throw ValidationException::withMessages(['pembagian' => $pesan]);
    }

    private function pesanBlokir(?Program $program, Rute $rute): ?string
    {
        $menunggu = $this->jumlahMenunggu($program, $rute);

        return $menunggu > 0
            ? "Pembagian belum bisa dibuat: masih ada {$menunggu} pendaftaran menunggu verifikasi di rute {$rute->nama}."
            : null;
    }

    private function jumlahMenunggu(?Program $program, Rute $rute): int
    {
        return Pendaftaran::query()
            ->where('program_id', $program?->id)
            ->where('rute_id', $rute->id)
            ->where('status', StatusPendaftaran::Menunggu)
            ->count();
    }

    /** @return Builder<Pendaftaran> */
    private function diterima(?Program $program, Rute $rute): Builder
    {
        return Pendaftaran::query()
            ->with('penumpang')
            ->where('program_id', $program?->id)
            ->where('rute_id', $rute->id)
            ->where('status', StatusPendaftaran::Diterima)
            ->orderBy('created_at')
            ->orderBy('id');
    }

    /** @return Collection<array-key, int> rute_id => jumlah */
    private function jumlahPerRute(?Program $program, StatusPendaftaran $status): Collection
    {
        return Pendaftaran::query()
            ->where('program_id', $program?->id)
            ->where('status', $status)
            ->pluck('rute_id')
            ->countBy();
    }
}
