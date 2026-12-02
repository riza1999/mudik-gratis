<?php

use App\Models\Penumpang;
use App\Support\UsiaDariNik;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penumpang', function (Blueprint $table) {
            // Usia hasil hitung dari NIK per tanggal keberangkatan program.
            $table->unsignedTinyInteger('usia')->default(0);
        });

        // Isi usia penumpang yang sudah terdaftar; tanpa ini mereka terhitung balita (usia 0).
        DB::table('penumpang')
            ->join('pendaftaran', 'pendaftaran.id', '=', 'penumpang.pendaftaran_id')
            ->join('program', 'program.id', '=', 'pendaftaran.program_id')
            ->select('penumpang.id', 'penumpang.nik', 'program.tanggal_berangkat')
            ->orderBy('penumpang.id')
            ->each(function (object $baris) {
                $usia = UsiaDariNik::hitung($baris->nik, new DateTimeImmutable($baris->tanggal_berangkat));
                // NIK yang tanggalnya tidak terbaca dianggap memakai kursi (aman untuk kuota).
                DB::table('penumpang')->where('id', $baris->id)->update(['usia' => $usia ?? Penumpang::BATAS_USIA_BALITA]);
            });
    }

    public function down(): void
    {
        Schema::table('penumpang', function (Blueprint $table) {
            $table->dropColumn('usia');
        });
    }
};
