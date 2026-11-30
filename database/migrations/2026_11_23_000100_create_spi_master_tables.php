<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Master data Portal SPI: unit/auditee, tim SPI, dan pengaturan dokumen,
 * plus kolom peran pada users.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spi_units', function (Blueprint $table) {
            $table->string('code', 20)->primary();          // KEU, SDM, ENM, MUJI, ...
            $table->string('name');
            $table->enum('type', ['Divisi', 'Anak Perusahaan']);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('spi_tim', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();            // T1, T2, ... (dipakai frontend)
            $table->string('nik', 30)->nullable();
            $table->string('nama');
            $table->string('jabatan');
            $table->boolean('is_kepala')->default(false);    // penandatangan ST/PKA
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('spi_settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->unique()->after('id');
            $table->enum('role', ['SPI', 'PIMPINAN', 'AUDITEE'])->default('AUDITEE')->after('password');
            $table->string('unit_code', 20)->nullable()->after('role');
            $table->foreign('unit_code')->references('code')->on('spi_units')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['unit_code']);
            $table->dropColumn(['username', 'role', 'unit_code']);
        });
        Schema::dropIfExists('spi_settings');
        Schema::dropIfExists('spi_tim');
        Schema::dropIfExists('spi_units');
    }
};
