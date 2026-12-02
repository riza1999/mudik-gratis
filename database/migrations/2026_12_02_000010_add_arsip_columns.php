<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('program', function (Blueprint $table) {
            // Kuota per rute saat diarsipkan (rute_id => kursi), karena bis bisa diubah sesudahnya.
            $table->json('kuota_arsip')->nullable();
            $table->dateTime('dianonimkan_pada')->nullable();
        });

        Schema::table('pendaftaran', function (Blueprint $table) {
            // Kosong setelah file KK dihapus (arsip atau retensi).
            $table->string('lokasi_file_kk')->nullable()->change();
            // Nomor bis yang sudah diumumkan, disalin saat diarsipkan.
            $table->string('nomor_bis_arsip', 20)->nullable();
        });
    }

    public function down(): void
    {
        // lokasi_file_kk dibiarkan nullable: file yang sudah dihapus tidak bisa dikembalikan.
        Schema::table('pendaftaran', function (Blueprint $table) {
            $table->dropColumn('nomor_bis_arsip');
        });

        Schema::table('program', function (Blueprint $table) {
            $table->dropColumn(['kuota_arsip', 'dianonimkan_pada']);
        });
    }
};
