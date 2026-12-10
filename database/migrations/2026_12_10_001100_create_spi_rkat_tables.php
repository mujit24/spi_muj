<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RKAT SPI MUJ Group (Holding + Anak Perusahaan):
 *   spi_rkat            kegiatan (no, risiko, nama, tujuan, output)
 *   spi_rkat_baris      rencana per entitas (auditee, PIC, anggaran, durasi, waktu, satuan, target)
 *   spi_rkat_realisasi  realisasi per baris per bulan
 *   spi_rkat_laporan    narasi laporan bulanan per entitas (pengantar, kendala, rencana, penandatangan)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spi_rkat', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('tahun')->index();
            $t->string('no', 10)->nullable();
            $t->string('nama_risiko')->nullable();
            $t->string('nama_kegiatan');
            $t->text('tujuan')->nullable();
            $t->text('output')->nullable();
            $t->unsignedInteger('urut')->default(0);
            $t->timestamps();
        });

        Schema::create('spi_rkat_baris', function (Blueprint $t) {
            $t->id();
            $t->foreignId('rkat_id')->constrained('spi_rkat')->cascadeOnDelete();
            $t->string('entitas', 10)->index();          // HOLDING | MUJI | ENM
            $t->string('auditee')->nullable();
            $t->string('pic', 60)->nullable();
            $t->unsignedBigInteger('anggaran')->nullable();
            $t->string('anggaran_ket', 60)->nullable();    // mis. "RKA MUJI" bila anggaran di RKA AP
            $t->unsignedSmallInteger('durasi_hari')->nullable();
            $t->string('waktu', 60)->nullable();           // teks asli: "Semester I", "Setiap Triwulan", …
            $t->unsignedTinyInteger('bulan_mulai')->default(1);
            $t->unsignedTinyInteger('bulan_selesai')->default(12);
            $t->string('satuan', 60)->nullable();
            $t->decimal('target', 8, 2)->default(1);
            $t->text('catatan')->nullable();
            $t->unsignedInteger('urut')->default(0);
            $t->timestamps();
        });

        Schema::create('spi_rkat_realisasi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('baris_id')->constrained('spi_rkat_baris')->cascadeOnDelete();
            $t->unsignedTinyInteger('bulan');
            $t->decimal('jumlah', 8, 2)->default(0);       // realisasi bulan ini (satuan %: posisi capaian s.d. bulan ini)
            $t->unsignedBigInteger('biaya')->nullable();
            $t->string('status', 10)->default('BELUM');    // BELUM | BERJALAN | SELESAI | TUNDA
            $t->text('keterangan')->nullable();
            $t->string('link', 1000)->nullable();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['baris_id', 'bulan']);
        });

        Schema::create('spi_rkat_laporan', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('tahun');
            $t->unsignedTinyInteger('bulan');
            $t->string('entitas', 10);                     // GROUP | HOLDING | MUJI | ENM
            $t->text('pengantar')->nullable();
            $t->text('kendala')->nullable();
            $t->text('rencana')->nullable();
            $t->string('ttd_nama')->nullable();
            $t->string('ttd_jabatan')->nullable();
            $t->timestamps();
            $t->unique(['tahun', 'bulan', 'entitas']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spi_rkat_laporan');
        Schema::dropIfExists('spi_rkat_realisasi');
        Schema::dropIfExists('spi_rkat_baris');
        Schema::dropIfExists('spi_rkat');
    }
};
