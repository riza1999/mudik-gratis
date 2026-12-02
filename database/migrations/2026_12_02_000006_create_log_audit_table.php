<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hanya ditambah, tidak pernah diubah atau dihapus dari aplikasi (lihat App\Models\LogAudit).
        Schema::create('log_audit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->string('aksi', 40)->index();
            $table->string('objek');
            $table->text('ringkasan')->nullable();
            $table->dateTime('dicatat_pada')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_audit');
    }
};
