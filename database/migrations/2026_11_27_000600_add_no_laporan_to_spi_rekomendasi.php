<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kolom "No. Laporan" pada Tindak Lanjut (nomor LHA/LHR/laporan hasil pemeriksaan sumber temuan). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spi_rekomendasi', function (Blueprint $table) {
            $table->string('no_laporan', 150)->nullable()->after('no_urut')->index();
        });
    }

    public function down(): void
    {
        Schema::table('spi_rekomendasi', function (Blueprint $table) {
            $table->dropIndex(['no_laporan']);
            $table->dropColumn('no_laporan');
        });
    }
};
