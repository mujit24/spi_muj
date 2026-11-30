<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - spi_nomor   : Register Nomor SPI (sheet "8. Nomor SPI" — satu urutan nomor untuk ST, PKA, LHA, LHR, LHE, PEMB, KONF, …)
 * - spi_laporan : Laporan hasil pengawasan (LHA/LHR/LHE/LP/LAP) — terhubung ke penugasan (Surat Tugas)
 * - spi_rekomendasi.laporan_id : temuan/TL bersumber dari laporan mana
 * - spi_units.type + 'Holding' : penugasan lintas divisi PT MUJ
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spi_units', function (Blueprint $table) {
            $table->enum('type', ['Holding', 'Divisi', 'Anak Perusahaan'])->change();
        });

        Schema::create('spi_nomor', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 100)->unique();          // 055/ST/SPI/MUJ/VIII/2026
            $table->unsignedSmallInteger('urut');             // 55 (bagian angka depan)
            $table->string('sub', 10)->nullable();            // ".1" pada 077.1
            $table->string('kategori', 10)->index();          // ST, PKA, LHA, LHR, LHE, LP, LAP, PEMB, KONF, …
            $table->date('tanggal')->nullable();
            $table->string('entitas', 100)->nullable();       // MUJ, MUJI, ENM, MUJ ONWJ, KOMISARIS, …
            $table->text('keterangan')->nullable();
            $table->string('status', 50)->nullable();         // mis. "Tidak Dibuat"
            $table->unsignedSmallInteger('tahun')->index();
            $table->foreignId('penugasan_id')->nullable()->constrained('spi_penugasan')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['tahun', 'urut']);
        });

        Schema::create('spi_laporan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 100)->unique();          // 067/LHA/SPI/MUJ/X/2026
            $table->string('jenis', 10);                      // LHA, LHR, LHE, LP, LAP
            $table->date('tanggal')->nullable();
            $table->string('judul', 500);
            $table->string('entitas', 100)->nullable();
            $table->string('unit_code', 20)->nullable();
            $table->foreignId('penugasan_id')->nullable()->constrained('spi_penugasan')->nullOnDelete();   // dari Surat Tugas
            $table->string('status', 20)->default('Terbit');  // Terbit, Draft, Tidak Dibuat
            $table->string('link', 1000)->nullable();         // tautan dokumen (Google Drive)
            $table->text('keterangan')->nullable();
            $table->unsignedSmallInteger('tahun')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->foreign('unit_code')->references('code')->on('spi_units')->nullOnDelete();
        });

        Schema::table('spi_rekomendasi', function (Blueprint $table) {
            $table->foreignId('laporan_id')->nullable()->after('penugasan_id')->constrained('spi_laporan')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('spi_rekomendasi', function (Blueprint $table) {
            $table->dropConstrainedForeignId('laporan_id');
        });
        Schema::dropIfExists('spi_laporan');
        Schema::dropIfExists('spi_nomor');
        Schema::table('spi_units', function (Blueprint $table) {
            $table->enum('type', ['Divisi', 'Anak Perusahaan'])->change();
        });
    }
};
