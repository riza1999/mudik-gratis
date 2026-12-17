<?php

namespace App\Support;

use App\Enums\JenisNotifikasi;
use App\Enums\StatusPendaftaran;
use App\Models\Pendaftaran;
use App\Models\Penumpang;
use App\Models\Program;
use App\Models\Rute;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mengajukan pendaftaran: pertama kali dari formulir, atau kirim ulang setelah ditolak.
 * Keduanya memakai validasi, aturan satu KK, dan pengecekan kuota yang sama.
 *
 * @phpstan-type IsianPendaftaran array{nomor_kk: string, nama_pendaftar: string, nomor_whatsapp: string, email: string, rute_id: int|string, penumpang: array<int, array{nama: string, nik: string}>}
 */
final class PengajuanPendaftaran
{
    /** Dipakai juga saat admin memperbaiki email pendaftar. */
    public const ATURAN_EMAIL = ['required', 'string', 'email:rfc,filter', 'max:254'];

    public const PESAN_EMAIL = [
        'email.required' => 'Email wajib diisi.',
        'email.email' => 'Email tidak valid. Contoh: nama@gmail.com.',
        'email.max' => 'Email maksimal 254 karakter.',
    ];

    /**
     * Untuk kirim ulang ($semula), email dan WhatsApp yang dikosongkan memakai nilai tersimpan,
     * dan file KK boleh tidak diganti.
     *
     * @return IsianPendaftaran
     */
    public static function validasi(Request $request, Program $program, ?Pendaftaran $semula = null): array
    {
        foreach (['email', 'nomor_whatsapp'] as $isian) {
            if ($semula?->{$isian} && ! $request->filled($isian)) {
                $request->merge([$isian => $semula->{$isian}]);
            }
        }
        $request->merge([
            'nomor_whatsapp' => self::rapikanWhatsapp((string) $request->input('nomor_whatsapp')),
            'penumpang' => self::tanpaBarisKosong($request->input('penumpang')),
        ]);
        $berangkat = $program->tanggal_berangkat;

        $aturanCaptcha = ['bail', 'required', function (string $atribut, mixed $token, \Closure $gagal) {
            if ($pesan = Turnstile::periksa($token)) {
                $gagal($pesan);
            }
        }];

        /** @var IsianPendaftaran $data */
        $data = $request->validate([
            'nomor_kk' => ['required', 'digits:16'],
            'nama_pendaftar' => ['required', 'string', 'max:100'],
            'nomor_whatsapp' => ['required', 'regex:/^628\d{7,12}$/'],
            'email' => self::ATURAN_EMAIL,
            'rute_id' => ['required', 'integer', 'exists:rute,id'],
            'penumpang' => ['required', 'array', 'max:'.Pendaftaran::MAKS_PENUMPANG],
            'penumpang.*.nama' => ['bail', 'required', 'string', 'max:100'],
            'penumpang.*.nik' => ['bail', 'required', 'string', function (string $atribut, mixed $nik, \Closure $gagal) use ($berangkat) {
                if (UsiaDariNik::hitung((string) $nik, $berangkat) === null) {
                    $gagal('NIK penumpang :position tidak valid. Periksa 16 digit dan tanggal lahirnya.');
                }
            }],
            'file_kk' => [$semula ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'setuju_pdp' => ['accepted'],
            ...(Turnstile::aktif() ? [Turnstile::ISIAN => $aturanCaptcha] : []),
        ], [
            Turnstile::ISIAN.'.required' => Turnstile::GAGAL,
            'nomor_kk.digits' => 'Nomor KK harus 16 digit angka.',
            'nomor_whatsapp.regex' => 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.',
            ...self::PESAN_EMAIL,
            'penumpang.required' => 'Isi minimal 1 penumpang.',
            'penumpang.max' => 'Maksimal '.Pendaftaran::MAKS_PENUMPANG.' penumpang dalam satu pendaftaran.',
            'penumpang.array' => 'Isi minimal 1 penumpang.',
            'penumpang.*.nama.required' => 'Nama penumpang :position wajib diisi.',
            'penumpang.*.nik.required' => 'NIK penumpang :position wajib diisi.',
            'file_kk.mimes' => 'File KK harus berformat JPG, PNG, atau PDF.',
            'file_kk.max' => 'Ukuran file KK maksimal 5 MB.',
            'setuju_pdp.accepted' => 'Anda harus menyetujui pernyataan pemrosesan data pribadi.',
        ]);

        return $data;
    }

    /**
     * Menyimpan pendaftaran baru ($semula null) atau kirim ulang pendaftaran yang ditolak.
     * File KK baru ditulis dulu; kalau penyimpanan gagal, file itu dihapus lagi. Kalau kirim ulang
     * mengganti file, file lama dihapus setelah data tersimpan.
     *
     * @param  IsianPendaftaran  $data
     */
    public static function ajukan(Program $program, array $data, ?UploadedFile $fileKk, ?Pendaftaran $semula = null): Pendaftaran
    {
        $lokasiBaru = $fileKk ? FileKk::simpan($fileKk) : null;

        try {
            [$pendaftaran, $lokasiLama] = DB::transaction(fn () => self::simpan($program, $data, $lokasiBaru, $semula));
        } catch (\Throwable $e) {
            if ($lokasiBaru) {
                FileKk::hapus($lokasiBaru);
            }
            throw $e;
        }

        if ($lokasiLama) {
            FileKk::hapus($lokasiLama);
        }

        NotifikasiEmail::kirim(JenisNotifikasi::Terkirim, $pendaftaran, $semula !== null);

        return $pendaftaran;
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
     * @param  IsianPendaftaran  $data
     * @return array{Pendaftaran, string|null} pendaftaran, dan lokasi file KK lama yang perlu dihapus
     */
    private static function simpan(Program $program, array $data, ?string $lokasiFileKk, ?Pendaftaran $semula): array
    {
        if (Program::query()->lockForUpdate()->findOrFail($program->id)->diarsipkan()) {
            throw ValidationException::withMessages(['formulir' => 'Pendaftaran sedang tidak dibuka.']);
        }
        $rute = Rute::query()->lockForUpdate()->findOrFail($data['rute_id']);
        if (! $program->melayani($rute->id)) {
            throw ValidationException::withMessages(['rute_id' => "Rute {$rute->nama} tidak dilayani program ini."]);
        }

        if ($program->ruteDitutup($rute->id)) {
            throw ValidationException::withMessages(['rute_id' => "Pendaftaran rute {$rute->nama} sudah ditutup."]);
        }

        if ($semula) {
            // Baris pendaftaran ikut dikunci supaya keputusan verifikator
            // yang berjalan bersamaan tidak tertimpa oleh kirim ulang ini.
            $semula = Pendaftaran::query()->lockForUpdate()->findOrFail($semula->id);
            if ($semula->status !== StatusPendaftaran::Ditolak) {
                throw ValidationException::withMessages(['formulir' => Pendaftaran::HANYA_DITOLAK_BISA_DIKIRIM_ULANG]);
            }
        }
        $lokasiLama = $lokasiFileKk ? $semula?->lokasi_file_kk : null;

        $kkSudahAktif = Pendaftaran::query()
            ->where('program_id', $program->id)
            ->where('nomor_kk', $data['nomor_kk'])
            ->whereIn('status', StatusPendaftaran::aktif())
            ->exists();
        if ($kkSudahAktif) {
            throw ValidationException::withMessages(['nomor_kk' => 'Nomor KK ini sudah punya pendaftaran yang menunggu atau diterima. Cek statusnya dengan kode pendaftaran Anda.']);
        }

        $penumpang = array_map(fn (array $p) => [
            ...$p,
            'usia' => UsiaDariNik::hitung($p['nik'], $program->tanggal_berangkat),
        ], array_values($data['penumpang']));
        $kursiDibutuhkan = count(array_filter($penumpang, fn (array $p) => $p['usia'] >= Penumpang::BATAS_USIA_BALITA));

        $sisa = $rute->sisaKuotaTerkini($program);
        // Rute penuh tidak bisa dipilih, juga untuk pendaftaran yang hanya berisi balita.
        if ($sisa <= 0 || $sisa < $kursiDibutuhkan) {
            throw ValidationException::withMessages(['rute_id' => $sisa <= 0
                ? "Rute {$rute->nama} sudah penuh."
                : "Kuota rute {$rute->nama} tidak cukup: sisa {$sisa} kursi, pendaftaran ini butuh {$kursiDibutuhkan} kursi."]);
        }

        $isian = [
            'rute_id' => $rute->id,
            'status' => StatusPendaftaran::Menunggu,
            'alasan_penolakan' => null,
            'penerimaan_dicabut' => false,
            'nomor_kk' => $data['nomor_kk'],
            'nama_pendaftar' => $data['nama_pendaftar'],
            'nomor_whatsapp' => $data['nomor_whatsapp'],
            'email' => $data['email'],
            'diajukan_pada' => now(),
        ];
        if ($lokasiFileKk) {
            $isian['lokasi_file_kk'] = $lokasiFileKk;
        }

        if ($semula) {
            // Penumpang diganti seluruhnya, termasuk usia koreksi: verifikator memeriksa ulang.
            $semula->update($isian);
            $semula->penumpang()->delete();
            $pendaftaran = $semula;
        } else {
            $pendaftaran = Pendaftaran::create([...$isian, 'program_id' => $program->id, 'kode' => KodePendaftaran::baru()]);
        }
        $pendaftaran->penumpang()->createMany($penumpang);

        return [$pendaftaran, $lokasiLama];
    }

    /**
     * Baris yang nama dan NIK-nya kosong diabaikan.
     * Indeks baris dipertahankan supaya pesan galat menunjuk baris yang benar.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function tanpaBarisKosong(mixed $penumpang): array
    {
        $kosong = fn (mixed $nilai) => $nilai === null || (is_string($nilai) && trim($nilai) === '');

        return array_filter(
            is_array($penumpang) ? $penumpang : [],
            fn ($baris) => is_array($baris) && (! $kosong($baris['nama'] ?? null) || ! $kosong($baris['nik'] ?? null)),
        );
    }

    /** 0812-3456-7890, +62 812 3456 7890, dan 6281234567890 menjadi 6281234567890. */
    private static function rapikanWhatsapp(string $nomor): string
    {
        $angka = (string) preg_replace('/\D/', '', $nomor);

        return str_starts_with($angka, '0') ? '62'.substr($angka, 1) : $angka;
    }
}
