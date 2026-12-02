<?php

namespace App\Http\Controllers;

use App\Enums\StatusPendaftaran;
use App\Models\Pendaftaran;
use App\Models\Penumpang;
use App\Models\Program;
use App\Models\Rute;
use App\Support\FileKk;
use App\Support\KodePendaftaran;
use App\Support\UsiaDariNik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Pendaftar tanpa akun mengisi formulir pendaftaran. */
class PendaftaranController extends Controller
{

    public function create(): View
    {
        return view('pendaftaran.formulir', [
            'program' => Program::yangMenerimaPendaftaran(),
            'daftarRute' => Rute::semua(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $program = Program::yangMenerimaPendaftaran();
        if (! $program) {
            return redirect('/daftar')->withErrors(['formulir' => 'Pendaftaran sedang tidak dibuka.']);
        }

        $request->merge([
            'nomor_whatsapp' => $this->rapikanWhatsapp((string) $request->input('nomor_whatsapp')),
            'penumpang' => $this->tanpaBarisKosong($request->input('penumpang')),
        ]);
        $berangkat = $program->tanggal_berangkat;
        $data = $request->validate([
            'nomor_kk' => ['required', 'digits:16'],
            'nama_pendaftar' => ['required', 'string', 'max:100'],
            'nomor_whatsapp' => ['required', 'regex:/^628\d{7,12}$/'],
            'rute_id' => ['required', 'integer', 'exists:rute,id'],
            'penumpang' => ['required', 'array', 'max:'.Pendaftaran::MAKS_PENUMPANG],
            'penumpang.*.nama' => ['bail', 'required', 'string', 'max:100'],
            'penumpang.*.nik' => ['bail', 'required', 'string', function (string $atribut, mixed $nik, \Closure $gagal) use ($berangkat) {
                if (UsiaDariNik::hitung((string) $nik, $berangkat) === null) {
                    $gagal('NIK penumpang :position tidak valid. Periksa 16 digit dan tanggal lahirnya.');
                }
            }],
            'file_kk' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'setuju_pdp' => ['accepted'],
        ], [
            'nomor_kk.digits' => 'Nomor KK harus 16 digit angka.',
            'nomor_whatsapp.regex' => 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.',
            'penumpang.required' => 'Isi minimal 1 penumpang.',
            'penumpang.max' => 'Maksimal '.Pendaftaran::MAKS_PENUMPANG.' penumpang dalam satu pendaftaran.',
            'penumpang.array' => 'Isi minimal 1 penumpang.',
            'penumpang.*.nama.required' => 'Nama penumpang :position wajib diisi.',
            'penumpang.*.nik.required' => 'NIK penumpang :position wajib diisi.',
            'file_kk.mimes' => 'File KK harus berformat JPG, PNG, atau PDF.',
            'file_kk.max' => 'Ukuran file KK maksimal 5 MB.',
            'setuju_pdp.accepted' => 'Anda harus menyetujui pernyataan pemrosesan data pribadi.',
        ]);

        // File ditulis dulu; kalau penyimpanan data gagal, file dihapus lagi supaya tidak ada KK yatim.
        $lokasiFileKk = FileKk::simpan($request->file('file_kk'));
        try {
            $pendaftaran = DB::transaction(fn () => $this->simpan($program, $data, $lokasiFileKk));
        } catch (\Throwable $e) {
            FileKk::hapus($lokasiFileKk);
            throw $e;
        }

        return redirect("/status/{$pendaftaran->kode}")
            ->with('pesan', 'Pendaftaran terkirim. Simpan kode pendaftaran Anda untuk mengecek status.');
    }

    /**
     * Nomor KK dan kuota dicek lalu pendaftaran disimpan dalam satu transaksi. Baris program
     * dikunci supaya satu KK tidak lolos dua kali, dan baris rute dikunci supaya dua pengiriman
     * bersamaan untuk kursi terakhir hanya meloloskan satu, dan supaya pengurangan kapasitas bis
     * tidak menyalip. Urutan kunci: program, lalu rute.
     *
     * Kedua kunci diambil SEBELUM bacaan biasa apa pun: di InnoDB (REPEATABLE READ) bacaan biasa
     * pertama membekukan snapshot transaksi, jadi bacaan sebelum kunci bisa melihat kuota lama.
     *
     * @param  array<string, mixed>  $data
     */
    private function simpan(Program $program, array $data, string $lokasiFileKk): Pendaftaran
    {
        $penumpang = array_map(fn (array $p) => [
            ...$p,
            'usia' => UsiaDariNik::hitung($p['nik'], $program->tanggal_berangkat),
        ], $data['penumpang']);
        $kursiDibutuhkan = count(array_filter($penumpang, fn (array $p) => $p['usia'] >= Penumpang::BATAS_USIA_BALITA));

        Program::query()->lockForUpdate()->findOrFail($program->id);
        $rute = Rute::query()->lockForUpdate()->findOrFail($data['rute_id']);

        $kkSudahAktif = Pendaftaran::query()
            ->where('program_id', $program->id)
            ->where('nomor_kk', $data['nomor_kk'])
            ->whereIn('status', StatusPendaftaran::memakaiKuota())
            ->exists();
        if ($kkSudahAktif) {
            throw ValidationException::withMessages(['nomor_kk' => 'Nomor KK ini sudah punya pendaftaran yang menunggu atau diterima. Cek statusnya dengan kode pendaftaran Anda.']);
        }

        $sisa = $rute->sisaKuotaTerkini($program);
        // Rute penuh tidak bisa dipilih, juga untuk pendaftaran yang hanya berisi balita.
        if ($sisa <= 0 || $sisa < $kursiDibutuhkan) {
            throw ValidationException::withMessages(['rute_id' => $sisa <= 0
                ? "Rute {$rute->nama} sudah penuh."
                : "Kuota rute {$rute->nama} tidak cukup: sisa {$sisa} kursi, pendaftaran ini butuh {$kursiDibutuhkan} kursi."]);
        }

        $pendaftaran = Pendaftaran::create([
            'program_id' => $program->id,
            'rute_id' => $data['rute_id'],
            'kode' => KodePendaftaran::baru(),
            'status' => StatusPendaftaran::Menunggu,
            'nomor_kk' => $data['nomor_kk'],
            'nama_pendaftar' => $data['nama_pendaftar'],
            'nomor_whatsapp' => $data['nomor_whatsapp'],
            'lokasi_file_kk' => $lokasiFileKk,
        ]);
        $pendaftaran->penumpang()->createMany($penumpang);

        return $pendaftaran;
    }

    /**
     * Formulir selalu berisi 5 baris; baris yang nama dan NIK-nya kosong diabaikan.
     * Indeks baris dipertahankan supaya pesan galat menunjuk baris yang benar.
     *
     * @return array<int, array<string, mixed>>
     */
    private function tanpaBarisKosong(mixed $penumpang): array
    {
        return array_filter(
            is_array($penumpang) ? $penumpang : [],
            fn ($baris) => is_array($baris) && (! $this->kosong($baris['nama'] ?? null) || ! $this->kosong($baris['nik'] ?? null)),
        );
    }

    private function kosong(mixed $nilai): bool
    {
        return $nilai === null || (is_string($nilai) && trim($nilai) === '');
    }

    /** 0812-3456-7890, +62 812 3456 7890, dan 6281234567890 menjadi 6281234567890. */
    private function rapikanWhatsapp(string $nomor): string
    {
        $angka = (string) preg_replace('/\D/', '', $nomor);

        return str_starts_with($angka, '0') ? '62'.substr($angka, 1) : $angka;
    }
}
