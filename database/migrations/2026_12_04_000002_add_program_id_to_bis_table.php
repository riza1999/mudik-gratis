<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bis', function (Blueprint $table) {
            $table->unsignedBigInteger('program_id')->nullable();
        });

        // Bis yang sudah ada menjadi milik program aktif, atau dibuang kalau tidak ada.
        $aktif = DB::table('program')->whereNotNull('diaktifkan_pada')->whereNull('diarsipkan_pada')->value('id');
        if ($aktif) {
            DB::table('bis')->update(['program_id' => $aktif]);
        } else {
            DB::table('bis')->delete();
        }

        Schema::table('bis', function (Blueprint $table) {
            $table->unsignedBigInteger('program_id')->nullable(false)->change();
            // Foreign key dipasang setelah kolom wajib diisi: MySQL bisa menolak mengubah kolom ber-FK.
            $table->foreign('program_id')->references('id')->on('program')->cascadeOnDelete();
            $table->unique(['program_id', 'rute_id', 'nomor']);
            // MySQL: foreign key rute_id butuh indeks sendiri sebelum unique lama dibuang.
            $table->index('rute_id');
            $table->dropUnique(['rute_id', 'nomor']);
        });
    }

    public function down(): void
    {
        Schema::table('bis', function (Blueprint $table) {
            $table->unique(['rute_id', 'nomor']);
            $table->dropIndex(['rute_id']);
        });
        Schema::table('bis', function (Blueprint $table) {
            $table->dropForeign(['program_id']);
            $table->dropUnique(['program_id', 'rute_id', 'nomor']);
            $table->dropColumn('program_id');
        });
    }
};
