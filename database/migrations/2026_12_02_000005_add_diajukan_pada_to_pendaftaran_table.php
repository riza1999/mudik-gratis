<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pendaftaran', function (Blueprint $table) {
            // Waktu pendaftaran terakhir diajukan (pertama kali atau kirim ulang); urutan antrean.
            $table->dateTime('diajukan_pada')->nullable()->index();
        });
        DB::table('pendaftaran')->orderBy('id')->each(function (object $baris) {
            DB::table('pendaftaran')->where('id', $baris->id)->update(['diajukan_pada' => $baris->created_at]);
        });
    }

    public function down(): void
    {
        Schema::table('pendaftaran', function (Blueprint $table) {
            $table->dropColumn('diajukan_pada');
        });
    }
};
