<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Papan (kanban) agenda kerja: kolom To Do / Dikerjakan / Selesai.
 * - tahap: 'todo' | 'progres' (kolom "Selesai" = selesai_at terisi)
 * - urut : urutan kartu dalam kolom (hasil geser)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spi_tugas', function (Blueprint $t) {
            $t->string('tahap', 10)->default('todo')->after('prioritas');
            $t->unsignedInteger('urut')->default(0)->after('tahap');
        });

        // tugas yang sudah ada progresnya → kolom Dikerjakan
        DB::table('spi_tugas')
            ->where('progres_manual', '>', 0)
            ->orWhereIn('id', DB::table('spi_tugas_sub')->whereNotNull('selesai_at')->select('tugas_id'))
            ->update(['tahap' => 'progres']);
    }

    public function down(): void
    {
        Schema::table('spi_tugas', fn (Blueprint $t) => $t->dropColumn(['tahap', 'urut']));
    }
};
