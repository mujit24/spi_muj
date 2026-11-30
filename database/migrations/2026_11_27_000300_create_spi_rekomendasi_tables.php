<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Temuan & rekomendasi hasil penugasan serta riwayat tindak lanjutnya (TLHP).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spi_rekomendasi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();             // R001
            $table->foreignId('penugasan_id')->constrained('spi_penugasan')->cascadeOnDelete();
            $table->string('unit_code', 20);
            $table->text('temuan');
            $table->text('rekomendasi');
            $table->enum('risiko', ['Tinggi', 'Sedang', 'Rendah'])->default('Sedang');
            $table->date('jatuh_tempo');
            $table->string('status', 6)->default('BTL');      // S, VERIF, BS, BTL, TPTD
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->foreign('unit_code')->references('code')->on('spi_units');
            $table->index(['unit_code', 'status']);
            $table->index('jatuh_tempo');
        });

        Schema::create('spi_rekomendasi_histori', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rekomendasi_id')->constrained('spi_rekomendasi')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('oleh', 150);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 150);
            $table->text('catatan')->nullable();
            $table->text('bukti')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spi_rekomendasi_histori');
        Schema::dropIfExists('spi_rekomendasi');
    }
};
