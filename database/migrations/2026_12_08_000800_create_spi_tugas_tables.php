<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agenda kerja SPI (to-do list): tugas → sub-tugas (progres otomatis) → dokumen berupa link.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spi_tugas', function (Blueprint $t) {
            $t->id();
            $t->string('judul');
            $t->text('deskripsi')->nullable();
            $t->string('kategori', 50)->nullable();
            $t->string('prioritas', 10)->default('Sedang');        // Tinggi | Sedang | Rendah
            $t->foreignId('pic_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('penugasan_id')->nullable()->constrained('spi_penugasan')->nullOnDelete();
            $t->date('mulai');
            $t->date('tenggat');
            $t->unsignedTinyInteger('ingatkan_hari')->default(3);   // pengingat H-n sebelum tenggat
            $t->timestamp('selesai_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['selesai_at', 'tenggat']);
        });

        Schema::create('spi_tugas_sub', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tugas_id')->constrained('spi_tugas')->cascadeOnDelete();
            $t->string('judul');
            $t->date('tenggat')->nullable();
            $t->timestamp('selesai_at')->nullable();
            $t->foreignId('selesai_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedSmallInteger('urut')->default(0);
            $t->timestamps();
        });

        Schema::create('spi_tugas_dokumen', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tugas_id')->constrained('spi_tugas')->cascadeOnDelete();
            $t->string('jenis', 30);                                // Laporan, Notulen, Berita Acara, …
            $t->string('judul');
            $t->string('link', 1000);                               // link Google Drive / Docs (tanpa upload berkas)
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spi_tugas_dokumen');
        Schema::dropIfExists('spi_tugas_sub');
        Schema::dropIfExists('spi_tugas');
    }
};
