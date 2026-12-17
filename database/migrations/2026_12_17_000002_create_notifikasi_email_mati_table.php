<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hanya jenis yang dimatikan admin yang punya baris, jadi bawaannya semua aktif.
        Schema::create('notifikasi_email_mati', function (Blueprint $table) {
            $table->string('jenis')->primary();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi_email_mati');
    }
};
