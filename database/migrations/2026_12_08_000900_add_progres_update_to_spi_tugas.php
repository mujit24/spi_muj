<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Update progres pekerjaan:
 * - progres_manual: persentase untuk tugas TANPA sub-tugas (tugas dengan sub-tugas tetap dihitung dari centang)
 * - spi_tugas_update: riwayat update progres + catatan pekerjaan
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spi_tugas', function (Blueprint $t) {
            $t->unsignedTinyInteger('progres_manual')->nullable()->after('ingatkan_hari');
        });

        Schema::create('spi_tugas_update', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tugas_id')->constrained('spi_tugas')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedTinyInteger('progres');
            $t->text('catatan')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spi_tugas_update');
        Schema::table('spi_tugas', fn (Blueprint $t) => $t->dropColumn('progres_manual'));
    }
};
