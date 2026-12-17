<?php

namespace App\Support;

use App\Enums\AksiAudit;
use App\Models\Pendaftaran;
use App\Models\Program;
use App\Models\Rute;
use Illuminate\Support\Facades\DB;

/**
 * Mengarsipkan program dan menghapus data pribadinya. File KK dihapus di dalam transaksi: kalau
 * penghapusan gagal, tidak ada yang tercatat selesai dan bisa diulang (file yang sudah terhapus
 * tidak bisa dikembalikan).
 */
final class ArsipProgram
{
    /** Usia data pribadi sejak tanggal keberangkatan, dalam hari. */
    public const HARI_RETENSI = 90;

    /** Pengganti nama setelah dianonimkan. */
    private const DIHAPUS = '(dihapus)';

    /** Program menjadi hanya-baca dan tanpa file KK. Tidak melakukan apa-apa kalau sudah diarsipkan. */
    public static function arsipkan(Program $program): void
    {
        DB::transaction(function () use ($program) {
            // Urutan kunci sama dengan saat mendaftar: program, lalu rute.
            $terkini = Program::query()->lockForUpdate()->findOrFail($program->id);
            if ($terkini->diarsipkan()) {
                return;
            }
            Rute::query()->orderBy('id')->lockForUpdate()->get();

            self::pendaftaranProgram($program)->whereNotNull('bis_id')->with('bis')->get()
                ->each(fn (Pendaftaran $p) => $p->forceFill(['nomor_bis_arsip' => $p->bisDiumumkan()?->nomor])->save());
            $jumlahFile = self::hapusFileKk($program);

            $program->forceFill([
                'diarsipkan_pada' => now(),
                'kuota_arsip' => Rute::query()->get()->mapWithKeys(fn (Rute $rute) => [$rute->id => $rute->kuotaTerkini($program)])->all(),
            ])->save();
            Audit::catat(AksiAudit::ArsipProgram, $program->namaDiLog(), "{$jumlahFile} file KK dihapus");
        });
    }

    /**
     * Menghapus file KK, nama, NIK, nomor KK, nomor WhatsApp, email, dan alasan penolakan. Usia, status,
     * dan rute tetap ada untuk ringkasan. Program yang masih aktif diarsipkan dulu.
     */
    public static function anonimkan(Program $program): void
    {
        DB::transaction(function () use ($program) {
            // Dicek di bawah kunci: dua tugas bersamaan tidak mencatat dua kali.
            if (Program::query()->lockForUpdate()->findOrFail($program->id)->dianonimkan_pada) {
                return;
            }
            self::arsipkan($program);
            $program->refresh();

            self::hapusFileKk($program); // sisa file kalau ada
            $jumlah = 0;
            self::pendaftaranProgram($program)->with('penumpang')->get()->each(function (Pendaftaran $pendaftaran) use (&$jumlah) {
                $pendaftaran->update([
                    'nama_pendaftar' => self::DIHAPUS,
                    'nomor_kk' => '',
                    'nomor_whatsapp' => '',
                    'email' => null,
                    // Seluruhnya: keterangan bebas verifikator di dalamnya bisa memuat nama.
                    'alasan_penolakan' => null,
                ]);
                $pendaftaran->penumpang()->update(['nama' => self::DIHAPUS, 'nik' => '']);
                $jumlah++;
            });

            $program->forceFill(['dianonimkan_pada' => now()])->save();
            Audit::catat(AksiAudit::AnonimkanData, $program->namaDiLog(), "{$jumlah} pendaftaran dianonimkan");
        });
    }

    /** @return \Illuminate\Database\Eloquent\Builder<Pendaftaran> */
    private static function pendaftaranProgram(Program $program): \Illuminate\Database\Eloquent\Builder
    {
        return Pendaftaran::query()->where('program_id', $program->id);
    }

    private static function hapusFileKk(Program $program): int
    {
        $daftar = self::pendaftaranProgram($program)->whereNotNull('lokasi_file_kk')->get();
        foreach ($daftar as $pendaftaran) {
            FileKk::hapus((string) $pendaftaran->lokasi_file_kk);
            $pendaftaran->update(['lokasi_file_kk' => null]);
        }

        return $daftar->count();
    }
}
