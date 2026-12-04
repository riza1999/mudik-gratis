<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rute yang dilayani setiap program.
        Schema::create('program_rute', function (Blueprint $table) {
            $table->foreignId('program_id')->constrained('program')->cascadeOnDelete();
            $table->foreignId('rute_id')->constrained('rute');
            $table->primary(['program_id', 'rute_id']);
        });

        // Program yang sudah ada melayani semua rute (saat ini empat).
        foreach (DB::table('program')->pluck('id') as $program) {
            DB::table('program_rute')->insert(
                DB::table('rute')->pluck('id')->map(fn ($rute) => ['program_id' => $program, 'rute_id' => $rute])->all(),
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('program_rute');
    }
};
