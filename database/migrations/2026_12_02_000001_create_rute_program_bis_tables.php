<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rute', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->unsignedTinyInteger('urutan');
        });

        // Empat rute tetap dari Palangkaraya (data awal, bukan diatur admin).
        DB::table('rute')->insert([
            ['nama' => 'Pangkalan Bun', 'urutan' => 1],
            ['nama' => 'Sampit', 'urutan' => 2],
            ['nama' => 'Buntok', 'urutan' => 3],
            ['nama' => 'Kuala Kurun', 'urutan' => 4],
        ]);

        Schema::create('program', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->dateTime('buka_pada');
            $table->dateTime('tutup_pada');
            $table->date('tanggal_berangkat');
            $table->boolean('ditutup_manual')->default(false);
            $table->dateTime('diarsipkan_pada')->nullable();
            $table->timestamps();
        });

        Schema::create('bis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rute_id')->constrained('rute');
            $table->string('nomor', 20);
            $table->unsignedSmallInteger('kapasitas');
            $table->timestamps();
            $table->unique(['rute_id', 'nomor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bis');
        Schema::dropIfExists('program');
        Schema::dropIfExists('rute');
    }
};
