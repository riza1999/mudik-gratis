<?php

namespace App\Http\Controllers;

use App\Enums\StatusPendaftaran;
use App\Models\Pendaftaran;
use App\Models\Program;
use App\Models\Rute;
use App\Support\FileKk;
use App\Support\KodePendaftaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        $request->merge(['nomor_whatsapp' => $this->rapikanWhatsapp((string) $request->input('nomor_whatsapp'))]);
        $data = $request->validate([
            'nomor_kk' => ['required', 'digits:16'],
            'nama_pendaftar' => ['required', 'string', 'max:100'],
            'nomor_whatsapp' => ['required', 'regex:/^628\d{7,12}$/'],
            'rute_id' => ['required', 'integer', 'exists:rute,id'],
            'penumpang' => ['required', 'array', 'size:1'],
            'penumpang.*.nama' => ['required', 'string', 'max:100'],
            'penumpang.*.nik' => ['required', 'digits:16'],
            'file_kk' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'setuju_pdp' => ['accepted'],
        ], [
            'nomor_kk.digits' => 'Nomor KK harus 16 digit angka.',
            'nomor_whatsapp.regex' => 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.',
            'penumpang.*.nik.digits' => 'NIK harus 16 digit angka.',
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

    /** @param array<string, mixed> $data */
    private function simpan(Program $program, array $data, string $lokasiFileKk): Pendaftaran
    {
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
        $pendaftaran->penumpang()->createMany($data['penumpang']);

        return $pendaftaran;
    }

    /** 0812-3456-7890, +62 812 3456 7890, dan 6281234567890 menjadi 6281234567890. */
    private function rapikanWhatsapp(string $nomor): string
    {
        $angka = (string) preg_replace('/\D/', '', $nomor);

        return str_starts_with($angka, '0') ? '62'.substr($angka, 1) : $angka;
    }
}
