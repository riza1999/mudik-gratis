<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AksiAudit;
use App\Enums\StatusJadwal;
use App\Http\Controllers\Controller;
use App\Models\Bis;
use App\Models\Pembagian;
use App\Models\Program;
use App\Models\Rute;
use App\Support\ArsipProgram;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Admin menyiapkan banyak program, mengaktifkan satu, lalu mengarsipkannya. */
class ProgramController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/program-daftar', [
            'daftar' => Program::query()->orderByDesc('tanggal_berangkat')->orderByDesc('id')->get()
                ->map(fn (Program $program) => [
                    'id' => $program->id,
                    'nama' => $program->nama,
                    'tanggalBerangkat' => $program->tanggal_berangkat->translatedFormat('j F Y'),
                    'status' => $program->status(),
                ]),
        ]);
    }

    /** Program diarsipkan tampil sebagai halaman arsip yang hanya-baca. */
    public function show(Program $program): Response
    {
        if ($program->diarsipkan()) {
            return (new ArsipController)->show($program);
        }

        $aktif = $program->status() === 'aktif';
        $jadwal = $program->statusJadwal();

        $grup = $program->rute()->pluck('program_rute.grup_whatsapp', 'rute.id');

        return Inertia::render('admin/program', [
            'daftarRute' => Rute::semua($program)->map(fn (Rute $rute) => [
                'id' => $rute->id,
                'nama' => $rute->nama,
                'kuota' => $rute->kuota(),
                'grupWhatsapp' => $grup->get($rute->id),
                'ditutup' => (bool) $rute->ditutup,
                'bis' => $rute->bisBerurutan($program)
                    ->map(fn (Bis $bis) => ['id' => $bis->id, 'nomor' => $bis->nomor, 'kapasitas' => $bis->kapasitas]),
            ])->values(),
            'ruteLain' => Rute::query()->whereKeyNot($program->rute()->pluck('rute.id'))->orderBy('urutan')->get()
                ->map(fn (Rute $rute) => ['id' => $rute->id, 'nama' => $rute->nama]),
            'kapasitasMaks' => Bis::KAPASITAS_MAKS,
            'program' => [
                'id' => $program->id,
                // Isian formulir, dalam format input datetime-local dan date.
                'nama' => $program->nama,
                'buka_pada' => $program->buka_pada->format('Y-m-d\TH:i'),
                'tutup_pada' => $program->tutup_pada->format('Y-m-d\TH:i'),
                'tanggal_berangkat' => $program->tanggal_berangkat->format('Y-m-d'),
                'status' => $program->status(),
                'jadwal' => $jadwal->label(),
                'ditutupManual' => $program->ditutup_manual,
            ],
            'bisaAktifkan' => ! $aktif && ! Program::aktif() && now()->lt($program->tutup_pada),
            'bisaTutup' => $aktif && $jadwal === StatusJadwal::Buka,
            // Tidak ditawarkan kalau membatalkan tutup manual akan membuka pendaftaran setelah pengumuman.
            'bisaBukaKembali' => $aktif && $program->ditutup_manual && (now()->gte($program->tutup_pada) || ! $this->adaPengumuman($program)),
            'bisaArsip' => $aktif && $jadwal !== StatusJadwal::Buka,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $program = DB::transaction(function () use ($data) {
            $program = Program::create($data);
            Audit::catat(AksiAudit::BuatProgram, $program->namaDiLog(), sprintf(
                'buka %s, tutup %s, berangkat %s',
                $program->buka_pada->format('Y-m-d H:i'),
                $program->tutup_pada->format('Y-m-d H:i'),
                $program->tanggal_berangkat->format('Y-m-d'),
            ));

            return $program;
        });

        return $this->keHalaman($program, 'Program dibuat. Aktifkan kalau sudah siap.');
    }

    /** Disiapkan menjadi aktif; tidak ada jalan kembali. */
    public function aktifkan(Program $program): RedirectResponse
    {
        DB::transaction(function () use ($program) {
            // Semua baris program dikunci, supaya dua aktivasi bersamaan tidak sama-sama lolos.
            $semua = Program::query()->orderBy('id')->lockForUpdate()->get();
            $terkini = $semua->firstWhere('id', $program->id) ?? abort(404);
            $lain = $semua->first(fn (Program $p) => $p->status() === 'aktif');

            $penolakan = match (true) {
                $terkini->status() !== 'disiapkan' => 'Hanya program disiapkan yang bisa diaktifkan.',
                $lain !== null => "Masih ada program aktif: {$lain->nama}. Arsipkan dulu.",
                now()->gte($terkini->tutup_pada) => 'Jadwal tutup sudah lewat. Ubah jadwalnya dulu.',
                default => $this->penolakanRute($terkini),
            };
            if ($penolakan) {
                throw ValidationException::withMessages(['program' => $penolakan]);
            }

            $terkini->forceFill(['diaktifkan_pada' => now()])->save();
            Audit::catat(AksiAudit::AktifkanProgram, $terkini->namaDiLog());
        });

        return $this->keHalaman($program, 'Program diaktifkan.');
    }

    /** Aktivasi butuh minimal satu rute, dan bis di setiap rute terpilih (supaya tidak tampil "Penuh" karena lupa diisi). */
    private function penolakanRute(Program $program): ?string
    {
        $daftar = Rute::semua($program);
        if ($daftar->isEmpty()) {
            return 'Pilih minimal satu rute dulu.';
        }
        $tanpaBis = $daftar->filter(fn (Rute $rute) => $rute->kuota() === 0)->pluck('nama');

        return $tanpaBis->isEmpty() ? null : "Rute tanpa bis: {$tanpaBis->implode(', ')}. Tambah bisnya atau keluarkan rutenya.";
    }

    /** Hanya program disiapkan: program aktif dan diarsipkan menyimpan data pendaftaran. */
    public function destroy(Program $program): RedirectResponse
    {
        DB::transaction(function () use ($program) {
            // Dibaca dengan kunci: aktivasi bisa mendahului.
            $terkini = Program::query()->lockForUpdate()->findOrFail($program->id);
            if ($terkini->status() !== 'disiapkan') {
                throw ValidationException::withMessages(['program' => 'Hanya program disiapkan yang bisa dihapus.']);
            }
            $terkini->delete();
            Audit::catat(AksiAudit::HapusProgram, $terkini->namaDiLog());
        });

        return redirect('/admin/program')->with('pesan', "Program {$program->nama} dihapus.");
    }

    public function update(Request $request, Program $program): RedirectResponse
    {
        abort_if($program->diarsipkan(), 404);
        $data = $this->validasi($request);
        DB::transaction(function () use ($program, $data) {
            Program::kunciBelumDiarsipkan($program->id);
            // Kunci semua rute: pembagian, pemindahan, dan perubahan bis tidak bisa menyalip hitung ulang usia.
            $daftarRute = Rute::query()->orderBy('id')->lockForUpdate()->get();
            // Dibaca ulang setelah kunci: tutup manual bisa berubah sejak model dimuat.
            $program->refresh();
            $kursiSemula = $daftarRute->mapWithKeys(fn (Rute $rute) => [$rute->id => $rute->kursiTerpakaiTerkini($program)]);
            $daftarBis = Bis::query()->with('rute')->where('program_id', $program->id)->get()->filter(fn (Bis $bis) => $bis->sudahDiumumkanKePendaftar($program));
            $terisiSemula = $daftarBis->mapWithKeys(fn (Bis $bis) => [$bis->id => $bis->kursiTerisi($program)]);

            $program->update($data);
            $this->pastikanTidakDibukaLagi($program, $program->statusJadwal() === StatusJadwal::BelumDibuka ? 'buka_pada' : 'tutup_pada');
            if ($program->wasChanged('tanggal_berangkat')) {
                $program->hitungUlangUsiaPenumpang();
                $this->pastikanBisDiumumkanTidakKelebihan($program, $daftarBis, $terisiSemula);
                $this->pastikanKuotaTidakTerlampaui($program, $daftarRute, $kursiSemula);
            }
            $perubahan = Audit::perubahan($program, [
                'nama' => 'nama',
                'buka_pada' => 'jadwal buka',
                'tutup_pada' => 'jadwal tutup',
                'tanggal_berangkat' => 'tanggal keberangkatan',
            ]);
            if ($perubahan) {
                Audit::catat(AksiAudit::UbahProgram, $program->namaDiLog(), $perubahan);
            }
        });

        return $this->keHalaman($program, 'Program diubah.');
    }

    /** Tutup manual hanya selama pendaftaran sedang buka. */
    public function tutup(Program $program): RedirectResponse
    {
        $this->pastikanAktif($program);
        if ($program->statusJadwal() !== StatusJadwal::Buka) {
            return back()->withErrors(['program' => 'Pendaftaran sedang tidak buka, jadi tidak bisa ditutup.']);
        }

        DB::transaction(function () use ($program) {
            Program::kunciBelumDiarsipkan($program->id);
            $program->ditutup_manual = true;
            $program->save();
            Audit::catat(AksiAudit::TutupManual, $program->namaDiLog());
        });

        return $this->keHalaman($program, 'Pendaftaran ditutup.');
    }

    /** Membatalkan tutup manual; setelah itu status kembali mengikuti jadwal. */
    public function bukaKembali(Program $program): RedirectResponse
    {
        $this->pastikanAktif($program);
        if (! $program->ditutup_manual) {
            return redirect("/admin/program/{$program->id}");
        }

        DB::transaction(function () use ($program) {
            Program::kunciBelumDiarsipkan($program->id);
            $program->refresh();
            $program->ditutup_manual = false;
            $this->pastikanTidakDibukaLagi($program, 'program');
            $program->save();
            Audit::catat(AksiAudit::BatalkanTutupManual, $program->namaDiLog());
        });

        return $this->keHalaman($program, 'Tutup manual dibatalkan. Pendaftaran kembali mengikuti jadwal.');
    }

    /**
     * Setelah ada pembagian yang diumumkan, status jadwal harus tetap ditutup. Panggil di dalam
     * transaksi, setelah program dikunci dan diubah; penolakan membatalkan seluruh perubahan.
     */
    private function pastikanTidakDibukaLagi(Program $program, string $isian): void
    {
        if ($program->statusJadwal() !== StatusJadwal::Ditutup && $this->adaPengumuman($program)) {
            throw ValidationException::withMessages([$isian => 'Pendaftaran tidak bisa dibuka lagi: sudah ada pembagian yang diumumkan.']);
        }
    }

    private function adaPengumuman(Program $program): bool
    {
        return Pembagian::query()->where('program_id', $program->id)->whereNotNull('diumumkan_pada')->exists();
    }

    /**
     * Sama seperti bis yang diumumkan, untuk kuota rute: balita yang jadi memakai kursi tidak boleh
     * membuat kursi pendaftaran diterima melampaui kuota. Panggil di dalam transaksi.
     *
     * @param  Collection<int, Rute>  $daftarRute
     * @param  Collection<int, int>  $kursiSemula  id rute => kursi terpakai sebelum dihitung ulang
     */
    private function pastikanKuotaTidakTerlampaui(Program $program, Collection $daftarRute, Collection $kursiSemula): void
    {
        $kelebihan = [];
        foreach ($daftarRute as $rute) {
            $terpakai = $rute->kursiTerpakaiTerkini($program);
            $lebih = $terpakai - $rute->kuotaTerkini($program);
            if ($lebih > 0 && $terpakai > $kursiSemula[$rute->id]) {
                $kelebihan[] = "rute {$rute->nama} kelebihan {$lebih} kursi";
            }
        }

        if ($kelebihan !== []) {
            throw ValidationException::withMessages(['tanggal_berangkat' => 'Tanggal keberangkatan tidak bisa diubah: '
                .'kursi pendaftaran diterima akan melampaui kuota ('.implode('; ', $kelebihan).'). Tambah kapasitas bisnya dulu.']);
        }
    }

    /**
     * Balita yang genap 2 tahun karena tanggal keberangkatan digeser akan memakai kursi. Kalau itu
     * membuat bis yang sudah diumumkan kelebihan muatan, seluruh perubahan program dibatalkan.
     * Panggil di dalam transaksi, setelah usia dihitung ulang.
     *
     * @param  Collection<int, Bis>  $daftarBis
     * @param  Collection<int, int>  $terisiSemula  id bis => kursi terisi sebelum dihitung ulang
     */
    private function pastikanBisDiumumkanTidakKelebihan(Program $program, Collection $daftarBis, Collection $terisiSemula): void
    {
        $kelebihan = [];
        foreach ($daftarBis as $bis) {
            $terisi = $bis->kursiTerisi($program);
            if ($terisi > $bis->kapasitas && $terisi > $terisiSemula[$bis->id]) {
                $kelebihan[] = "{$bis->nomor} rute {$bis->rute->nama} kelebihan ".($terisi - $bis->kapasitas).' kursi';
            }
        }

        if ($kelebihan !== []) {
            throw ValidationException::withMessages(['tanggal_berangkat' => 'Tanggal keberangkatan tidak bisa diubah: '
                .'bis yang sudah diumumkan akan kelebihan muatan ('.implode('; ', $kelebihan).'). Tambah kapasitas bisnya dulu.']);
        }
    }

    /** Hanya-baca dan tidak bisa dibatalkan; file KK ikut dihapus. */
    public function arsipkan(Program $program): RedirectResponse
    {
        $this->pastikanAktif($program);
        if ($program->statusJadwal() === StatusJadwal::Buka) {
            return back()->withErrors(['program' => 'Pendaftaran masih buka. Tutup dulu sebelum mengarsipkan program.']);
        }

        ArsipProgram::arsipkan($program);

        return $this->keHalaman($program, 'Program diarsipkan dan file KK dihapus.');
    }

    /** Disiapkan dan diarsipkan tidak punya jadwal berjalan untuk ditutup atau diarsipkan. */
    private function pastikanAktif(Program $program): void
    {
        abort_unless($program->status() === 'aktif', 404);
    }

    private function keHalaman(Program $program, string $pesan): RedirectResponse
    {
        return redirect("/admin/program/{$program->id}")->with('pesan', $pesan);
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
