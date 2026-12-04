<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('program', function (Blueprint $table) {
            // Kosong = disiapkan. Terisi dan belum diarsipkan = aktif.
            $table->dateTime('diaktifkan_pada')->nullable();
        });

        // Program yang sudah ada sudah berjalan: aktif, atau diarsipkan menurut penanda arsipnya.
        DB::table('program')->update(['diaktifkan_pada' => DB::raw('COALESCE(created_at, buka_pada)')]);
    }

    public function down(): void
    {
        Schema::table('program', function (Blueprint $table) {
            $table->dropColumn('diaktifkan_pada');
        });
    }
};
