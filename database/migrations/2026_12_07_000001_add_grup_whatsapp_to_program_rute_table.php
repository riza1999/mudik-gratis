<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Link undangan grup WhatsApp untuk satu rute di satu program. */
    public function up(): void
    {
        Schema::table('program_rute', function (Blueprint $table) {
            $table->string('grup_whatsapp')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('program_rute', function (Blueprint $table) {
            $table->dropColumn('grup_whatsapp');
        });
    }
};
