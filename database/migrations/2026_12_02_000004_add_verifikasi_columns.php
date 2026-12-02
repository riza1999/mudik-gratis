<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pendaftaran', function (Blueprint $table) {
            $table->text('alasan_penolakan')->nullable();
        });

        Schema::table('penumpang', function (Blueprint $table) {
            // Usia koreksi verifikator; kalau ada, menggantikan usia hasil hitung dari NIK.
            $table->unsignedTinyInteger('usia_koreksi')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pendaftaran', function (Blueprint $table) {
            $table->dropColumn('alasan_penolakan');
        });

        Schema::table('penumpang', function (Blueprint $table) {
            $table->dropColumn('usia_koreksi');
        });
    }
};
