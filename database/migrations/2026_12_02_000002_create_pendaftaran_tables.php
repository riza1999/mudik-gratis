<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pendaftaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('program');
            $table->foreignId('rute_id')->constrained('rute');
            $table->string('kode', 8)->unique();
            $table->string('status', 20)->index();
            $table->string('nomor_kk', 16)->index();
            $table->string('nama_pendaftar');
            $table->string('nomor_whatsapp', 20);
            $table->string('lokasi_file_kk');
            $table->timestamps();
        });

        Schema::create('penumpang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pendaftaran_id')->constrained('pendaftaran')->cascadeOnDelete();
            $table->string('nama');
            $table->string('nik', 16);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penumpang');
        Schema::dropIfExists('pendaftaran');
    }
};
