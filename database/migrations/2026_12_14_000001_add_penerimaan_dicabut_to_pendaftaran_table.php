<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pendaftaran', function (Blueprint $table) {
            // Membedakan cabut penerimaan dari penolakan biasa, untuk pesan WhatsApp.
            $table->boolean('penerimaan_dicabut')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('pendaftaran', function (Blueprint $table) {
            $table->dropColumn('penerimaan_dicabut');
        });
    }
};
