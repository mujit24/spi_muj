<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penugasan pengawasan (PKAT & Non-PKAT) beserta data Surat Tugas,
 * Program Kerja Audit (PKA) dan prosedur audit (butir 1.x PKA = sheet KKP).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spi_penugasan', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 40)->unique();              // id yang dipakai frontend (P01, P_MUJI, ...)
            $table->string('kode', 40)->unique();             // PKAT-AO-01/2026
            $table->string('kategori', 5);                    // AO, AK, ATI, RV, EV, KS, AH
            $table->enum('sumber', ['PKAT', 'Non-PKAT']);
            $table->string('judul', 500);
            $table->string('unit_code', 20);
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('triwulan');
            $table->date('mulai');
            $table->date('selesai');
            $table->date('real_selesai')->nullable();
            $table->foreignId('ketua_id')->nullable()->constrained('spi_tim')->nullOnDelete();
            $table->unsignedSmallInteger('hp')->default(0);  // anggaran hari-orang
            $table->string('tahap', 12)->default('RENCANA'); // DIAJUKAN, RENCANA, LAKSANA, LAPOR, SELESAI, BATAL
            $table->string('no_laporan', 100)->nullable();
            $table->json('detail')->nullable();               // isian khusus per kategori

            // Surat Tugas
            $table->string('st_no', 100)->nullable();
            $table->date('st_tgl')->nullable();
            $table->text('st_dasar')->nullable();
            $table->text('st_maksud')->nullable();
            $table->unsignedSmallInteger('st_hari')->nullable();

            // Program Kerja Audit
            $table->string('pka_no', 100)->nullable();
            $table->date('pka_tgl')->nullable();
            $table->string('pka_template', 20)->nullable();
            $table->text('pka_lingkup')->nullable();
            $table->text('pka_tujuan')->nullable();
            $table->json('pka_kriteria')->nullable();
            $table->json('pka_metode')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->foreign('unit_code')->references('code')->on('spi_units');
            $table->index(['tahun', 'triwulan']);
            $table->index('kategori');
        });

        Schema::create('spi_penugasan_anggota', function (Blueprint $table) {
            $table->foreignId('penugasan_id')->constrained('spi_penugasan')->cascadeOnDelete();
            $table->foreignId('tim_id')->constrained('spi_tim')->restrictOnDelete();
            $table->unsignedTinyInteger('urutan')->default(0);
            $table->primary(['penugasan_id', 'tim_id']);
        });

        Schema::create('spi_prosedur', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penugasan_id')->constrained('spi_penugasan')->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan');           // 1.x PKA / KKP x
            $table->string('judul', 300);
            $table->text('uraian')->nullable();
            $table->json('langkah')->nullable();              // [{t: langkah, d: dokumen bukti}]
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spi_prosedur');
        Schema::dropIfExists('spi_penugasan_anggota');
        Schema::dropIfExists('spi_penugasan');
    }
};
