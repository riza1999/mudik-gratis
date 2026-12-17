<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pendaftaran', function (Blueprint $table) {
            // Kosong untuk pendaftaran sebelum email diwajibkan, dan setelah dianonimkan.
            $table->string('email', 254)->nullable()->after('nomor_whatsapp');
        });
    }

    public function down(): void
    {
        Schema::table('pendaftaran', function (Blueprint $table) {
            $table->dropColumn('email');
        });
    }
};
