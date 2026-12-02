<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pendaftaran', function (Blueprint $table) {
            // Bis hasil pembagian (draf atau sudah diumumkan). Kosong kalau belum ditempatkan.
            $table->foreignId('bis_id')->nullable()->constrained('bis')->nullOnDelete();
        });

        // Satu pembagian per rute per program.
        Schema::create('pembagian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('program');
            $table->foreignId('rute_id')->constrained('rute');
            $table->dateTime('dibuat_pada');
            $table->unique(['program_id', 'rute_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembagian');
        Schema::table('pendaftaran', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bis_id');
        });
    }
};
