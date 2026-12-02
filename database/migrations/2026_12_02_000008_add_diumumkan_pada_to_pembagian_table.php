<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembagian', function (Blueprint $table) {
            // Kosong selama masih draf. Setelah diisi, pembagian rute itu terkunci.
            $table->dateTime('diumumkan_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pembagian', function (Blueprint $table) {
            $table->dropColumn('diumumkan_pada');
        });
    }
};
